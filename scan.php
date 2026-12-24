<?php
require_once __DIR__ . '/auth.php';

$pageTitle = 'Scan QR Barang';
$prefillCode = trim($_GET['code'] ?? '');
include __DIR__ . '/includes/header.php';
?>

<div class="row g-3">
  <div class="col-lg-5">
    <section class="panel mb-3" aria-labelledby="headingScanner">
      <div class="panel-header">
        <h2 class="panel-title" id="headingScanner">Pemindai Kamera</h2>
        <span class="status-badge status-ok" id="cameraStatusBadge">Menyiapkan...</span>
      </div>
      <div class="panel-body">
        <div id="reader"></div>
        <div class="form-text small mt-2">Izinkan akses kamera pada browser. Arahkan ke QR Code label barang.</div>

        <hr class="my-3">

        <label for="manualCode" class="form-label small fw-semibold mb-1">Input Kode Manual</label>
        <div class="input-group input-group-sm">
          <input type="text" id="manualCode" class="form-control mono-code" placeholder="Contoh: ITM-000123-ab12" value="<?= e($prefillCode) ?>">
          <button type="button" class="btn btn-accent px-3" id="manualLookupBtn">Cari</button>
        </div>
      </div>
    </section>

    <section class="panel" aria-labelledby="headingSessionScans">
      <div class="panel-header">
        <h2 class="panel-title" id="headingSessionScans">Scan Sesi Ini</h2>
        <span class="text-muted small tabular-nums" id="sessionScanCount">0 transaksi</span>
      </div>
      <div id="sessionScanList" class="panel-body py-2 small text-muted">
        Belum ada transaksi pada sesi ini.
      </div>
    </section>
  </div>

  <div class="col-lg-7">
    <div id="scanIdleState" class="panel">
      <div class="empty-state py-5">
        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
        <div class="fw-semibold text-dark">Siap Memindai Barang</div>
        <div class="small">Arahkan kamera ke label QR atau masukkan kode barang di sebelah kiri untuk mencatat stok masuk/keluar.</div>
      </div>
    </div>

    <div id="scanLoadingState" class="panel d-none" aria-live="polite">
      <div class="empty-state py-5">
        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status" aria-hidden="true"></div>
        <div class="fw-semibold text-dark">Mencari data barang...</div>
      </div>
    </div>

    <section class="panel d-none" id="itemCard" aria-labelledby="headingItemDetail">
      <div class="panel-header">
        <h2 class="panel-title" id="headingItemDetail">Detail Barang &amp; Transaksi</h2>
        <span class="status-badge status-ok tabular-nums" id="itemStockBadge"></span>
      </div>
      <div class="panel-body">
        <div id="itemInfo" class="row g-2 mb-3 small"></div>
        <hr class="my-3">
        <form id="txForm">
          <input type="hidden" id="item_id" name="item_id">
          <div class="mb-3">
            <label class="form-label small fw-semibold d-block mb-1">Jenis Transaksi</label>
            <div class="btn-group w-100" role="group" aria-label="Pilih jenis transaksi">
              <input type="radio" class="btn-check" name="tipe" id="tipeMasuk" value="masuk" checked>
              <label class="btn btn-outline-success btn-touch" for="tipeMasuk">
                <i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i>Barang Masuk
              </label>
              <input type="radio" class="btn-check" name="tipe" id="tipeKeluar" value="keluar">
              <label class="btn btn-outline-danger btn-touch" for="tipeKeluar">
                <i class="bi bi-box-arrow-up me-1" aria-hidden="true"></i>Barang Keluar
              </label>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-sm-4">
              <label for="jumlah" class="form-label small fw-semibold mb-1">Jumlah</label>
              <input type="number" name="jumlah" id="jumlah" class="form-control tabular-nums" min="1" value="1" required>
            </div>
            <div class="col-sm-8">
              <label for="catatan" class="form-label small fw-semibold mb-1">Catatan (opsional)</label>
              <input type="text" name="catatan" id="catatan" class="form-control" placeholder="Contoh: proyek A, retur, koreksi">
            </div>
          </div>
          <button type="submit" id="txSubmitBtn" class="btn btn-accent w-100 btn-touch py-2">Simpan Transaksi</button>
        </form>
      </div>
    </section>

    <div id="resultMsg" class="mt-3" aria-live="polite"></div>
  </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const reader = new Html5Qrcode("reader");
const statusBadge = document.getElementById('cameraStatusBadge');
const manualInput = document.getElementById('manualCode');
const manualBtn = document.getElementById('manualLookupBtn');
const idleState = document.getElementById('scanIdleState');
const loadingState = document.getElementById('scanLoadingState');
const itemCard = document.getElementById('itemCard');
const resultMsg = document.getElementById('resultMsg');
const sessionScans = [];
let currentItemName = '';

