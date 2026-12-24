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
$user_id = $_SESSION['user_id'];

if ($item_id <= 0 || !in_array($tipe, ['masuk', 'keluar'], true) || $jumlah <= 0) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap atau tidak valid.']);
    exit;
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT stok, nama FROM items WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $item_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();

    if (!$item) {
        throw new Exception('Barang tidak ditemukan.');
    }

    if ($tipe === 'keluar' && $jumlah > $item['stok']) {
        throw new Exception('Stok tidak mencukupi. Stok saat ini: ' . $item['stok']);
    }

    $stokBaru = $tipe === 'masuk' ? $item['stok'] + $jumlah : $item['stok'] - $jumlah;

    $stmt = $conn->prepare('UPDATE items SET stok = ? WHERE id = ?');
    $stmt->bind_param('ii', $stokBaru, $item_id);
    $stmt->execute();

    $stmt = $conn->prepare('INSERT INTO transaksi (item_id, tipe, jumlah, catatan, user_id) VALUES (?,?,?,?,?)');
    $stmt->bind_param('isisi', $item_id, $tipe, $jumlah, $catatan, $user_id);
    $stmt->execute();

    $conn->commit();
    $label = $tipe === 'masuk' ? 'masuk' : 'keluar';
    echo json_encode(['success' => true, 'message' => "Transaksi barang $label untuk \"{$item['nama']}\" berhasil disimpan. Stok baru: $stokBaru."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
