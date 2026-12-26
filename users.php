<?php
require_once __DIR__ . '/auth.php';
require_admin();

$pageTitle = 'Kelola User';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $username = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $role = $_POST['role'] === 'admin' ? 'admin' : 'staff';
    $password = $_POST['password'] ?? '';
    $user_id = $_POST['user_id'] ?? null;

    if ($username === '' || $nama_lengkap === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Username dan nama lengkap wajib diisi.'];
        header('Location: users.php');
        exit;
    }

    if ($user_id) {
        try {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET username = ?, nama_lengkap = ?, role = ?, password = ? WHERE id = ?');
                $stmt->execute([$username, $nama_lengkap, $role, $hash, (int)$user_id]);
            } else {
                $stmt = $conn->prepare('UPDATE users SET username = ?, nama_lengkap = ?, role = ? WHERE id = ?');
                $stmt->execute([$username, $nama_lengkap, $role, (int)$user_id]);
            }
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'User berhasil diperbarui.'];
        } catch (PDOException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal update. Mungkin username sudah dipakai.'];
        }
    } else {
        if ($password === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Password wajib diisi untuk user baru.'];
            header('Location: users.php');
            exit;
        }
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $hash, $nama_lengkap, $role]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'User baru berhasil ditambahkan.'];
        } catch (PDOException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal menambah user. Mungkin username sudah dipakai.'];
        }
    }
    header('Location: users.php');
    exit;
}

if ($action === 'delete' && $id) {
    if ((int)$id === (int)$_SESSION['user_id']) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Tidak bisa menghapus akun sendiri.'];
    } else {
        try {
            $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([(int)$id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'User berhasil dihapus.'];
        } catch (PDOException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'User tidak dapat dihapus karena sudah memiliki riwayat transaksi.'];
        }
    }
    header('Location: users.php');
    exit;
}

$editUser = null;
if ($action === 'edit' && $id) {
    $stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int)$id]);
    $editUser = $stmt->fetch();
}

$users = $conn->query('SELECT * FROM users ORDER BY id ASC')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<section class="panel mb-3" aria-labelledby="headingUserForm">
  <div class="panel-header">
    <h2 class="panel-title" id="headingUserForm"><?= $editUser ? 'Edit User' : 'Tambah User Baru' ?></h2>
    <a href="users.php" class="btn btn-outline-secondary btn-sm py-1 px-2">Batal</a>
  </div>
  <div class="panel-body">
    <form method="post">
      <?php if ($editUser): ?><input type="hidden" name="user_id" value="<?= (int)$editUser['id'] ?>"><?php endif; ?>
      <div class="row g-2">
        <div class="col-md-3">
          <label for="userUsername" class="form-label small fw-semibold mb-1">Username</label>
          <input type="text" id="userUsername" name="username" class="form-control form-control-sm" required value="<?= e($editUser['username'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label for="userNama" class="form-label small fw-semibold mb-1">Nama Lengkap</label>
          <input type="text" id="userNama" name="nama_lengkap" class="form-control form-control-sm" required value="<?= e($editUser['nama_lengkap'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label for="userRole" class="form-label small fw-semibold mb-1">Role</label>
          <select id="userRole" name="role" class="form-select form-select-sm">
            <option value="staff" <?= (($editUser['role'] ?? '') === 'staff') ? 'selected' : '' ?>>Staff (scan &amp; lihat riwayat)</option>
            <option value="admin" <?= (($editUser['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin (akses penuh)</option>
          </select>
        </div>
        <div class="col-md-3">
          <label for="userPassword" class="form-label small fw-semibold mb-1">Password <?= $editUser ? '(opsional)' : '' ?></label>
          <input type="password" id="userPassword" name="password" class="form-control form-control-sm" <?= $editUser ? '' : 'required' ?> placeholder="<?= $editUser ? 'Kosongkan jika tetap' : '' ?>">
        </div>
      </div>
      <div class="mt-3 d-flex gap-2">
        <button type="submit" name="save_user" class="btn btn-accent btn-sm px-3">Simpan User</button>
        <a href="users.php" class="btn btn-outline-secondary btn-sm">Batal</a>
      </div>
    </form>
  </div>
</section>
<?php endif; ?>

<section class="panel" aria-labelledby="headingUsersTable">
  <div class="panel-header">
    <h2 class="panel-title" id="headingUsersTable">Daftar Pengguna</h2>
    <a href="users.php?action=add" class="btn btn-accent btn-sm">
      <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah User
    </a>
  </div>
  <div class="table-responsive">
    <table class="table table-dense align-middle">
      <thead>
        <tr>
          <th>Username</th>
          <th>Nama Lengkap</th>
          <th>Role</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr>
            <td colspan="4">
              <div class="empty-state">
                <i class="bi bi-people" aria-hidden="true"></i>
                <div class="fw-semibold text-dark">Belum ada pengguna</div>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($users as $row): ?>
        <tr>
          <td><code><?= e($row['username']) ?></code></td>
          <td class="fw-medium"><?= e($row['nama_lengkap']) ?></td>
          <td>
            <span class="status-badge <?= $row['role'] === 'admin' ? 'status-admin' : 'status-staff' ?>">
              <?= e($row['role']) ?>
            </span>
          </td>
          <td class="text-end text-nowrap">
            <a href="users.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-icon-sm" title="Edit" aria-label="Edit <?= e($row['nama_lengkap']) ?>">
              <i class="bi bi-pencil" aria-hidden="true"></i>
            </a>
            <?php if ((int)$row['id'] !== (int)$_SESSION['user_id']): ?>
            <a href="users.php?action=delete&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-danger btn-icon-sm" title="Hapus" aria-label="Hapus <?= e($row['nama_lengkap']) ?>"
               onclick="return confirm('Hapus user ini?');">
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