function extractCode(text) {
  try {
    const url = new URL(text);
    const c = url.searchParams.get('code');
    if (c) return c;
  } catch (e) {}
  return text;
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function renderSessionScans() {
  const countEl = document.getElementById('sessionScanCount');
  const listEl = document.getElementById('sessionScanList');
  countEl.textContent = sessionScans.length + ' transaksi';
  if (sessionScans.length === 0) return;
  listEl.innerHTML = sessionScans.map(s => `
    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
      <div>
        <span class="fw-medium text-dark">${escapeHtml(s.nama)}</span>
        <span class="text-muted ms-1">${escapeHtml(s.waktu)}</span>
      </div>
      <span class="status-badge ${s.tipe === 'masuk' ? 'status-masuk' : 'status-keluar'} tabular-nums">
        ${s.tipe === 'masuk' ? '+' : '-'}${s.jumlah}
      </span>
    </div>
  `).join('');
}

function onScanSuccess(decodedText) {
  const code = extractCode(decodedText);
  manualInput.value = code;
  const readerEl = document.getElementById('reader');
  readerEl.classList.add('scan-flash');
  setTimeout(() => readerEl.classList.remove('scan-flash'), 600);
  lookupCode(code);
  try {
    reader.pause(true);
    setTimeout(() => { try { reader.resume(); } catch(e){} }, 2200);
  } catch (e) {}
}

Html5Qrcode.getCameras().then(cameras => {
  if (cameras && cameras.length) {
    const camId = cameras.find(c => /back|rear/i.test(c.label))?.id || cameras[cameras.length - 1].id;
    reader.start(camId, { fps: 10, qrbox: 220 }, onScanSuccess).then(() => {
      statusBadge.textContent = 'Kamera Aktif';
      statusBadge.className = 'status-badge status-masuk';
    }).catch(() => {
      statusBadge.textContent = 'Kamera Gagal';
      statusBadge.className = 'status-badge status-low';
    });
  } else {
    statusBadge.textContent = 'Tanpa Kamera';
    statusBadge.className = 'status-badge status-ok';
    document.getElementById('reader').innerHTML = '<div class="p-3 text-center text-light small">Kamera tidak terdeteksi. Gunakan input kode manual di bawah.</div>';
  }
}).catch(() => {
  statusBadge.textContent = 'Akses Ditolak';
  statusBadge.className = 'status-badge status-low';
  document.getElementById('reader').innerHTML = '<div class="p-3 text-center text-light small">Kamera tidak tersedia atau akses ditolak. Gunakan input kode manual.</div>';
});

manualBtn.addEventListener('click', () => lookupCode(manualInput.value));
manualInput.addEventListener('keydown', (e) => {
  if (e.key === 'Enter') {
    e.preventDefault();
    lookupCode(manualInput.value);
  }
});

<?php if ($prefillCode): ?>
window.addEventListener('DOMContentLoaded', () => lookupCode(<?= json_encode($prefillCode) ?>));
<?php endif; ?>

function lookupCode(code) {
  code = (code || '').trim();
  if (!code) return;
  resultMsg.innerHTML = '';
  idleState.classList.add('d-none');
  itemCard.classList.add('d-none');
  loadingState.classList.remove('d-none');

  fetch('api_lookup_item.php?code=' + encodeURIComponent(code))
    .then(r => r.json())
    .then(data => {
      loadingState.classList.add('d-none');
      if (!data.success) {
        idleState.classList.remove('d-none');
        resultMsg.innerHTML = '<div class="alert alert-danger py-2 px-3 small" role="alert">' + escapeHtml(data.message) + '</div>';
        return;
      }
      const item = data.item;
      currentItemName = item.nama;
      itemCard.classList.remove('d-none');
      document.getElementById('item_id').value = item.id;
      document.getElementById('itemStockBadge').textContent = 'Stok: ' + item.stok + ' ' + item.satuan;
      document.getElementById('itemInfo').innerHTML = `
        <div class="col-sm-6"><span class="text-muted d-block">Kode Barang</span><code>${escapeHtml(item.kode)}</code></div>
        <div class="col-sm-6"><span class="text-muted d-block">Nama Barang</span><strong>${escapeHtml(item.nama)}${item.ukuran ? ' - ' + escapeHtml(item.ukuran) : ''}</strong></div>
        <div class="col-sm-6"><span class="text-muted d-block">Kategori</span>${escapeHtml(item.kategori || '-')}</div>
        <div class="col-sm-6"><span class="text-muted d-block">Vendor</span>${escapeHtml(item.vendor || '-')}</div>
      `;
      document.getElementById('jumlah').focus();
    })
    .catch(() => {
      loadingState.classList.add('d-none');
      idleState.classList.remove('d-none');
      resultMsg.innerHTML = '<div class="alert alert-danger py-2 px-3 small" role="alert">Terjadi kesalahan jaringan saat mencari barang.</div>';
    });
}

document.getElementById('txForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const submitBtn = document.getElementById('txSubmitBtn');
  const formData = new FormData(this);
  const tipe = formData.get('tipe');
  const jumlah = formData.get('jumlah');

  submitBtn.disabled = true;
  submitBtn.textContent = 'Menyimpan...';

  fetch('api_save_transaction.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        resultMsg.innerHTML = '<div class="alert alert-success py-2 px-3 small" role="alert"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>' + escapeHtml(data.message) + '</div>';
        itemCard.classList.add('d-none');
        idleState.classList.remove('d-none');
        manualInput.value = '';
        document.getElementById('jumlah').value = 1;
        document.getElementById('catatan').value = '';
        const now = new Date();
        sessionScans.unshift({
          nama: currentItemName,
          tipe: tipe,
          jumlah: jumlah,
          waktu: now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        });
        renderSessionScans();
      } else {
        resultMsg.innerHTML = '<div class="alert alert-danger py-2 px-3 small" role="alert">' + escapeHtml(data.message) + '</div>';
      }
    })
    .catch(() => {
      resultMsg.innerHTML = '<div class="alert alert-danger py-2 px-3 small" role="alert">Gagal menyimpan transaksi. Periksa koneksi lalu coba lagi.</div>';
    })
    .finally(() => {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Simpan Transaksi';
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
