<?php
/**
 * KONFIGURASI DATABASE (TEMPLATE)
 * Salin file ini menjadi config.php lalu sesuaikan dengan database lokal / cPanel Anda.
 */
$DB_HOST = 'localhost';
$DB_NAME = 'indosafe_qrcode';
$DB_USER = 'root';
$DB_PASS = '';

// Nama aplikasi (tampil di header)
define('APP_NAME', 'QR Inventory');

// URL dasar aplikasi (dipakai untuk membuat link di dalam QR Code)
// Lokal Laragon: http://localhost/qrcode
// Hosting cPanel: https://domainanda.com/qrcode
define('BASE_URL', 'http://localhost/qrcode');

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die('Koneksi database gagal. Periksa kembali data di config.php. Detail: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');
