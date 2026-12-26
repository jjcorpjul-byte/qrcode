<?php
/**
 * Skrip Instalasi Skema Database PostgreSQL (Hanya CLI)
 * Jalankan dari terminal: php install_db.php
 *
 * Skrip ini langsung terhubung ke database tujuan (Neon / lokal)
 * dan menjalankan database.sql secara aman (idempoten, tanpa CREATE DATABASE
 * dan tanpa menghapus tabel atau data yang sudah ada).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Akses ditolak. Jalankan skrip ini hanya melalui terminal (CLI): php install_db.php');
}

$sqlFile = __DIR__ . '/database.sql';
if (!is_file($sqlFile) || !is_readable($sqlFile)) {
    fwrite(STDERR, "[GAGAL] File database.sql tidak ditemukan atau tidak dapat dibaca.\n");
    exit(1);
}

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
    return ($val !== false && $val !== '') ? (string)$val : $default;
};

$DB_HOST = $envOrDefault('DB_HOST', 'localhost');
$DB_PORT = $envOrDefault('DB_PORT', '5432');
$DB_NAME = $envOrDefault('DB_NAME', 'indosafe_qrcode');
$DB_USER = $envOrDefault('DB_USER', 'postgres');
$DB_PASS = $envOrDefault('DB_PASS', '');
$DB_SSLMODE = $envOrDefault('DB_SSLMODE', '');

if ($DB_SSLMODE === '' && !in_array($DB_HOST, ['localhost', '127.0.0.1', '::1'], true)) {
    $DB_SSLMODE = 'require';
}

try {
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $DB_HOST, $DB_PORT, $DB_NAME);
    if ($DB_SSLMODE !== '') {
        $dsn .= ';sslmode=' . $DB_SSLMODE;
    }

    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $sql = file_get_contents($sqlFile);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('Isi file database.sql kosong atau gagal dibaca.');
    }

    $pdo->exec($sql);
    echo "[OK] Skema tabel berhasil diterapkan dari database.sql.\n";

    // Buat akun admin awal hanya jika tabel users masih kosong
    $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        echo "[INFO] Tabel users sudah memiliki data ($userCount akun). Pembuatan akun admin awal dilewati.\n";
    } else {
        $adminUsername = $envOrDefault('ADMIN_USERNAME', '');
        $adminPassword = $envOrDefault('ADMIN_PASSWORD', '');
        $adminName = $envOrDefault('ADMIN_NAME', 'Administrator');

        if ($adminUsername === '' || $adminPassword === '') {
            echo "[INFO] Tabel users masih kosong, tetapi ADMIN_USERNAME atau ADMIN_PASSWORD belum diatur.\n";
            echo "[INFO] Set kedua environment variable tersebut lalu jalankan ulang skrip ini untuk membuat akun admin awal.\n";
        } else {
            $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$adminUsername, $hash, $adminName, 'admin']);
            echo "[OK] Akun admin awal berhasil dibuat.\n";
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, "[GAGAL] Proses instalasi skema database gagal: " . $e->getMessage() . "\n");
    exit(1);
}
