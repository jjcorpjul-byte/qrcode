<?php
$current = basename($_SERVER['PHP_SELF']);
$titles = [
    'index.php' => 'Dashboard',
    'items.php' => 'Data Barang',
    'scan.php' => 'Scan QR Barang',
    'riwayat.php' => 'Riwayat Transaksi',
    'users.php' => 'Kelola User',
];
$resolvedTitle = $pageTitle ?? ($titles[$current] ?? APP_NAME);
$userInitial = strtoupper(substr(trim($_SESSION['nama_lengkap'] ?? 'U'), 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($resolvedTitle) ?> - <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<script>
if (window.innerWidth >= 992 && localStorage.getItem('qr_sidebar_collapsed') === '1') {
  document.body.classList.add('sidebar-collapsed');
}
</script>

<div class="app-shell">
  <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

  <aside class="app-sidebar" id="appSidebar" aria-label="Navigasi utama">
    <div class="sidebar-header">
      <a class="sidebar-brand" href="index.php">
        <span class="sidebar-brand-icon" aria-hidden="true"><i class="bi bi-qr-code-scan"></i></span>
        <span class="sidebar-brand-text"><?= e(APP_NAME) ?></span>
      </a>
      <button type="button" class="sidebar-toggle-btn" id="sidebarCollapseBtn" aria-label="Ciutkan atau lebarkan sidebar" aria-expanded="true" title="Toggle sidebar">
        <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
      </button>
    </div>

    <nav class="sidebar-nav" aria-label="Menu aplikasi">
      <div class="sidebar-group-label">Operasional</div>
      <a class="sidebar-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php" <?= $current === 'index.php' ? 'aria-current="page"' : '' ?> title="Dashboard">
        <i class="bi bi-speedometer2" aria-hidden="true"></i>
        <span class="sidebar-link-text">Dashboard</span>
      </a>
      <a class="sidebar-link <?= $current === 'items.php' ? 'active' : '' ?>" href="items.php" <?= $current === 'items.php' ? 'aria-current="page"' : '' ?> title="Data Barang">
        <i class="bi bi-box-seam" aria-hidden="true"></i>
        <span class="sidebar-link-text">Data Barang</span>
      </a>
      <a class="sidebar-link <?= $current === 'scan.php' ? 'active' : '' ?>" href="scan.php" <?= $current === 'scan.php' ? 'aria-current="page"' : '' ?> title="Scan QR">
        <i class="bi bi-upc-scan" aria-hidden="true"></i>
        <span class="sidebar-link-text">Scan QR</span>
      </a>
      <a class="sidebar-link <?= $current === 'riwayat.php' ? 'active' : '' ?>" href="riwayat.php" <?= $current === 'riwayat.php' ? 'aria-current="page"' : '' ?> title="Riwayat">
        <i class="bi bi-clock-history" aria-hidden="true"></i>
        <span class="sidebar-link-text">Riwayat</span>
      </a>

      <?php if (is_admin()): ?>
      <div class="sidebar-group-label mt-3">Administrasi</div>
      <a class="sidebar-link <?= $current === 'users.php' ? 'active' : '' ?>" href="users.php" <?= $current === 'users.php' ? 'aria-current="page"' : '' ?> title="Kelola User">
        <i class="bi bi-people" aria-hidden="true"></i>
        <span class="sidebar-link-text">Kelola User</span>
      </a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
      <span class="user-avatar-initial" aria-hidden="true"><?= e($userInitial) ?></span>
      <div class="sidebar-user-meta">
        <div class="sidebar-user-name"><?= e($_SESSION['nama_lengkap']) ?></div>
        <div class="sidebar-user-role"><?= e($_SESSION['role']) ?></div>
      </div>
      <a href="logout.php" class="btn btn-sm btn-outline-light border-secondary px-2 py-1" title="Keluar" aria-label="Keluar dari aplikasi">
        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
      </a>
    </div>
  </aside>

  <div class="app-main">
    <header class="app-topbar no-print">
      <div class="topbar-left">
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka menu navigasi" aria-controls="appSidebar" aria-expanded="false">
          <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <h1 class="topbar-title"><?= e($resolvedTitle) ?></h1>
      </div>
      <div class="topbar-actions">
        <?php if ($current !== 'scan.php'): ?>
        <a href="scan.php" class="btn btn-accent btn-sm btn-touch">
          <i class="bi bi-upc-scan me-1" aria-hidden="true"></i>Scan QR
        </a>
        <?php endif; ?>
        <?php if (is_admin() && $current !== 'items.php'): ?>
        <a href="items.php?action=add" class="btn btn-outline-secondary btn-sm d-none d-sm-inline-flex align-items-center">
          <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Barang
        </a>
        <?php endif; ?>
      </div>
    </header>

    <main class="app-content">
      <?php if (!empty($_SESSION['flash'])): ?>
      <div class="alert alert-<?= e($_SESSION['flash']['type']) ?> alert-dismissible fade show py-2 px-3 mb-3 small" role="alert">
        <?= e($_SESSION['flash']['msg']) ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
      </div>
      <?php unset($_SESSION['flash']); ?>
      <?php endif; ?>
