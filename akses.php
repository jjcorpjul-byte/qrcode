<?php
session_start();
require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $usernameVal = $username;
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password, nama_lengkap, role FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk - <?= htmlspecialchars(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
<style>
  body.login-page {
    background-color: #0f172a;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
  }
  .login-box {
    width: 100%;
    max-width: 380px;
    background: #ffffff;
    border: 1px solid #1e293b;
    border-radius: 8px;
    padding: 1.75rem 1.5rem;
  }
  .login-brand {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin-bottom: 0.25rem;
  }
  .login-brand-mark {
    width: 34px;
    height: 34px;
    border-radius: 6px;
    background: #1d4ed8;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
  }
</style>
</head>
<body class="login-page">
<main class="login-box">
  <div class="login-brand">
    <span class="login-brand-mark" aria-hidden="true"><i class="bi bi-qr-code-scan"></i></span>
    <div>
      <h1 class="h5 fw-bold mb-0"><?= htmlspecialchars(APP_NAME) ?></h1>
      <div class="text-muted small">Sistem Inventory &amp; Scan Gudang</div>
    </div>
  </div>

  <hr class="my-3">

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">
      <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i><?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="post" novalidate>
    <div class="mb-3">
      <label for="username" class="form-label small fw-semibold">Username</label>
      <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($usernameVal) ?>" autocomplete="username" required autofocus>
    </div>
    <div class="mb-3">
      <label for="password" class="form-label small fw-semibold">Password</label>
      <div class="input-group">
        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
        <button type="button" class="btn btn-outline-secondary" id="togglePwdBtn" aria-label="Tampilkan password" aria-pressed="false">
          <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
      </div>
    </div>
    <button type="submit" class="btn btn-accent w-100 btn-touch py-2">Masuk</button>
  </form>
</main>
<script>
document.getElementById('togglePwdBtn').addEventListener('click', function() {
  const pwd = document.getElementById('password');
  const icon = this.querySelector('i');
  const show = pwd.type === 'password';
  pwd.type = show ? 'text' : 'password';
  this.setAttribute('aria-pressed', show ? 'true' : 'false');
  this.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
});
</script>
</body>
</html>
