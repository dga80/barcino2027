<?php
/**
 * Barcino Meats - Panel Privado de Gestión de Noticias
 * Editor de noticias (Título, Fecha, Texto, Imagen) con motor de adaptación de imágenes 4:3.
 */

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../api/news.php';

$noticiasDir = realpath(__DIR__ . '/../noticias') ?: (__DIR__ . '/../noticias');
if (!is_dir($noticiasDir)) {
    @mkdir($noticiasDir, 0755, true);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

function verifyPasswordInput(string $input): bool {
    if (defined('ADMIN_PASSWORD_HASH') && ADMIN_PASSWORD_HASH !== '') {
        return password_verify($input, ADMIN_PASSWORD_HASH);
    }
    return hash_equals((string)ADMIN_PASSWORD, $input);
}

function slugifyNews(string $text): string {
    $text = mb_strtolower(trim($text), 'UTF-8');
    $replacements = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ];
    $text = strtr($text, $replacements);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string)$text, '-');
    $text = substr($text, 0, 42);
    return $text !== '' ? $text : 'articulo';
}

function safeNewsEntryName(string $name): string {
    $clean = basename($name);
    if ($clean === '' || $clean === '.' || $clean === '..' || strpos($clean, '..') !== false) {
        return '';
    }
    return $clean;
}

function removeDirectoryRecursive(string $dir): bool {
    if (!is_dir($dir)) {
        return false;
    }
    $items = scandir($dir);
    if ($items === false) {
        return false;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            removeDirectoryRecursive($path);
        } else {
            @unlink($path);
        }
    }
    return @rmdir($dir);
}

/**
 * Motor de adaptación de imagen en servidor (PHP GD).
 * Garantiza proporción 4:3 (1200x900), orientación EXIF correcta y compresión óptima WebP/JPG.
 */
function processAndSaveNewsImage(array $file, string $destDir, float $focalX = 0.5, float $focalY = 0.35, string $fitMode = 'cover'): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Error al subir la imagen (código ' . (int)($file['error'] ?? -1) . ').'];
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'La imagen supera el tamaño máximo permitido (12 MB).'];
    }

    $tmpPath = $file['tmp_name'];
    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => 'El archivo seleccionado no es una imagen válida.'];
    }

    $mime = $imgInfo['mime'] ?? '';
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Formato no compatible. Usa JPG, PNG, WebP o GIF.'];
    }

    // Borrar imágenes anteriores en la carpeta destino
    $existing = scandir($destDir);
    if ($existing !== false) {
        foreach ($existing as $ef) {
            if ($ef === '.' || $ef === '..') continue;
            $ext = strtolower(pathinfo($ef, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                @unlink($destDir . '/' . $ef);
            }
        }
    }

    $targetW = TARGET_IMAGE_WIDTH;
    $targetH = TARGET_IMAGE_HEIGHT;
    $quality = TARGET_IMAGE_QUALITY;

    // Si ya viene optimizada desde el motor Canvas en cliente (<= 1200x900 y WebP/JPEG ligero)
    $srcW = (int)$imgInfo[0];
    $srcH = (int)$imgInfo[1];
    $alreadyOptimal = ($srcW <= $targetW && $srcH <= $targetH && $file['size'] <= 450 * 1024 && in_array($mime, ['image/webp', 'image/jpeg'], true));

    if ($alreadyOptimal || !extension_loaded('gd')) {
        $extMap = [
            'image/webp' => 'webp',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
        ];
        $ext = $extMap[$mime] ?? 'jpg';
        $destFile = $destDir . '/cabecera.' . $ext;
        if (!move_uploaded_file($tmpPath, $destFile)) {
            if (!@copy($tmpPath, $destFile)) {
                return ['ok' => false, 'error' => 'No se pudo guardar la imagen en el servidor.'];
            }
        }
        return ['ok' => true, 'file' => basename($destFile)];
    }

    // Procesamiento completo con GD
    $srcImg = null;
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        $srcImg = @imagecreatefromjpeg($tmpPath);
        if ($srcImg && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmpPath);
            $orientation = (int)($exif['Orientation'] ?? 1);
            if ($orientation === 3) {
                $srcImg = imagerotate($srcImg, 180, 0);
            } elseif ($orientation === 6) {
                $srcImg = imagerotate($srcImg, -90, 0);
            } elseif ($orientation === 8) {
                $srcImg = imagerotate($srcImg, 90, 0);
            }
        }
    } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        $srcImg = @imagecreatefrompng($tmpPath);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $srcImg = @imagecreatefromwebp($tmpPath);
    } elseif ($mime === 'image/gif' && function_exists('imagecreatefromgif')) {
        $srcImg = @imagecreatefromgif($tmpPath);
    }

    if (!$srcImg) {
        return ['ok' => false, 'error' => 'No se pudo procesar la imagen en el servidor.'];
    }

    $origW = imagesx($srcImg);
    $origH = imagesy($srcImg);

    $dstImg = imagecreatetruecolor($targetW, $targetH);
    $bgColor = imagecolorallocate($dstImg, 32, 16, 26);
    imagefill($dstImg, 0, 0, $bgColor);

    $targetRatio = $targetW / $targetH;
    $origRatio = $origW / max(1, $origH);

    if ($fitMode === 'contain') {
        // Ajustar completa centrada sin recortar
        if ($origRatio > $targetRatio) {
            $drawW = $targetW;
            $drawH = (int)round($targetW / $origRatio);
            $dstX = 0;
            $dstY = (int)round(($targetH - $drawH) / 2);
        } else {
            $drawH = $targetH;
            $drawW = (int)round($targetH * $origRatio);
            $dstX = (int)round(($targetW - $drawW) / 2);
            $dstY = 0;
        }
        imagecopyresampled($dstImg, $srcImg, $dstX, $dstY, 0, 0, $drawW, $drawH, $origW, $origH);
    } else {
        // Recorte inteligente 4:3 respetando punto focal
        $focalX = max(0.0, min(1.0, $focalX));
        $focalY = max(0.0, min(1.0, $focalY));

        if ($origRatio > $targetRatio) {
            $cropH = $origH;
            $cropW = (int)round($origH * $targetRatio);
            $cropX = (int)round(($origW - $cropW) * $focalX);
            $cropY = 0;
        } else {
            $cropW = $origW;
            $cropH = (int)round($origW / $targetRatio);
            $cropX = 0;
            $cropY = (int)round(($origH - $cropH) * $focalY);
        }
        imagecopyresampled($dstImg, $srcImg, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);
    }

    $saved = false;
    $savedName = '';
    if (function_exists('imagewebp')) {
        $savedName = 'cabecera.webp';
        $saved = @imagewebp($dstImg, $destDir . '/' . $savedName, $quality);
    }
    if (!$saved) {
        $savedName = 'cabecera.jpg';
        $saved = @imagejpeg($dstImg, $destDir . '/' . $savedName, $quality);
    }

    unset($srcImg, $dstImg);

    if (!$saved) {
        return ['ok' => false, 'error' => 'No se pudo escribir la imagen optimizada en disco.'];
    }
    return ['ok' => true, 'file' => $savedName];
}

