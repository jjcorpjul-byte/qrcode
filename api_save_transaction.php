<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
    exit;
}

$item_id = (int)($_POST['item_id'] ?? 0);
$tipe = $_POST['tipe'] ?? '';
$jumlah = (int)($_POST['jumlah'] ?? 0);
$catatan = trim($_POST['catatan'] ?? '');
$user_id = (int)$_SESSION['user_id'];

if ($item_id <= 0 || !in_array($tipe, ['masuk', 'keluar'], true) || $jumlah <= 0) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap atau tidak valid.']);
    exit;
}

$conn->beginTransaction();
try {
    $stmt = $conn->prepare('SELECT stok, nama FROM items WHERE id = ? FOR UPDATE');
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();

    if (!$item) {
        throw new Exception('Barang tidak ditemukan.');
    }

    if ($tipe === 'keluar' && $jumlah > $item['stok']) {
        throw new Exception('Stok tidak mencukupi. Stok saat ini: ' . $item['stok']);
    }

    $stokBaru = $tipe === 'masuk' ? $item['stok'] + $jumlah : $item['stok'] - $jumlah;

    $stmt = $conn->prepare('UPDATE items SET stok = ? WHERE id = ?');
    $stmt->execute([$stokBaru, $item_id]);

    $stmt = $conn->prepare('INSERT INTO transaksi (item_id, tipe, jumlah, catatan, user_id) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$item_id, $tipe, $jumlah, $catatan, $user_id]);

    $conn->commit();
    $label = $tipe === 'masuk' ? 'masuk' : 'keluar';
    echo json_encode(['success' => true, 'message' => "Transaksi barang $label untuk \"{$item['nama']}\" berhasil disimpan. Stok baru: $stokBaru."]);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
