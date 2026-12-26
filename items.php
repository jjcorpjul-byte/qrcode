<?php
require_once __DIR__ . '/auth.php';

$pageTitle = 'Data Barang';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// ==== SIMPAN DATA (tambah / edit) ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_item'])) {
    require_admin();

    $nama = trim($_POST['nama']);
    $kategori = trim($_POST['kategori']);
    $satuan = trim($_POST['satuan']) ?: 'pcs';
    $ukuran = trim($_POST['ukuran']);
    $vendor = trim($_POST['vendor']);
    $stok = max(0, (int)$_POST['stok']);
    $stok_minimum = max(0, (int)$_POST['stok_minimum']);
    $keterangan = trim($_POST['keterangan']);
    $item_id = !empty($_POST['item_id']) ? (int)$_POST['item_id'] : null;

    if ($nama === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Nama barang wajib diisi.'];
        header('Location: items.php');
        exit;
    }

    if ($item_id) {
        $stmt = $conn->prepare('UPDATE items SET nama = ?, kategori = ?, satuan = ?, ukuran = ?, vendor = ?, stok = ?, stok_minimum = ?, keterangan = ? WHERE id = ?');
        $stmt->execute([$nama, $kategori, $satuan, $ukuran, $vendor, $stok, $stok_minimum, $keterangan, $item_id]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Barang berhasil diperbarui.'];
    } else {
        $kodeBaru = 'ITM-' . str_pad((string)(mt_rand(1, 999999)), 6, '0', STR_PAD_LEFT) . '-' . substr(uniqid(), -4);
        $stmt = $conn->prepare('INSERT INTO items (kode, nama, kategori, satuan, ukuran, vendor, stok, stok_minimum, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$kodeBaru, $nama, $kategori, $satuan, $ukuran, $vendor, $stok, $stok_minimum, $keterangan]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => "Barang berhasil ditambahkan dengan kode $kodeBaru."];
    }
    header('Location: items.php');
    exit;
}

// ==== HAPUS ====
if ($action === 'delete' && $id) {
    require_admin();
    try {
        $stmt = $conn->prepare('DELETE FROM items WHERE id = ?');
        $stmt->execute([(int)$id]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Barang berhasil dihapus.'];
    } catch (PDOException $e) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi.'];
    }
    header('Location: items.php');
    exit;
}

// ==== AMBIL DATA UNTUK FORM EDIT ====
$editItem = null;
if ($action === 'edit' && $id) {
    require_admin();
    $stmt = $conn->prepare('SELECT * FROM items WHERE id = ?');
    $stmt->execute([(int)$id]);
    $editItem = $stmt->fetch();
}

// ==== DATA UNTUK QR LABEL ====
$qrItem = null;
if ($action === 'qr' && $id) {
    $stmt = $conn->prepare('SELECT * FROM items WHERE id = ?');
    $stmt->execute([(int)$id]);
    $qrItem = $stmt->fetch();
}

$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(nama ILIKE ? OR kode ILIKE ? OR vendor ILIKE ? OR kategori ILIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($filter === 'low') {
    $where[] = 'stok <= stok_minimum';
}

$sql = 'SELECT * FROM items';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id DESC';

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<?php if (is_admin() && ($action === 'add' || $action === 'edit')): ?>
<section class="panel mb-3" aria-labelledby="headingItemForm">
  <div class="panel-header">
    <h2 class="panel-title" id="headingItemForm"><?= $editItem ? 'Edit Barang' : 'Tambah Barang Baru' ?></h2>
    <a href="items.php" class="btn btn-outline-secondary btn-sm py-1 px-2">Batal</a>
  </div>
  <div class="panel-body">
    <form method="post">
      <?php if ($editItem): ?><input type="hidden" name="item_id" value="<?= (int)$editItem['id'] ?>"><?php endif; ?>
      <div class="row g-2">
        <div class="col-md-5">
          <label for="itemNama" class="form-label small fw-semibold mb-1">Nama Barang</label>
          <input type="text" id="itemNama" name="nama" class="form-control form-control-sm" required value="<?= e($editItem['nama'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label for="itemKategori" class="form-label small fw-semibold mb-1">Kategori</label>
          <input type="text" id="itemKategori" name="kategori" class="form-control form-control-sm" value="<?= e($editItem['kategori'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-2">
          <label for="itemSatuan" class="form-label small fw-semibold mb-1">Satuan</label>
          <input type="text" id="itemSatuan" name="satuan" class="form-control form-control-sm" value="<?= e($editItem['satuan'] ?? 'pcs') ?>">
        </div>
        <div class="col-6 col-md-2">
          <label for="itemUkuran" class="form-label small fw-semibold mb-1">Ukuran / Size</label>
          <input type="text" id="itemUkuran" name="ukuran" class="form-control form-control-sm" value="<?= e($editItem['ukuran'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label for="itemVendor" class="form-label small fw-semibold mb-1">Vendor</label>
          <input type="text" id="itemVendor" name="vendor" class="form-control form-control-sm" value="<?= e($editItem['vendor'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-2">
          <label for="itemStok" class="form-label small fw-semibold mb-1">Stok Awal</label>
          <input type="number" id="itemStok" name="stok" class="form-control form-control-sm tabular-nums" value="<?= e($editItem['stok'] ?? 0) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label for="itemStokMin" class="form-label small fw-semibold mb-1">Stok Minimum</label>
          <input type="number" id="itemStokMin" name="stok_minimum" class="form-control form-control-sm tabular-nums" value="<?= e($editItem['stok_minimum'] ?? 0) ?>">
        </div>
        <div class="col-md-4">
          <label for="itemKet" class="form-label small fw-semibold mb-1">Keterangan</label>
          <input type="text" id="itemKet" name="keterangan" class="form-control form-control-sm" value="<?= e($editItem['keterangan'] ?? '') ?>">
        </div>
      </div>
      <div class="mt-3 d-flex gap-2">
        <button type="submit" name="save_item" class="btn btn-accent btn-sm px-3">Simpan Barang</button>
        <a href="items.php" class="btn btn-outline-secondary btn-sm">Batal</a>
      </div>
    </form>
  </div>
</section>
<?php endif; ?>

<?php if ($action === 'qr' && $qrItem):
  $qrContent = urlencode(BASE_URL . '/scan.php?code=' . $qrItem['kode']);
  $qrImgUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=$qrContent";
?>
<section class="panel qr-print-card mb-3 text-center" style="max-width:380px;" aria-labelledby="headingQrLabel">
  <div class="panel-header no-print">
    <h2 class="panel-title" id="headingQrLabel">Label QR Barang</h2>
    <a href="items.php" class="btn btn-outline-secondary btn-sm py-1 px-2">Tutup</a>
  </div>
  <div class="panel-body">
    <img src="<?= $qrImgUrl ?>" alt="QR Code <?= e($qrItem['kode']) ?>" width="220" height="220" class="img-fluid mx-auto d-block mb-2 border rounded p-1 bg-white">
    <div class="fw-bold"><?= e($qrItem['nama']) ?><?= $qrItem['ukuran'] ? ' - ' . e($qrItem['ukuran']) : '' ?></div>
    <?php if ($qrItem['vendor']): ?>
      <div class="text-muted small"><?= e($qrItem['vendor']) ?></div>
    <?php endif; ?>
    <div class="mt-1 mb-3">
      <code id="qrCodeText"><?= e($qrItem['kode']) ?></code>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-center no-print">
      <button type="button" class="btn btn-sm btn-accent" onclick="window.print()">
        <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak Label
      </button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="copyQrCodeBtn" data-code="<?= e($qrItem['kode']) ?>">
        <i class="bi bi-clipboard me-1" aria-hidden="true"></i>Salin Kode
      </button>
      <a href="<?= $qrImgUrl ?>" download="qr-<?= e($qrItem['kode']) ?>.png" class="btn btn-sm btn-outline-dark">
        <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh
      </a>
    </div>
  </div>
</section>
<script>
document.getElementById('copyQrCodeBtn')?.addEventListener('click', function() {
  const code = this.getAttribute('data-code');
  if (navigator.clipboard) {
    navigator.clipboard.writeText(code).then(() => {
      this.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Tersalin';
      setTimeout(() => {
        this.innerHTML = '<i class="bi bi-clipboard me-1" aria-hidden="true"></i>Salin Kode';
      }, 1800);
    });
  }
});
</script>
<?php endif; ?>

<section class="panel no-print" aria-labelledby="headingItemsTable">
  <div class="panel-header flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <h2 class="panel-title me-2" id="headingItemsTable">Daftar Barang</h2>
      <div class="btn-group btn-group-sm" role="group" aria-label="Filter status stok">
        <a href="items.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" class="btn <?= $filter !== 'low' ? 'btn-dark' : 'btn-outline-secondary' ?>">Semua</a>
        <a href="items.php?filter=low<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'low' ? 'btn-danger' : 'btn-outline-secondary' ?>">Stok Menipis</a>
      </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
      <form method="get" class="d-flex gap-1">
        <?php if ($filter === 'low'): ?><input type="hidden" name="filter" value="low"><?php endif; ?>
        <label for="searchItems" class="visually-hidden">Cari barang</label>
        <input type="text" id="searchItems" name="q" class="form-control form-control-sm" style="width:210px;" placeholder="Cari nama, kode, vendor..." value="<?= e($search) ?>">
        <button class="btn btn-outline-secondary btn-sm" type="submit" aria-label="Cari"><i class="bi bi-search" aria-hidden="true"></i></button>
        <?php if ($search !== '' || $filter === 'low'): ?>
          <a href="items.php" class="btn btn-outline-secondary btn-sm" title="Reset filter">Reset</a>
        <?php endif; ?>
      </form>
      <?php if (is_admin()): ?>
      <a href="items.php?action=add" class="btn btn-accent btn-sm">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Barang
      </a>
      <?php endif; ?>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-dense align-middle">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Barang</th>
          <th>Kategori</th>
          <th>Ukuran</th>
          <th>Vendor</th>
          <th class="text-end">Stok</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="8">
              <div class="empty-state">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <div class="fw-semibold text-dark">Tidak ada barang ditemukan</div>
                <div class="small mb-2">
                  <?= ($search !== '' || $filter === 'low') ? 'Coba ubah kata kunci pencarian atau reset filter.' : 'Belum ada data barang di sistem.' ?>
                </div>
                <?php if ($search !== '' || $filter === 'low'): ?>
                  <a href="items.php" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
                <?php elseif (is_admin()): ?>
                  <a href="items.php?action=add" class="btn btn-accent btn-sm">Tambah Barang Pertama</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($items as $row):
          $isLow = (int)$row['stok'] <= (int)$row['stok_minimum'];
        ?>
        <tr>
          <td><code><?= e($row['kode']) ?></code></td>
          <td class="fw-medium"><?= e($row['nama']) ?></td>
          <td class="text-muted"><?= e($row['kategori'] ?: '-') ?></td>
          <td class="text-muted"><?= e($row['ukuran'] ?: '-') ?></td>
          <td class="text-muted"><?= e($row['vendor'] ?: '-') ?></td>
          <td class="text-end tabular-nums fw-semibold">
            <?= (int)$row['stok'] ?> <span class="text-muted fw-normal"><?= e($row['satuan']) ?></span>
          </td>
          <td>
            <?php if ($isLow): ?>
              <span class="status-badge status-low">Menipis (min <?= (int)$row['stok_minimum'] ?>)</span>
            <?php else: ?>
              <span class="status-badge status-ok">Aman</span>
            <?php endif; ?>
          </td>
          <td class="text-end text-nowrap">
            <a href="items.php?action=qr&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-primary btn-icon-sm" title="Lihat QR" aria-label="Lihat QR <?= e($row['nama']) ?>">
              <i class="bi bi-qr-code" aria-hidden="true"></i>
            </a>
            <?php if (is_admin()): ?>
            <a href="items.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-icon-sm" title="Edit" aria-label="Edit <?= e($row['nama']) ?>">
              <i class="bi bi-pencil" aria-hidden="true"></i>
            </a>
            <a href="items.php?action=delete&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-danger btn-icon-sm" title="Hapus" aria-label="Hapus <?= e($row['nama']) ?>"
               onclick="return confirm('Yakin hapus barang ini? Barang yang sudah memiliki riwayat transaksi tidak dapat dihapus.');">
              <i class="bi bi-trash" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
