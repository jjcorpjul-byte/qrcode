<?php
require_once __DIR__ . '/auth.php';

$pageTitle = 'Dashboard';

$totalBarang = $conn->query("SELECT COUNT(*) c FROM items")->fetch_assoc()['c'];
$totalStok = $conn->query("SELECT COALESCE(SUM(stok),0) c FROM items")->fetch_assoc()['c'];
$stokMenipis = $conn->query("SELECT COUNT(*) c FROM items WHERE stok <= stok_minimum")->fetch_assoc()['c'];
$transaksiHariIni = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['c'];

$riwayatTerbaru = $conn->query("
    SELECT t.*, i.nama AS nama_barang, i.kode, i.satuan, u.nama_lengkap
    FROM transaksi t
    JOIN items i ON i.id = t.item_id
    JOIN users u ON u.id = t.user_id
    ORDER BY t.created_at DESC
    LIMIT 10
");

$daftarMenipis = $conn->query("
    SELECT id, kode, nama, stok, stok_minimum, satuan
    FROM items
    WHERE stok <= stok_minimum
    ORDER BY (stok - stok_minimum) ASC, stok ASC
    LIMIT 8
");

include __DIR__ . '/includes/header.php';
?>

<div class="kpi-grid">
  <a href="items.php" class="kpi-card">
    <div class="kpi-label">
      <span>Total Jenis Barang</span>
      <i class="bi bi-box-seam text-muted" aria-hidden="true"></i>
    </div>
    <div class="kpi-value tabular-nums"><?= number_format((int)$totalBarang, 0, ',', '.') ?></div>
  </a>

  <a href="items.php" class="kpi-card">
    <div class="kpi-label">
      <span>Total Unit Stok</span>
      <i class="bi bi-layers text-muted" aria-hidden="true"></i>
    </div>
    <div class="kpi-value tabular-nums"><?= number_format((int)$totalStok, 0, ',', '.') ?></div>
  </a>

  <a href="items.php?filter=low" class="kpi-card">
    <div class="kpi-label">
      <span>Stok Menipis</span>
      <i class="bi bi-exclamation-triangle <?= (int)$stokMenipis > 0 ? 'text-danger' : 'text-muted' ?>" aria-hidden="true"></i>
    </div>
    <div class="kpi-value tabular-nums <?= (int)$stokMenipis > 0 ? 'is-danger' : '' ?>"><?= number_format((int)$stokMenipis, 0, ',', '.') ?></div>
  </a>

  <a href="riwayat.php" class="kpi-card">
    <div class="kpi-label">
      <span>Transaksi Hari Ini</span>
      <i class="bi bi-arrow-left-right text-muted" aria-hidden="true"></i>
    </div>
    <div class="kpi-value tabular-nums is-accent"><?= number_format((int)$transaksiHariIni, 0, ',', '.') ?></div>
  </a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <section class="panel" aria-labelledby="headingRecentTx">
      <div class="panel-header">
        <h2 class="panel-title" id="headingRecentTx">Transaksi Terbaru</h2>
        <a href="riwayat.php" class="btn btn-outline-secondary btn-sm py-1 px-2">Lihat Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-dense align-middle">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Kode</th>
              <th>Barang</th>
              <th>Tipe</th>
              <th class="text-end">Jumlah</th>
              <th>Petugas</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($riwayatTerbaru->num_rows === 0): ?>
              <tr>
                <td colspan="6">
                  <div class="empty-state">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <div class="fw-semibold text-dark">Belum ada transaksi</div>
                    <div class="small mb-2">Mulai catat barang masuk atau keluar lewat menu Scan QR.</div>
                    <a href="scan.php" class="btn btn-accent btn-sm">Scan QR Sekarang</a>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
            <?php while ($row = $riwayatTerbaru->fetch_assoc()): ?>
            <tr>
              <td class="tabular-nums text-muted text-nowrap"><?= e(date('d/m/y H:i', strtotime($row['created_at']))) ?></td>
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
              <td class="text-muted"><?= e($row['nama_lengkap']) ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="col-lg-4">
    <section class="panel" aria-labelledby="headingLowStock">
      <div class="panel-header">
        <h2 class="panel-title" id="headingLowStock">Perlu Restok</h2>
        <a href="items.php?filter=low" class="btn btn-outline-secondary btn-sm py-1 px-2">Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-dense align-middle">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-end">Stok</th>
              <th class="text-end">Min</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarMenipis->num_rows === 0): ?>
              <tr>
                <td colspan="3">
                  <div class="empty-state py-4">
                    <i class="bi bi-check2-circle text-success" aria-hidden="true"></i>
                    <div class="fw-semibold text-dark">Stok aman</div>
                    <div class="small">Tidak ada barang di bawah batas minimum.</div>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
            <?php while ($low = $daftarMenipis->fetch_assoc()): ?>
            <tr>
              <td>
                <div class="fw-medium"><?= e($low['nama']) ?></div>
                <code class="small"><?= e($low['kode']) ?></code>
              </td>
              <td class="text-end tabular-nums">
                <span class="status-badge status-low"><?= (int)$low['stok'] ?> <?= e($low['satuan']) ?></span>
              </td>
              <td class="text-end tabular-nums text-muted"><?= (int)$low['stok_minimum'] ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