// Estado de mensajes flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function redirectWithFlash(string $type, string $message, string $query = ''): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    $loc = 'index.php' . ($query !== '' ? '?' . $query : '');
    header('Location: ' . $loc);
    exit;
}

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, $postedCsrf)) {
        redirectWithFlash('error', 'La sesión del formulario ha caducado. Inténtalo de nuevo.');
    }

    if ($action === 'login') {
        $lockUntil = (int)($_SESSION['login_lock_until'] ?? 0);
        if ($lockUntil > time()) {
            $wait = $lockUntil - time();
            redirectWithFlash('error', "Demasiados intentos fallidos. Espera {$wait} segundos.");
        }

        $user = trim((string)($_POST['username'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');

        if (hash_equals(ADMIN_USERNAME, $user) && verifyPasswordInput($pass)) {
            session_regenerate_id(true);
            $_SESSION['barcino_admin_auth'] = true;
            $_SESSION['login_attempts'] = 0;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            redirectWithFlash('success', 'Sesión iniciada correctamente.');
        } else {
            $attempts = (int)($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= 5) {
                $_SESSION['login_lock_until'] = time() + 60;
                $_SESSION['login_attempts'] = 0;
            }
            redirectWithFlash('error', 'Usuario o contraseña incorrectos.');
        }
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php');
        exit;
    }

    // Resto de acciones requieren sesión iniciada
    if (empty($_SESSION['barcino_admin_auth'])) {
        redirectWithFlash('error', 'Debes iniciar sesión primero.');
    }

    if ($action === 'save') {
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $dateInput = trim((string)($_POST['date'] ?? date('Y-m-d')));
        $editFolder = safeNewsEntryName((string)($_POST['edit_folder'] ?? ''));
        $focalX = (float)($_POST['focal_x'] ?? 0.5);
        $focalY = (float)($_POST['focal_y'] ?? 0.35);
        $fitMode = ($_POST['fit_mode'] ?? 'cover') === 'contain' ? 'contain' : 'cover';

        if ($title === '' || $content === '') {
            redirectWithFlash('error', 'El título y el texto de la noticia son obligatorios.');
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateInput, $dm)) {
            $dateInput = date('Y-m-d');
            preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateInput, $dm);
        }
        $dateTag = $dm[3] . '_' . $dm[2] . '_' . $dm[1]; // DD_MM_YYYY
        $slug = slugifyNews($title);

        $targetDir = '';
        $isEditing = false;

        if ($editFolder !== '' && is_dir($noticiasDir . '/' . $editFolder)) {
            $isEditing = true;
            $targetDir = $noticiasDir . '/' . $editFolder;

            // Si cambió la fecha y la carpeta actual llevaba otra fecha, renombrarla limpiamente
            if (preg_match('/\d{2}[_\-]\d{2}[_\-]\d{4}/', $editFolder) && strpos($editFolder, $dateTag) === false) {
                $newFolderName = 'noticia_' . $dateTag . '_' . $slug;
                $candidateDir = $noticiasDir . '/' . $newFolderName;
                $suffix = 2;
                while (file_exists($candidateDir) && $candidateDir !== $targetDir) {
                    $candidateDir = $noticiasDir . '/' . $newFolderName . '_' . $suffix;
                    $suffix++;
                }
                if (@rename($targetDir, $candidateDir)) {
                    $targetDir = $candidateDir;
                }
            }
        } else {
            $folderBase = 'noticia_' . $dateTag . '_' . $slug;
            $targetDir = $noticiasDir . '/' . $folderBase;
            $suffix = 2;
            while (file_exists($targetDir)) {
                $targetDir = $noticiasDir . '/' . $folderBase . '_' . $suffix;
                $suffix++;
            }
            if (!@mkdir($targetDir, 0755, true)) {
                redirectWithFlash('error', 'No se pudo crear la carpeta de la noticia. Revisa los permisos de /noticias/.');
            }
        }

        // Normalizar saltos de línea y guardar noticia.txt (línea 1 = título, resto = cuerpo)
        $cleanTitle = preg_replace("/[\r\n]+/", ' ', $title);
        $cleanContent = preg_replace("/\r\n|\r/", "\n", $content);
        $txtPayload = $cleanTitle . "\n\n" . $cleanContent . "\n";

        if (@file_put_contents($targetDir . '/noticia.txt', $txtPayload) === false) {
            redirectWithFlash('error', 'No se pudo guardar el texto de la noticia.');
        }

        // Al editar una noticia antigua en .docx/.rtf, eliminar los documentos antiguos para evitar duplicados
        if ($isEditing) {
            $sub = scandir($targetDir);
            if ($sub !== false) {
                foreach ($sub as $sf) {
                    $ext = strtolower(pathinfo($sf, PATHINFO_EXTENSION));
                    if (in_array($ext, ['docx', 'rtf'], true) || ($ext === 'txt' && $sf !== 'noticia.txt')) {
                        @unlink($targetDir . '/' . $sf);
                    }
                }
            }
        }

        // Procesar imagen si se subió una nueva
        if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $imgResult = processAndSaveNewsImage($_FILES['image'], $targetDir, $focalX, $focalY, $fitMode);
            if (!$imgResult['ok']) {
                redirectWithFlash('error', 'Noticia guardada, pero hubo un problema con la imagen: ' . $imgResult['error']);
            }
        }

        // Regenerar noticias/news.json y sincronizar index.html / llms.txt / sitemap.xml
        $updatedArticles = scanBarcinoNews($noticiasDir, true);
        if (function_exists('syncNewsToStaticFiles')) {
            syncNewsToStaticFiles($updatedArticles, dirname($noticiasDir));
        }

        $msg = $isEditing ? 'Noticia actualizada correctamente.' : 'Noticia publicada correctamente en la web.';
        redirectWithFlash('success', $msg);
    }

    if ($action === 'delete') {
        $target = safeNewsEntryName((string)($_POST['folder'] ?? ''));
        if ($target === '' || $target === 'news.json') {
            redirectWithFlash('error', 'Elemento no válido.');
        }
        $fullPath = $noticiasDir . '/' . $target;
        $realBase = realpath($noticiasDir);
        $realTarget = realpath($fullPath);

        if (!$realBase || !$realTarget || strpos($realTarget, $realBase . DIRECTORY_SEPARATOR) !== 0) {
            redirectWithFlash('error', 'No se encontró la noticia seleccionada.');
        }

        if (is_dir($realTarget)) {
            removeDirectoryRecursive($realTarget);
        } else {
            $baseName = pathinfo($target, PATHINFO_FILENAME);
            @unlink($realTarget);
            foreach (['webp', 'jpg', 'jpeg', 'png', 'gif'] as $ext) {
                $paired = $noticiasDir . '/' . $baseName . '.' . $ext;
                if (file_exists($paired)) {
                    @unlink($paired);
                }
            }
        }

        $updatedArticles = scanBarcinoNews($noticiasDir, true);
        if (function_exists('syncNewsToStaticFiles')) {
            syncNewsToStaticFiles($updatedArticles, dirname($noticiasDir));
        }
        redirectWithFlash('success', 'Noticia eliminada correctamente.');
    }
}

