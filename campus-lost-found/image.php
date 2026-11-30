<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$filename = (string) ($_GET['name'] ?? '');
if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $filename) !== 1) {
    http_response_code(404);
    exit;
}

$path = APP_UPLOADS_DIR . DIRECTORY_SEPARATOR . $filename;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $allowedTypes, true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: public, max-age=86400, immutable');
readfile($path);
