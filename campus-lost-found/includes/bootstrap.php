<?php
declare(strict_types=1);

const APP_NAME = 'Found at RBU';
const MAX_UPLOAD_BYTES = 5242880;

$configuredStorage = getenv('APP_STORAGE');
$storageDirectory = $configuredStorage !== false && trim($configuredStorage) !== ''
    ? $configuredStorage
    : dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'campus-lost-found-data';
if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0750, true) && !is_dir($storageDirectory)) {
    throw new RuntimeException('The private data directory could not be created.');
}

define('APP_STORAGE', $storageDirectory);
define('ADMIN_FILE', APP_STORAGE . DIRECTORY_SEPARATOR . 'admin.json');
define('ITEMS_FILE', APP_STORAGE . DIRECTORY_SEPARATOR . 'items.json');
define('APP_UPLOADS_DIR', APP_STORAGE . DIRECTORY_SEPARATOR . 'uploads');
if (!is_dir(APP_UPLOADS_DIR) && !mkdir(APP_UPLOADS_DIR, 0750, true) && !is_dir(APP_UPLOADS_DIR)) {
    throw new RuntimeException('The private photo directory could not be created.');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function load_json_file(string $path, array $fallback): array
{
    if (!is_file($path)) {
        return $fallback;
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException('The site data could not be opened.');
    }

    try {
        if (!flock($handle, LOCK_SH)) {
            throw new RuntimeException('The site data could not be read.');
        }
        $contents = stream_get_contents($handle);
        flock($handle, LOCK_UN);
    } finally {
        fclose($handle);
    }

    $decoded = json_decode($contents === false ? '' : $contents, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('The site data is invalid. Restore it from a backup before continuing.');
    }
    return $decoded;
}

function save_json_file(string $path, array $data): void
{
    $handle = fopen($path, 'c+b');
    if ($handle === false) {
        throw new RuntimeException('The site data could not be saved.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('The site data could not be locked for saving.');
        }
        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (!ftruncate($handle, 0) || !rewind($handle) || fwrite($handle, $encoded) === false) {
            throw new RuntimeException('The site data could not be saved.');
        }
        fflush($handle);
        flock($handle, LOCK_UN);
    } finally {
        fclose($handle);
    }
}

function admin_exists(): bool
{
    return is_file(ADMIN_FILE);
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Your session expired. Refresh the page and try again.');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin'])) {
        header('Location: admin.php');
        exit;
    }
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function public_items(): array
{
    $items = load_json_file(ITEMS_FILE, []);
    return array_values(array_filter($items, static function (array $item): bool {
        return ($item['status'] ?? '') === 'open';
    }));
}

function upload_item_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Choose an item photo that is no larger than 5 MB.');
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > MAX_UPLOAD_BYTES || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('The photo must be smaller than 5 MB and uploaded from your device.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP image.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = APP_UPLOADS_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('The photo could not be saved. Check that the uploads folder is writable.');
    }
    return 'uploads/' . $filename;
}

function remove_item_image(string $path): void
{
    if (preg_match('/\Auploads\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $path) !== 1) {
        return;
    }
    $fullPath = APP_UPLOADS_DIR . DIRECTORY_SEPARATOR . basename($path);
    if (is_file($fullPath) && !unlink($fullPath)) {
        throw new RuntimeException('The item was removed, but its photo could not be deleted.');
    }
}

function image_url(string $path): string
{
    $filename = basename(str_replace('\\', '/', $path));
    if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $filename) !== 1) {
        return '';
    }
    return 'image.php?name=' . rawurlencode($filename);
}
