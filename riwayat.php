<?php
require_once __DIR__ . '/auth.php';

$pageTitle = 'Riwayat Transaksi';

$filterTipe = $_GET['tipe'] ?? '';
$filterDari = $_GET['dari'] ?? '';
$filterSampai = $_GET['sampai'] ?? '';
$filterQ = trim($_GET['q'] ?? '');
$hasFilter = ($filterTipe !== '' || $filterDari !== '' || $filterSampai !== '' || $filterQ !== '');

$where = [];
$params = [];
$types = '';

if (in_array($filterTipe, ['masuk', 'keluar'], true)) {
    $where[] = 't.tipe = ?';
    $params[] = $filterTipe;
    $types .= 's';
}
if ($filterDari !== '') {
    $where[] = 'DATE(t.created_at) >= ?';
    $params[] = $filterDari;
    $types .= 's';
}
if ($filterSampai !== '') {
    $where[] = 'DATE(t.created_at) <= ?';
    $params[] = $filterSampai;
    $types .= 's';
}
if ($filterQ !== '') {
    $where[] = '(i.nama LIKE ? OR i.kode LIKE ?)';
    $like = '%' . $filterQ . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$sql = "SELECT t.*, i.nama AS nama_barang, i.kode, i.satuan, u.nama_lengkap
        FROM transaksi t
        JOIN items i ON i.id = t.item_id
        JOIN users u ON u.id = t.user_id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY t.created_at DESC LIMIT 300';

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$riwayat = $stmt->get_result();

include __DIR__ . '/includes/header.php';
?>

<section class="panel mb-3" aria-labelledby="headingFilterTx">
  <div class="panel-header">
    <h2 class="panel-title" id="headingFilterTx">Filter Riwayat</h2>
    <div class="d-flex gap-2">
      <?php if ($hasFilter): ?>
        <a href="riwayat.php" class="btn btn-outline-secondary btn-sm py-1 px-2">Reset</a>
      <?php endif; ?>
      <button type="button" class="btn btn-outline-dark btn-sm py-1 px-2" id="exportCsvBtn">
        <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>Export CSV
      </button>
    </div>
  </div>
  <div class="panel-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-6 col-md-2">
        <label for="filterTipe" class="form-label small fw-semibold mb-1">Tipe</label>
        <select id="filterTipe" name="tipe" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="masuk" <?= $filterTipe === 'masuk' ? 'selected' : '' ?>>Masuk</option>
          <option value="keluar" <?= $filterTipe === 'keluar' ? 'selected' : '' ?>>Keluar</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label for="filterDari" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
        <input type="date" id="filterDari" name="dari" class="form-control form-control-sm" value="<?= e($filterDari) ?>">
      </div>
      <div class="col-6 col-md-2">
        <label for="filterSampai" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
        <input type="date" id="filterSampai" name="sampai" class="form-control form-control-sm" value="<?= e($filterSampai) ?>">
      </div>
      <div class="col-6 col-md-4">
        <label for="filterQ" class="form-label small fw-semibold mb-1">Cari Barang</label>
        <input type="text" id="filterQ" name="q" class="form-control form-control-sm" placeholder="Nama atau kode barang..." value="<?= e($filterQ) ?>">
      </div>
      <div class="col-12 col-md-2">
        <button class="btn btn-accent btn-sm w-100" type="submit">Terapkan Filter</button>
      </div>
    </form>
  </div>
</section>

<section class="panel" aria-labelledby="headingTxTable">
  <div class="panel-header">
    <h2 class="panel-title" id="headingTxTable">Log Keluar Masuk Barang</h2>
    <span class="text-muted small tabular-nums">Menampilkan <?= (int)$riwayat->num_rows ?> data (maks. 300)</span>
  </div>
  <div class="table-responsive">
    <table class="table table-dense align-middle" id="riwayatTable">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Kode</th>
          <th>Barang</th>
          <th>Tipe</th>
          <th class="text-end">Jumlah</th>
          <th>Catatan</th>
          <th>Petugas</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($riwayat->num_rows === 0): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <div class="fw-semibold text-dark">Tidak ada data transaksi</div>
                <div class="small mb-2"><?= $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Belum ada transaksi tercatat.' ?></div>
                <?php if ($hasFilter): ?>
                  <a href="riwayat.php" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php while ($row = $riwayat->fetch_assoc()): ?>
        <tr>
          <td class="tabular-nums text-muted text-nowrap"><?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?></td>
          <td><code><?= e($row['kode']) ?></code></td>
          <td class="fw-medium"><?= e($row['nama_barang']) ?></td>
          <td>
            <?php if ($row['tipe'] === 'masuk'): ?>
              <span class="status-badge status-masuk"><i class="bi bi-arrow-down-short" aria-hidden="true"></i>Masuk</span>
            <?php else: ?>
              <span class="status-badge status-keluar"><i class="bi bi-arrow-up-short" aria-hidden="true"></i>Keluar</span>
            <?php endif; ?>
          </td>
          <td class="text-end tabular-nums fw-semibold"><?= (int)$row['jumlah'] ?> <span class="text-muted fw-normal"><?= e($row['satuan']) ?></span></td>
          <td class="text-muted"><?= e($row['catatan'] ?: '-') ?></td>
          <td><?= e($row['nama_lengkap']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
document.getElementById('exportCsvBtn').addEventListener('click', function() {
  const table = document.getElementById('riwayatTable');
  const rows = Array.from(table.querySelectorAll('tr'));
  if (rows.length <= 1) return;
  const csv = rows.map(row => {
    const cols = Array.from(row.querySelectorAll('th, td'));
    return cols.map(c => '"' + c.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"').join(',');
  }).join('\n');
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'riwayat-inventory.csv';
  link.click();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