$isAuthenticated = !empty($_SESSION['barcino_admin_auth']);
$articles = $isAuthenticated ? scanBarcinoNews($noticiasDir, false) : [];

// Modo edición si viene ?edit=<folder>
$editingArticle = null;
if ($isAuthenticated && !empty($_GET['edit'])) {
    $editReq = safeNewsEntryName((string)$_GET['edit']);
    foreach ($articles as $art) {
        if ($art['folder'] === $editReq && !empty($art['isFolder'])) {
            $editingArticle = $art;
            break;
        }
    }
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Barcino Meats · Gestor de Noticias</title>
    <link rel="icon" href="../assets/img/brand/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Source+Sans+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #77143c;
            --bg-deep: #141218;
            --surface: #1e1a22;
            --surface-2: #27222d;
            --card-pink: #841843;
            --accent-gold: #debf7c;
            --accent-gold-dark: #ad935b;
            --text-white: #ffffff;
            --text-muted: rgba(255, 255, 255, 0.74);
            --border-subtle: rgba(255, 255, 255, 0.1);
            --border-gold: rgba(222, 191, 124, 0.35);
            --success: #2ea86a;
            --danger: #d94c5c;
            --font-heading: 'Montserrat', sans-serif;
            --font-body: 'Source Sans Pro', sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: var(--font-body);
            background: radial-gradient(circle at top right, rgba(119, 20, 60, 0.45), transparent 48%), var(--bg-deep);
            color: var(--text-white);
            min-height: 100vh;
            line-height: 1.55;
        }

        h1, h2, h3, h4 { font-family: var(--font-heading); font-weight: 600; }

        /* Topbar */
        .topbar {
            background: rgba(20, 18, 24, 0.9);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.9rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }
        .topbar-brand img {
            height: 36px;
            width: auto;
        }
        .topbar-badge {
            font-family: var(--font-heading);
            font-size: 0.72rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--accent-gold);
            border: 1px solid var(--border-gold);
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
        }
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            font-family: var(--font-heading);
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 0.65rem 1.25rem;
            border-radius: 999px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.18s ease, background 0.2s ease, border-color 0.2s ease, opacity 0.2s ease;
        }
        .btn:active { transform: scale(0.98); }
        .btn-gold {
            background: var(--accent-gold);
            color: #1a1216;
        }
        .btn-gold:hover { background: #ebd196; }
        .btn-outline {
            background: transparent;
            color: var(--text-white);
            border-color: var(--border-subtle);
        }
        .btn-outline:hover { border-color: var(--accent-gold); color: var(--accent-gold); }
        .btn-danger {
            background: rgba(217, 76, 92, 0.16);
            color: #ff99a4;
            border-color: rgba(217, 76, 92, 0.4);
        }
        .btn-danger:hover { background: var(--danger); color: #fff; }
        .btn-sm { padding: 0.42rem 0.85rem; font-size: 0.72rem; }
        .btn[disabled] { opacity: 0.55; cursor: not-allowed; }

        /* Alerts */
        .flash {
            width: calc(100% - 2rem);
            max-width: 1180px;
            margin: 1rem auto 0;
            padding: 0.85rem 1.1rem;
            border-radius: 10px;
            font-size: 0.92rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .flash.success { background: rgba(46, 168, 106, 0.16); border: 1px solid rgba(46, 168, 106, 0.45); color: #9df2c4; }
        .flash.error { background: rgba(217, 76, 92, 0.18); border: 1px solid rgba(217, 76, 92, 0.5); color: #ffb3bc; }

        /* Login screen */
        .login-wrap {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 2.25rem 2rem;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .login-logo {
            display: block;
            height: 46px;
            margin: 0 auto 1.2rem;
        }
        .login-card h1 {
            text-align: center;
            font-size: 1.35rem;
            margin-bottom: 0.35rem;
        }
        .login-sub {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.92rem;
            margin-bottom: 1.6rem;
        }

        /* Main container */
        .admin-shell {
            width: 100%;
            max-width: 1220px;
            margin: 0 auto;
            padding: 1.75rem 1.5rem 4rem;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 2rem;
        }

        .editor-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(300px, 0.9fr);
            gap: 1.75rem;
            align-items: start;
            min-width: 0;
        }

        .panel {
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 1.6rem;
            min-width: 0;
            width: 100%;
            overflow-wrap: break-word;
        }
        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.35rem;
            padding-bottom: 0.9rem;
            border-bottom: 1px solid var(--border-subtle);
        }
        .panel-header h2 { font-size: 1.15rem; }
        .panel-hint { font-size: 0.85rem; color: var(--text-muted); }

        /* Form fields */
        .field { margin-bottom: 1.15rem; }
        .field-row {
            display: grid;
            grid-template-columns: 1fr 190px;
            gap: 1rem;
        }
        label {
            display: block;
            font-family: var(--font-heading);
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--accent-gold);
            margin-bottom: 0.45rem;
        }
        input[type="text"],
        input[type="password"],
        input[type="date"],
        textarea {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            background: var(--surface-2);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            color: var(--text-white);
            font-family: var(--font-body);
            font-size: 1rem;
            padding: 0.72rem 0.95rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: var(--accent-gold);
            box-shadow: 0 0 0 3px rgba(222, 191, 124, 0.16);
        }
        .password-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrap input {
            padding-right: 2.85rem;
        }
        .password-toggle {
            position: absolute;
            right: 0.45rem;
            background: transparent;
            border: none;
            color: var(--text-muted);
            width: 2.1rem;
            height: 2.1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.2s ease, background 0.2s ease;
        }
        .password-toggle:hover,
        .password-toggle:focus-visible {
            color: var(--accent-gold);
            background: rgba(222, 191, 124, 0.12);
            outline: none;
        }
        .password-toggle svg {
            width: 19px;
            height: 19px;
            display: block;
        }
        textarea {
            min-height: 180px;
            resize: vertical;
            line-height: 1.65;
        }
        .field-meta {
            display: flex;
            justify-content: space-between;
            margin-top: 0.35rem;
            font-size: 0.82rem;
            color: var(--text-muted);
        }

        /* Image Engine Dropzone & Controls */
        .dropzone {
            border: 2px dashed var(--border-gold);
            background: rgba(119, 20, 60, 0.14);
            border-radius: 12px;
            padding: 1.3rem;
            text-align: center;
            cursor: pointer;
            transition: background 0.2s ease, border-color 0.2s ease;
        }
        .dropzone:hover, .dropzone.dragover {
            background: rgba(119, 20, 60, 0.28);
            border-color: var(--accent-gold);
        }
        .dropzone input[type="file"] { display: none; }
        .dropzone-title {
            font-family: var(--font-heading);
            font-size: 0.92rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .dropzone-sub {
            font-size: 0.84rem;
            color: var(--text-muted);
        }

        .image-engine-box {
            margin-top: 1rem;
            padding: 1rem;
            background: var(--surface-2);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            display: none;
        }
        .image-engine-box.active { display: block; }
        .engine-stats {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.82rem;
            color: #9df2c4;
            margin-bottom: 0.85rem;
            padding: 0.45rem 0.7rem;
            background: rgba(46, 168, 106, 0.12);
            border-radius: 8px;
        }
        .engine-controls {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
        }
        .mode-pills {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.85rem;
        }
        .mode-pill {
            flex: 1;
            background: var(--surface);
            color: var(--text-muted);
            border: 1px solid var(--border-subtle);
            border-radius: 8px;
            padding: 0.5rem 0.65rem;
            font-size: 0.8rem;
            font-family: var(--font-heading);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .mode-pill.active {
            background: rgba(222, 191, 124, 0.18);
            border-color: var(--accent-gold);
            color: var(--accent-gold);
        }
        .range-group label {
            display: flex;
            justify-content: space-between;
            font-size: 0.72rem;
            margin-bottom: 0.25rem;
        }
        .range-group input[type="range"] {
            width: 100%;
            accent-color: var(--accent-gold);
        }

        /* Live Capsule Preview (Matches public website) */
        .preview-sticky {
            position: sticky;
            top: 5.2rem;
        }
        .preview-stage {
            background: var(--bg-primary);
            border-radius: 14px;
            padding: 1.35rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .preview-capsule {
            background: var(--card-pink);
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.28);
        }
        .preview-thumb {
            width: 100%;
            aspect-ratio: 4 / 3;
            background: rgba(0, 0, 0, 0.28);
            overflow: hidden;
            position: relative;
        }
        .preview-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .preview-body {
            padding: 1.35rem;
        }
        .preview-date {
            display: inline-block;
            font-size: 0.74rem;
            font-family: var(--font-heading);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--accent-gold);
            background: rgba(222, 191, 124, 0.14);
            border: 1px solid rgba(222, 191, 124, 0.3);
            padding: 0.22rem 0.65rem;
            border-radius: 999px;
            margin-bottom: 0.75rem;
        }
        .preview-title {
            font-size: 1.15rem;
            line-height: 1.35;
            margin-bottom: 0.6rem;
        }
        .preview-excerpt {
            font-size: 0.92rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .preview-more {
            font-family: var(--font-heading);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--accent-gold);
            letter-spacing: 0.05em;
        }

        /* Published articles list */
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(260px, 100%), 1fr));
            gap: 1.25rem;
            min-width: 0;
        }
        .article-item {
            background: var(--surface-2);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .article-item-img {
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            background: rgba(0, 0, 0, 0.3);
        }
        .article-item-body {
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            flex: 1;
        }
        .article-item-date {
            font-size: 0.76rem;
            color: var(--accent-gold);
            text-transform: uppercase;
            font-weight: 600;
        }
        .article-item-title {
            font-size: 1rem;
            line-height: 1.35;
        }
        .article-item-actions {
            margin-top: auto;
            padding-top: 0.85rem;
            display: flex;
            gap: 0.5rem;
        }
        .article-item-actions .btn { flex: 1; }

        /* Native confirmation dialog */
        dialog {
            margin: auto;
            background: var(--surface);
            color: var(--text-white);
            border: 1px solid var(--border-gold);
            border-radius: 16px;
            padding: 1.75rem;
            max-width: 420px;
            width: calc(100% - 2rem);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6);
        }
        dialog::backdrop {
            background: rgba(0, 0, 0, 0.72);
            backdrop-filter: blur(4px);
        }
        dialog h3 { margin-bottom: 0.6rem; font-size: 1.15rem; }
        dialog p { color: var(--text-muted); margin-bottom: 1.4rem; font-size: 0.95rem; }
        .dialog-actions { display: flex; justify-content: flex-end; gap: 0.7rem; }

        @media (max-width: 960px) {
            .editor-layout { grid-template-columns: minmax(0, 1fr); }
            .preview-sticky { position: static; }
        }
        @media (max-width: 600px) {
            .topbar {
                position: static;
                flex-wrap: wrap;
                padding: 0.8rem 1rem;
                gap: 0.75rem;
            }
            .topbar-brand { gap: 0.65rem; }
            .topbar-brand img { height: 30px; }
            .topbar-actions {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
            }
            .flash {
                width: calc(100% - 1.5rem);
                margin: 0.85rem auto 0;
            }
            .admin-shell {
                padding: 1rem 0.75rem 3rem;
                gap: 1.25rem;
            }
            .panel {
                padding: 1.15rem 1rem;
                border-radius: 14px;
            }
            .panel-header {
                flex-wrap: wrap;
                margin-bottom: 1.1rem;
            }
            .field-row,
            .engine-controls,
            .articles-grid {
                grid-template-columns: minmax(0, 1fr);
            }
            .mode-pills {
                flex-direction: column;
            }
            .preview-stage {
                padding: 0.85rem;
            }
            .login-card {
                padding: 1.75rem 1.25rem;
            }
        }
    </style>
</head>
<body>

<?php if (!$isAuthenticated): ?>
    <main class="login-wrap">
        <div class="login-card">
            <img src="../assets/img/brand/logo-light_P175_2.png" alt="Barcino Meats" class="login-logo">
            <h1>Gestor de Noticias</h1>
            <p class="login-sub">Acceso privado para publicar y actualizar noticias en la web.</p>

            <?php if ($flash): ?>
                <div class="flash <?= h($flash['type']) ?>" style="margin: 0 0 1.2rem;">
                    <span><?= h($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="index.php" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="login">

                <div class="field">
                    <label for="username">Usuario</label>
                    <input id="username" name="username" type="text" required autocomplete="username" autofocus>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="password-wrap">
                        <input id="password" name="password" type="password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" id="togglePasswordBtn" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                            <svg id="eyeIconShow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg id="eyeIconHide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-gold" style="width: 100%; margin-top: 0.4rem;">Entrar al panel</button>
            </form>
        </div>
    </main>
    <script>
    (() => {
        const input = document.getElementById('password');
        const btn = document.getElementById('togglePasswordBtn');
        const iconShow = document.getElementById('eyeIconShow');
        const iconHide = document.getElementById('eyeIconHide');
        if (!input || !btn) return;
        btn.addEventListener('click', () => {
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            btn.setAttribute('aria-pressed', String(!visible));
            btn.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            btn.title = visible ? 'Mostrar contraseña' : 'Ocultar contraseña';
            iconShow.style.display = visible ? 'block' : 'none';
            iconHide.style.display = visible ? 'none' : 'block';
            input.focus();
        });
    })();
    </script>
<?php else: ?>
    <header class="topbar">
        <div class="topbar-brand">
            <img src="../assets/img/brand/logo-light_P175_2.png" alt="Barcino Meats">
            <span class="topbar-badge">Panel de Noticias</span>
        </div>
        <div class="topbar-actions">
            <a href="../#news" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Ver web pública</a>
            <form method="post" action="index.php" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-outline btn-sm">Salir</button>
            </form>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="flash <?= h($flash['type']) ?>" role="status">
            <span><?= h($flash['message']) ?></span>
        </div>
    <?php endif; ?>

    <main class="admin-shell">
        <section class="editor-layout">
            <!-- Columna izquierda: Editor -->
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <h2><?= $editingArticle ? 'Editar noticia' : 'Publicar nueva noticia' ?></h2>
                        <p class="panel-hint">La imagen se adapta y optimiza automáticamente a formato 4:3 (1200×900 px).</p>
                    </div>
                    <?php if ($editingArticle): ?>
                        <a href="index.php" class="btn btn-outline btn-sm">Cancelar edición</a>
                    <?php endif; ?>
                </div>

                <form id="newsEditorForm" method="post" action="index.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="edit_folder" value="<?= $editingArticle ? h($editingArticle['folder']) : '' ?>">
                    <input type="hidden" name="focal_x" id="focalXInput" value="0.5">
                    <input type="hidden" name="focal_y" id="focalYInput" value="0.35">
                    <input type="hidden" name="fit_mode" id="fitModeInput" value="cover">

                    <div class="field-row">
                        <div class="field">
                            <label for="newsTitle">Título de la noticia</label>
                            <input
                                id="newsTitle"
                                name="title"
                                type="text"
                                required
                                maxlength="160"
                                placeholder="Ej: Barcino Meats participa en la feria alimentaria de Londres"
                                value="<?= $editingArticle ? h($editingArticle['title']) : '' ?>"
                            >
                        </div>

                        <div class="field">
                            <label for="newsDate">Fecha</label>
                            <input
                                id="newsDate"
                                name="date"
                                type="date"
                                required
                                value="<?= $editingArticle ? h($editingArticle['isoDate']) : date('Y-m-d') ?>"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="newsContent">Texto de la noticia</label>
                        <textarea
                            id="newsContent"
                            name="content"
                            required
                            placeholder="Escribe aquí el contenido de la noticia. Usa una línea en blanco para separar párrafos."
                        ><?= $editingArticle ? h($editingArticle['content']) : '' ?></textarea>
                        <div class="field-meta">
                            <span>Separa párrafos con Enter doble.</span>
                            <span id="charCount">0 caracteres</span>
                        </div>
                    </div>

                    <div class="field">
                        <label>Imagen de portada <?= $editingArticle ? '(opcional si quieres conservar la actual)' : '' ?></label>
                        <div class="dropzone" id="imageDropzone">
                            <input type="file" id="imageFileInput" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                            <div class="dropzone-title">Haz clic o arrastra una imagen aquí</div>
                            <div class="dropzone-sub">JPG, PNG o WebP · Cualquier tamaño (el motor la adapta automáticamente a la web)</div>
                        </div>

                        <div class="image-engine-box" id="imageEngineBox">
                            <div class="engine-stats" id="engineStats">Optimizando imagen…</div>

                            <div class="mode-pills" role="group" aria-label="Modo de ajuste de imagen">
                                <button type="button" class="mode-pill active" data-fit="cover">Encuadre completo 4:3 (Recomendado)</button>
                                <button type="button" class="mode-pill" data-fit="contain">Mostrar entera sin recorte</button>
                            </div>

                            <div class="engine-controls" id="coverControls">
                                <div class="range-group">
                                    <label for="focalYRange">Encuadre vertical <span id="focalYVal">35%</span></label>
                                    <input type="range" id="focalYRange" min="0" max="100" value="35">
                                </div>
                                <div class="range-group">
                                    <label for="focalXRange">Encuadre horizontal <span id="focalXVal">50%</span></label>
                                    <input type="range" id="focalXRange" min="0" max="100" value="50">
                                </div>
                                <div class="range-group" style="grid-column: 1 / -1;">
                                    <label for="zoomRange">Zoom <span id="zoomVal">100%</span></label>
                                    <input type="range" id="zoomRange" min="100" max="160" value="100">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1.4rem;">
                        <button type="submit" class="btn btn-gold" id="publishBtn">
                            <?= $editingArticle ? 'Guardar cambios' : 'Publicar noticia' ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Columna derecha: Vista previa de cápsula en vivo -->
            <aside class="panel preview-sticky">
                <div class="panel-header">
                    <div>
                        <h2>Vista previa en la web</h2>
                        <p class="panel-hint">Así se verá la cápsula en Barcino Meats.</p>
                    </div>
                </div>

                <div class="preview-stage">
                    <article class="preview-capsule">
                        <div class="preview-thumb">
                            <img
                                id="livePreviewImg"
                                src="<?= $editingArticle ? '../' . h($editingArticle['image']) : '../assets/img/brand/banner-img10.png' ?>"
                                alt="Vista previa"
                            >
                        </div>
                        <div class="preview-body">
                            <span class="preview-date" id="livePreviewDate"></span>
                            <h3 class="preview-title" id="livePreviewTitle">Título de tu noticia</h3>
                            <p class="preview-excerpt" id="livePreviewExcerpt">El resumen del primer párrafo aparecerá aquí automáticamente…</p>
                            <span class="preview-more">Read More →</span>
                        </div>
                    </article>
                </div>
            </aside>
        </section>

        <!-- Listado de noticias publicadas -->
        <section class="panel">
            <div class="panel-header">
                <div>
                    <h2>Noticias publicadas (<?= count($articles) ?>)</h2>
                    <p class="panel-hint">Se ordenan automáticamente de más reciente a más antigua y se estructuran en cápsulas dinámicas en la web.</p>
                </div>
            </div>

            <?php if (empty($articles)): ?>
                <p class="panel-hint">Todavía no hay noticias publicadas. Usa el editor de arriba para crear la primera.</p>
            <?php else: ?>
                <div class="articles-grid">
                    <?php foreach ($articles as $art): ?>
                        <article class="article-item">
                            <img
                                class="article-item-img"
                                src="../<?= h($art['image']) ?>"
                                alt="<?= h($art['title']) ?>"
                                loading="lazy"
                            >
                            <div class="article-item-body">
                                <span class="article-item-date"><?= h($art['date']) ?></span>
                                <h3 class="article-item-title"><?= h($art['title']) ?></h3>
                                <div class="article-item-actions">
                                    <?php if (!empty($art['isFolder'])): ?>
                                        <a href="index.php?edit=<?= urlencode($art['folder']) ?>" class="btn btn-outline btn-sm">Editar</a>
                                    <?php endif; ?>
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-sm js-delete-btn"
                                        data-folder="<?= h($art['folder']) ?>"
                                        data-title="<?= h($art['title']) ?>"
                                    >Eliminar</button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Diálogo nativo de confirmación de borrado -->
    <dialog id="deleteDialog">
        <h3>¿Eliminar esta noticia?</h3>
        <p id="deleteDialogText">Esta acción eliminará la noticia y su imagen de la web.</p>
        <form method="post" action="index.php" class="dialog-actions">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="folder" id="deleteFolderInput" value="">
            <button type="button" class="btn btn-outline btn-sm" id="cancelDeleteBtn">Cancelar</button>
            <button type="submit" class="btn btn-danger btn-sm">Sí, eliminar</button>
        </form>
    </dialog>

    <script>
    (() => {
        const TARGET_W = <?= (int)TARGET_IMAGE_WIDTH ?>;
        const TARGET_H = <?= (int)TARGET_IMAGE_HEIGHT ?>;
        const QUALITY = <?= (int)TARGET_IMAGE_QUALITY ?> / 100;

        const form = document.getElementById('newsEditorForm');
        const titleInput = document.getElementById('newsTitle');
        const dateInput = document.getElementById('newsDate');
        const contentInput = document.getElementById('newsContent');
        const charCount = document.getElementById('charCount');
        const publishBtn = document.getElementById('publishBtn');

        const liveTitle = document.getElementById('livePreviewTitle');
        const liveDate = document.getElementById('livePreviewDate');
        const liveExcerpt = document.getElementById('livePreviewExcerpt');
        const liveImg = document.getElementById('livePreviewImg');

        const dropzone = document.getElementById('imageDropzone');
        const fileInput = document.getElementById('imageFileInput');
        const engineBox = document.getElementById('imageEngineBox');
        const engineStats = document.getElementById('engineStats');
        const coverControls = document.getElementById('coverControls');
        const focalYRange = document.getElementById('focalYRange');
        const focalXRange = document.getElementById('focalXRange');
        const zoomRange = document.getElementById('zoomRange');
        const focalYVal = document.getElementById('focalYVal');
        const focalXVal = document.getElementById('focalXVal');
        const zoomVal = document.getElementById('zoomVal');
        const focalXInput = document.getElementById('focalXInput');
        const focalYInput = document.getElementById('focalYInput');
        const fitModeInput = document.getElementById('fitModeInput');
        const modePills = document.querySelectorAll('.mode-pill');

        let loadedImage = null;
        let originalFileSize = 0;
        let optimizedBlob = null;
        let optimizedExt = 'webp';
        let currentFit = 'cover';

        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function formatDisplayDate(iso) {
            if (!iso) return '';
            const parts = iso.split('-');
            if (parts.length !== 3) return iso;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const m = parseInt(parts[1], 10) - 1;
            return `${parts[2]} ${months[m] || parts[1]} ${parts[0]}`;
        }

        function updateTextPreview() {
            const t = titleInput.value.trim();
            const c = contentInput.value.trim();
            liveTitle.textContent = t || 'Título de tu noticia';
            liveDate.textContent = formatDisplayDate(dateInput.value);
            const firstPara = c.split(/\n+/).map(s => s.trim()).find(Boolean) || '';
            liveExcerpt.textContent = firstPara
                ? (firstPara.length > 150 ? firstPara.slice(0, 150) + '...' : firstPara)
                : 'El resumen del primer párrafo aparecerá aquí automáticamente…';
            charCount.textContent = `${c.length} caracteres`;
        }

        titleInput.addEventListener('input', updateTextPreview);
        dateInput.addEventListener('input', updateTextPreview);
        contentInput.addEventListener('input', updateTextPreview);
        updateTextPreview();

        // Motor de adaptación Canvas 1200x900 (4:3)
        function renderAdaptedImage() {
            if (!loadedImage) return;

            const canvas = document.createElement('canvas');
            canvas.width = TARGET_W;
            canvas.height = TARGET_H;
            const ctx = canvas.getContext('2d');

            const srcW = loadedImage.naturalWidth || loadedImage.width;
            const srcH = loadedImage.naturalHeight || loadedImage.height;
            const targetRatio = TARGET_W / TARGET_H;
            const srcRatio = srcW / srcH;

            ctx.fillStyle = '#20101a';
            ctx.fillRect(0, 0, TARGET_W, TARGET_H);

            if (currentFit === 'contain') {
                // Fondo difuminado elegante + imagen completa centrada sin recortar
                ctx.save();
                ctx.filter = 'blur(26px) brightness(0.55)';
                const bgScale = Math.max(TARGET_W / srcW, TARGET_H / srcH) * 1.12;
                const bgW = srcW * bgScale;
                const bgH = srcH * bgScale;
                ctx.drawImage(loadedImage, (TARGET_W - bgW) / 2, (TARGET_H - bgH) / 2, bgW, bgH);
                ctx.restore();

                const fgScale = Math.min(TARGET_W / srcW, TARGET_H / srcH);
                const fgW = srcW * fgScale;
                const fgH = srcH * fgScale;
                ctx.drawImage(loadedImage, (TARGET_W - fgW) / 2, (TARGET_H - fgH) / 2, fgW, fgH);
            } else {
                // Encuadre inteligente 4:3 con punto focal + zoom
                const fx = parseInt(focalXRange.value, 10) / 100;
                const fy = parseInt(focalYRange.value, 10) / 100;
                const zoom = parseInt(zoomRange.value, 10) / 100;

                focalXInput.value = fx.toFixed(2);
                focalYInput.value = fy.toFixed(2);

                let cropW, cropH;
                if (srcRatio > targetRatio) {
                    cropH = srcH / zoom;
                    cropW = cropH * targetRatio;
                } else {
                    cropW = srcW / zoom;
                    cropH = cropW / targetRatio;
                }
                const maxShiftX = Math.max(0, srcW - cropW);
                const maxShiftY = Math.max(0, srcH - cropH);
                const cropX = maxShiftX * fx;
                const cropY = maxShiftY * fy;

                ctx.drawImage(loadedImage, cropX, cropY, cropW, cropH, 0, 0, TARGET_W, TARGET_H);
            }

            // Intentar WebP primero; fallback a JPEG si el navegador no soporta WebP encode
            canvas.toBlob((blob) => {
                if (blob && blob.type === 'image/webp') {
                    applyOptimizedBlob(blob, 'webp', srcW, srcH);
                } else {
                    canvas.toBlob((jpgBlob) => {
                        if (jpgBlob) applyOptimizedBlob(jpgBlob, 'jpg', srcW, srcH);
                    }, 'image/jpeg', QUALITY);
                }
            }, 'image/webp', QUALITY);
        }

        function applyOptimizedBlob(blob, ext, srcW, srcH) {
            optimizedBlob = blob;
            optimizedExt = ext;
            const previewUrl = URL.createObjectURL(blob);
            liveImg.src = previewUrl;

            const savedPct = originalFileSize > 0
                ? Math.max(0, Math.round((1 - blob.size / originalFileSize) * 100))
                : 0;
            engineStats.textContent = `Original: ${formatBytes(originalFileSize)} (${srcW}×${srcH}) → Adaptada: ${formatBytes(blob.size)} (${TARGET_W}×${TARGET_H} ${ext.toUpperCase()}${savedPct > 0 ? ' · -' + savedPct + '%' : ''})`;
        }

        function handleFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            originalFileSize = file.size;
            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = new Image();
                img.onload = () => {
                    loadedImage = img;
                    engineBox.classList.add('active');
                    renderAdaptedImage();
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        }

        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                handleFile(e.dataTransfer.files[0]);
            }
        });
        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0]) {
                handleFile(fileInput.files[0]);
            }
        });

        modePills.forEach(pill => {
            pill.addEventListener('click', () => {
                modePills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                currentFit = pill.dataset.fit;
                fitModeInput.value = currentFit;
                coverControls.style.display = currentFit === 'cover' ? 'grid' : 'none';
                renderAdaptedImage();
            });
        });

        [focalYRange, focalXRange, zoomRange].forEach(el => {
            el.addEventListener('input', () => {
                focalYVal.textContent = focalYRange.value + '%';
                focalXVal.textContent = focalXRange.value + '%';
                zoomVal.textContent = zoomRange.value + '%';
                renderAdaptedImage();
            });
        });

        // Al enviar el formulario, sustituir el archivo original gigante por el Blob ya adaptado 1200x900
        form.addEventListener('submit', (e) => {
            if (optimizedBlob && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                const optimizedFile = new File([optimizedBlob], `cabecera.${optimizedExt}`, {
                    type: optimizedBlob.type || 'image/jpeg',
                    lastModified: Date.now()
                });
                dt.items.add(optimizedFile);
                fileInput.files = dt.files;
            }
            publishBtn.disabled = true;
            publishBtn.textContent = 'Guardando…';
        });

        // Confirmación de borrado con <dialog> nativo
        const deleteDialog = document.getElementById('deleteDialog');
        const deleteDialogText = document.getElementById('deleteDialogText');
        const deleteFolderInput = document.getElementById('deleteFolderInput');
        const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');

        document.querySelectorAll('.js-delete-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                deleteFolderInput.value = btn.dataset.folder;
                deleteDialogText.textContent = `Se eliminará "${btn.dataset.title}" de la web pública.`;
                if (typeof deleteDialog.showModal === 'function') {
                    deleteDialog.showModal();
                } else if (confirm(deleteDialogText.textContent)) {
                    deleteDialog.querySelector('form').submit();
                }
            });
        });
        cancelDeleteBtn.addEventListener('click', () => deleteDialog.close());
    })();
    </script>
<?php endif; ?>

</body>
</html>
