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
                $image = $imgFile ? $imgFile : 'assets/img/brand/banner-img10.png';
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
                        $image = 'assets/img/brand/banner-img10.png';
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
