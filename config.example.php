<?php
/**
 * KONFIGURASI DATABASE POSTGRESQL (TEMPLATE)
 * Salin file ini menjadi config.php untuk lokal, atau gunakan langsung di Render
 * dengan mengatur environment variables: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 * Jangan pernah mengisi password asli di file ini.
 */

// Muat file .env lokal jika tersedia (environment variables OS/Render tetap diprioritaskan)
$envFile = __DIR__ . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

$envOrDefault = static function (string $key, string $default = ''): string {
    $val = getenv($key);
    if ($val === false && isset($_ENV[$key])) {
        $val = $_ENV[$key];
    }
    return ($val !== false && $val !== '') ? (string) $val : $default;
};

$DB_HOST = $envOrDefault('DB_HOST', 'localhost');
$DB_PORT = $envOrDefault('DB_PORT', '5432');
$DB_NAME = $envOrDefault('DB_NAME', 'indosafe_qrcode');
$DB_USER = $envOrDefault('DB_USER', 'postgres');
$DB_PASS = $envOrDefault('DB_PASS', '');

// SSL otomatis untuk host remote (seperti Neon PostgreSQL) kecuali DB_SSLMODE diatur eksplisit
$DB_SSLMODE = $envOrDefault('DB_SSLMODE', '');
if ($DB_SSLMODE === '' && !in_array($DB_HOST, ['localhost', '127.0.0.1', '::1'], true)) {
    $DB_SSLMODE = 'require';
}

// Nama aplikasi (tampil di header)
if (!defined('APP_NAME')) {
    define('APP_NAME', $envOrDefault('APP_NAME', 'QR Inventory'));
}

// URL dasar aplikasi (dipakai untuk membuat link di dalam QR Code)
// Prioritas: BASE_URL env -> RENDER_EXTERNAL_URL (Render) -> http://localhost/qrcode
if (!defined('BASE_URL')) {
    $resolvedBaseUrl = $envOrDefault('BASE_URL', $envOrDefault('RENDER_EXTERNAL_URL', 'http://localhost/qrcode'));
    define('BASE_URL', rtrim($resolvedBaseUrl, '/'));
}

// Pastikan koneksi PDO hanya dibuat satu kali
if (!isset($conn) || !($conn instanceof PDO)) {
    try {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $DB_HOST, $DB_PORT, $DB_NAME);
        if ($DB_SSLMODE !== '') {
            $dsn .= ';sslmode=' . $DB_SSLMODE;
        }
        $conn = new PDO($dsn, $DB_USER, $DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('PostgreSQL connection error: ' . $e->getMessage());
        die('Koneksi database PostgreSQL gagal. Periksa konfigurasi atau environment variables database.');
    }
}
