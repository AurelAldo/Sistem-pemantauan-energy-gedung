<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/session.php';

if (is_logged_in()) {
    header('Location: ../dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        [$ok, $stmt] = db_prepare_execute('SELECT id, username, password_hash, full_name, email, role FROM users WHERE username = ? LIMIT 1', 's', [$username]);
        if ($ok && $stmt) {
            $user = db_fetch_one_assoc($stmt);
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                unset($user['password_hash']);
                $_SESSION['user'] = $user;
                header('Location: ../dashboard.php');
                exit;
            }
        }
        $error = 'Login gagal. Periksa kembali kredensial.';
    }
}

?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login - Energy Monitoring System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="../../frontend/assets/css/app.css" rel="stylesheet" />
</head>
<body class="bg-light">
  <div class="container">
    <div class="row justify-content-center align-items-center" style="min-height: 100vh;">
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <h1 class="h5 mb-1 text-center">Energy Monitoring System</h1>
            <p class="text-muted small mb-4 text-center">Pemerintah Kota Yogyakarta</p>

            <?php if ($error !== ''): ?>
              <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
              <div class="mb-3">
                <label class="form-label">Username</label>
                <input class="form-control" name="username" required />
              </div>
              <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" required />
              </div>
              <button class="btn btn-primary w-100" type="submit">Masuk</button>
            </form>

            <div class="mt-3 small text-muted">
              Akun demo:
              <div><strong>admin</strong> / password</div>
              <div><strong>operator</strong> / password</div>
              <div><strong>viewer</strong> / password</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
