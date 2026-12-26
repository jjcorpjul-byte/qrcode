<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json');
$code = trim($_GET['code'] ?? '');
if ($code === '') {
    echo json_encode(['success' => false, 'message' => 'Kode kosong.']);
    exit;
}
$stmt = $conn->prepare('SELECT id, kode, nama, kategori, ukuran, vendor, stok, satuan FROM items WHERE kode = ? LIMIT 1');
$stmt->execute([$code]);
$item = $stmt->fetch();
if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Barang dengan kode tersebut tidak ditemukan.']);
    exit;
}
echo json_encode(['success' => true, 'item' => $item]);