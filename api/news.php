<?php
/**
 * API ligera para escanear y servir noticias en formato JSON.
 * Lee archivos .docx, .rtf y .txt de la carpeta /noticias/
 *
 * Modos compatibles:
 * 1. Subcarpetas: /noticias/mi-noticia/ (contiene .docx/.rtf/.txt y una foto .jpg/.png/.webp)
 * 2. Archivos sueltos: /noticias/mi-noticia.docx y /noticias/mi-noticia.jpg
 */

if (!function_exists('parseDocxText')) {
    function parseDocxText($filename) {
        $content = '';
        if (!class_exists('ZipArchive')) {
            return $content;
        }
        $zip = new ZipArchive();
        if ($zip->open($filename) === true) {
            $xmlContent = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xmlContent !== false) {
                $xmlContent = preg_replace('/<w:(br|cr)\b[^>]*\/?>/i', "\n", $xmlContent);
                $xmlContent = str_replace(['</w:p>', '</w:tr>'], "\n\n", $xmlContent);
                $xmlContent = str_replace('</w:r>', '', $xmlContent);
                $content = strip_tags($xmlContent);
                $content = html_entity_decode($content, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
        return $content;
    }

    function parseDateFromName($str, $fallbackTimestamp) {
        if (preg_match('/\b(\d{2})[_\-](\d{2})[_\-](\d{4})\b/', $str, $m)) {
            $ts = mktime(12, 0, 0, (int)$m[2], (int)$m[1], (int)$m[3]);
            if ($ts !== false) {
                return $ts;
            }
        }
        return $fallbackTimestamp;
    }

    function parseRtfText($filename) {
        $text = file_get_contents($filename);
        if (!$text) return '';
        $text = preg_replace('/\{\\\*\[^}]+}/', '', $text);
        $text = preg_replace('/\\\par[d]?\b/i', "\n\n", $text);
        $text = preg_replace('/\\\[a-z0-9\-]+/i', ' ', $text);
        $text = preg_replace('/[{}]/', '', $text);
        $text = preg_replace_callback("/\\\\'([0-9a-fA-F]{2})/", function($m) {
            return chr(hexdec($m[1]));
        }, $text);
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        }
        return $text;
    }

    function parseTxtText($filename) {
        $text = file_get_contents($filename);
        if (!$text) return '';
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        }
        return $text;
    }

    function scanBarcinoNews($noticiasDir, $persistJson = true) {
        if (!is_dir($noticiasDir)) {
            return [];
        }

        $items = scandir($noticiasDir);
        if ($items === false) {
            return [];
        }

        $articles = [];

        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || strpos($item, '.') === 0) continue;
            if ($item === 'news.json') continue;

            $fullPath = $noticiasDir . '/' . $item;

            $title = '';
            $body = '';
            $image = '';
            $date = filemtime($fullPath);
            $docFile = null;
            $isFolder = is_dir($fullPath);

            if ($isFolder) {
                $subFiles = scandir($fullPath);
                $imgFile = null;
                $txtCandidate = null;
                $otherDocCandidate = null;

                if ($subFiles !== false) {
                    foreach ($subFiles as $sf) {
                        if ($sf === '.' || $sf === '..' || strpos($sf, '.') === 0) continue;
                        $ext = strtolower(pathinfo($sf, PATHINFO_EXTENSION));
                        $sfPath = $fullPath . '/' . $sf;

                        // Priorizar .txt (creado por el panel) sobre .docx/.rtf antiguos si coexistieran
                        if ($ext === 'txt' && !$txtCandidate) {
                            $txtCandidate = $sfPath;
                        } elseif (in_array($ext, ['docx', 'rtf']) && !$otherDocCandidate) {
                            $otherDocCandidate = $sfPath;
                        }

                        if (in_array($ext, ['webp', 'jpg', 'jpeg', 'png', 'gif', 'svg'])) {
                            // Preferir cabecera.webp / cabecera.jpg si existe
                            if (!$imgFile || stripos($sf, 'cabecera.') === 0) {
                                $mtime = @filemtime($sfPath) ?: time();
                                $imgFile = 'noticias/' . rawurlencode($item) . '/' . rawurlencode($sf) . '?v=' . $mtime;
                            }
                        }
                    }
                }

                $docFile = $txtCandidate ?: $otherDocCandidate;
                if ($docFile) {
                    $date = filemtime($docFile);
                }
                $image = $imgFile ? $imgFile : 'assets/img/brand/banner-img10.webp';
            } else {
                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                if (in_array($ext, ['docx', 'rtf', 'txt'])) {
                    $docFile = $fullPath;
                    $date = filemtime($docFile);
                    $baseName = pathinfo($item, PATHINFO_FILENAME);
                    foreach (['webp', 'jpg', 'jpeg', 'png', 'gif', 'JPG', 'JPEG', 'PNG', 'WEBP'] as $imgExt) {
                        $imgCandidate = $noticiasDir . '/' . $baseName . '.' . $imgExt;
                        if (file_exists($imgCandidate)) {
                            $mtime = @filemtime($imgCandidate) ?: time();
                            $image = 'noticias/' . rawurlencode($baseName . '.' . $imgExt) . '?v=' . $mtime;
                            break;
                        }
                    }
                    if (!$image) {
                        $image = 'assets/img/brand/banner-img10.webp';
                    }
                }
            }

            if ($docFile && file_exists($docFile)) {
                $ext = strtolower(pathinfo($docFile, PATHINFO_EXTENSION));
                if ($ext === 'docx') {
                    $rawText = parseDocxText($docFile);
                } elseif ($ext === 'rtf') {
                    $rawText = parseRtfText($docFile);
                } else {
                    $rawText = parseTxtText($docFile);
                }

                $lines = preg_split("/\r\n|\n|\r/", trim($rawText));
                $cleanLines = [];
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed !== '') {
                        $cleanLines[] = $trimmed;
                    }
                }

                if (!empty($cleanLines)) {
                    $title = array_shift($cleanLines);
                    $body = implode("\n\n", $cleanLines);
                    $firstPara = count($cleanLines) > 0 ? $cleanLines[0] : '';
                    $excerpt = $firstPara !== ''
                        ? (mb_substr($firstPara, 0, 150) . (mb_strlen($firstPara) > 150 ? '...' : ''))
                        : '';

                    $date = parseDateFromName($item . ' ' . basename($docFile), $date);

                    $articles[] = [
                        'id' => md5($item),
                        'folder' => $item,
                        'isFolder' => $isFolder,
                        'title' => $title,
                        'excerpt' => $excerpt,
                        'content' => $body,
                        'image' => $image,
                        'date' => date('d M Y', $date),
                        'isoDate' => date('Y-m-d', $date),
                        'timestamp' => $date
                    ];
                }
            }
        }

        usort($articles, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });

        if ($persistJson) {
            $jsonOutput = json_encode($articles, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            @file_put_contents($noticiasDir . '/news.json', $jsonOutput);
        }

        return $articles;
    }

    function syncNewsToStaticFiles($articles, $rootDir) {
        $baseUrl = 'https://www.barcinomeats.co.uk';

        // 1. Sincronizar index.html (#newsGrid + JSON-LD NewsArticle)
        $indexPath = $rootDir . '/index.html';
        if (is_file($indexPath) && is_writable($indexPath)) {
            $html = file_get_contents($indexPath);
            if ($html !== false) {
                $total = count($articles);
                $initialLimit = 7;
                $shown = array_slice($articles, 0, $initialLimit);

                if ($total === 0) {
                    $gridHtml = '<div class="news-grid news-layout--empty" id="newsGrid" data-count="0">' . "\n"
                        . '                <div style="text-align: center; color: var(--text-muted); padding: 2rem; width: 100%;">' . "\n"
                        . '                    <p>No recent news articles published yet.</p>' . "\n"
                        . '                </div>' . "\n"
                        . '            </div>';
                } else {
                    $featureFirst = false;
                    if ($total === 1) {
                        $layoutClass = 'news-layout--single';
                        $featureFirst = true;
                    } elseif ($total === 2) {
                        $layoutClass = 'news-layout--duo';
                    } elseif ($total === 3) {
                        $layoutClass = 'news-layout--trio';
                    } else {
                        $layoutClass = 'news-layout--editorial';
                        $featureFirst = true;
                    }

                    $cardsHtml = [];
                    foreach ($shown as $idx => $art) {
                        $isFeat = $featureFirst && $idx === 0;
                        $featCls = $isFeat ? ' news-card--featured' : '';
                        $titleEsc = htmlspecialchars((string)($art['title'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $excerptEsc = htmlspecialchars((string)($art['excerpt'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $dateEsc = htmlspecialchars((string)($art['date'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $imgEsc = htmlspecialchars((string)($art['image'] ?? 'assets/img/brand/banner-img10.webp'), ENT_QUOTES, 'UTF-8');
                        $badge = $isFeat
                            ? '<div class="news-meta-row"><span class="news-date">' . $dateEsc . '</span><span class="news-badge-latest">Latest</span></div>'
                            : '<span class="news-date">' . $dateEsc . '</span>';

                        $cardsHtml[] = '                <article class="news-card' . $featCls . '">' . "\n"
                            . '                    <div class="news-thumb" data-index="' . $idx . '">' . "\n"
                            . '                        <img src="' . $imgEsc . '" alt="' . $titleEsc . '" loading="lazy" decoding="async">' . "\n"
                            . '                    </div>' . "\n"
                            . '                    <div class="news-body">' . "\n"
                            . '                        ' . $badge . "\n"
                            . '                        <h3 class="news-title">' . $titleEsc . '</h3>' . "\n"
                            . '                        <p class="news-excerpt">' . $excerptEsc . '</p>' . "\n"
                            . '                        <button type="button" class="btn-read-more" data-index="' . $idx . '">' . "\n"
                            . '                            Read More <i class="las la-arrow-right" aria-hidden="true"></i>' . "\n"
                            . '                        </button>' . "\n"
                            . '                    </div>' . "\n"
                            . '                </article>';
                    }

                    $extraBtn = '';
                    if ($total > $initialLimit) {
                        $remaining = $total - $initialLimit;
                        $extraBtn = "\n" . '                <div class="news-load-more-wrap">' . "\n"
                            . '                    <button type="button" class="btn-outline-gold news-load-more-btn" id="newsLoadMoreBtn">' . "\n"
                            . '                        Load More News (' . $remaining . ')' . "\n"
                            . '                    </button>' . "\n"
                            . '                </div>';
                    }

                    $gridHtml = '<div class="news-grid ' . $layoutClass . '" id="newsGrid" data-count="' . $total . '">' . "\n"
                        . implode("\n", $cardsHtml) . $extraBtn . "\n"
                        . '            </div>';
                }

                $startMarker = '<!-- NEWS_GRID_START -->';
                $endMarker = '<!-- NEWS_GRID_END -->';
                $startPos = strpos($html, $startMarker);
                $endPos = strpos($html, $endMarker);
                if ($startPos !== false && $endPos !== false && $endPos > $startPos) {
                    $html = substr($html, 0, $startPos + strlen($startMarker))
                        . "\n            " . $gridHtml . "\n            "
                        . substr($html, $endPos);
                }

                // Sincronizar nodos NewsArticle en JSON-LD
                if (preg_match('/(<script type="application\/ld\+json">\s*)(.*?)(\s*<\/script>)/s', $html, $m, PREG_OFFSET_CAPTURE)) {
                    $ld = json_decode($m[2][0], true);
                    if (is_array($ld) && isset($ld['@graph']) && is_array($ld['@graph'])) {
                        $filteredGraph = [];
                        foreach ($ld['@graph'] as $node) {
                            if (($node['@type'] ?? '') !== 'NewsArticle') {
                                $filteredGraph[] = $node;
                            }
                        }
                        foreach ($articles as $art) {
                            $imgRel = preg_replace('/\?.*$/', '', (string)($art['image'] ?? 'assets/img/brand/banner-img10.webp'));
                            $filteredGraph[] = [
                                '@type' => 'NewsArticle',
                                'headline' => (string)($art['title'] ?? ''),
                                'description' => (string)($art['excerpt'] ?? ''),
                                'articleBody' => (string)($art['content'] ?? ''),
                                'datePublished' => (string)($art['isoDate'] ?? date('Y-m-d')),
                                'image' => $baseUrl . '/' . ltrim($imgRel, '/'),
                                'author' => ['@id' => $baseUrl . '/#pedro-perez'],
                                'publisher' => ['@id' => $baseUrl . '/#organization'],
                                'mainEntityOfPage' => $baseUrl . '/#news',
                            ];
                        }
                        $ld['@graph'] = $filteredGraph;
                        $encodedLd = json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                        if ($encodedLd !== false) {
                            $html = substr($html, 0, $m[2][1]) . $encodedLd . substr($html, $m[2][1] + strlen($m[2][0]));
                        }
                    }
                }

                @file_put_contents($indexPath, $html);
            }
        }

        // 2. Sincronizar llms.txt (sección Latest News)
        $llmsPath = $rootDir . '/llms.txt';
        if (is_file($llmsPath) && is_writable($llmsPath)) {
            $llms = file_get_contents($llmsPath);
            if ($llms !== false) {
                $startMarker = '<!-- LATEST_NEWS_START -->';
                $endMarker = '<!-- LATEST_NEWS_END -->';
                $startPos = strpos($llms, $startMarker);
                $endPos = strpos($llms, $endMarker);
                if ($startPos !== false && $endPos !== false && $endPos > $startPos) {
                    $lines = [];
                    foreach (array_slice($articles, 0, 10) as $art) {
                        $lines[] = '- **' . ($art['date'] ?? '') . ' — ' . ($art['title'] ?? '') . '**: ' . ($art['excerpt'] ?? '');
                    }
                    $newsBlock = !empty($lines) ? implode("\n", $lines) : '- No news articles published yet.';
                    $llms = substr($llms, 0, $startPos + strlen($startMarker))
                        . "\n" . $newsBlock . "\n"
                        . substr($llms, $endPos);
                    @file_put_contents($llmsPath, $llms);
                }
            }
        }

        // 3. Actualizar lastmod en sitemap.xml
        $sitemapPath = $rootDir . '/sitemap.xml';
        if (is_file($sitemapPath) && is_writable($sitemapPath)) {
            $sitemap = file_get_contents($sitemapPath);
            if ($sitemap !== false) {
                $sitemap = preg_replace('/<lastmod>\d{4}-\d{2}-\d{2}<\/lastmod>/', '<lastmod>' . date('Y-m-d') . '</lastmod>', $sitemap, 1);
                @file_put_contents($sitemapPath, $sitemap);
            }
        }
    }
}

// Solo emitir respuesta HTTP si api/news.php es llamado directamente
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Access-Control-Allow-Origin: *');

    $noticiasDir = __DIR__ . '/../noticias';
    $articles = scanBarcinoNews($noticiasDir, true);
    echo json_encode($articles, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
