<?php

require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../config/db.php';

require_login();

$user = current_user();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin']);

    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $lat = trim($_POST['latitude'] ?? '');
    $lon = trim($_POST['longitude'] ?? '');

    if ($name === '') {
        $error = 'Nama gedung wajib diisi.';
    } else {
        $latVal = $lat === '' ? null : (float)$lat;
        $lonVal = $lon === '' ? null : (float)$lon;

        [$ok, $stmt] = db_prepare_execute(
            'INSERT INTO buildings (name, address, latitude, longitude) VALUES (?,?,?,?)',
            'ssdd',
            [$name, $address, $latVal ?? 0.0, $lonVal ?? 0.0]
        );

        if ($ok && $stmt) {
            $stmt->close();
            header('Location: buildings.php');
            exit;
        }

        $error = 'Gagal menyimpan data gedung.';
    }
}

[$okList, $stmtList] = db_prepare_execute('SELECT id, name, address, latitude, longitude, created_at FROM buildings ORDER BY id DESC');
$buildings = [];
if ($okList && $stmtList) {
    $buildings = db_fetch_all_assoc($stmtList);
    $stmtList->close();
}

?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Buildings - Energy Monitoring</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="../../frontend/assets/css/app.css" rel="stylesheet" />
</head>
<body class="ems-bg">
  <nav class="navbar navbar-expand-lg navbar-dark ems-navbar">
    <div class="container-fluid">
      <a class="navbar-brand" href="../dashboard.php">Energy Monitoring</a>
      <div class="d-flex align-items-center gap-2">
        <span class="text-white-50 small"><?php echo htmlspecialchars($user['full_name'] ?? ''); ?> (<?php echo htmlspecialchars($user['role'] ?? ''); ?>)</span>
        <a class="btn btn-outline-light btn-sm" href="../auth/logout.php">Logout</a>
      </div>
    </div>
  </nav>

  <main class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 mb-0">Buildings</h1>
      <a class="btn btn-outline-secondary btn-sm" href="../dashboard.php"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (($user['role'] ?? '') === 'admin'): ?>
      <div class="card ems-card mb-3">
        <div class="card-header fw-semibold">Tambah Gedung</div>
        <div class="card-body">
          <form method="post" class="row g-2">
            <div class="col-12 col-lg-4">
              <label class="form-label">Nama</label>
              <input class="form-control" name="name" required />
            </div>
            <div class="col-12 col-lg-4">
              <label class="form-label">Alamat</label>
              <input class="form-control" name="address" />
            </div>
            <div class="col-6 col-lg-2">
              <label class="form-label">Latitude</label>
              <input class="form-control" name="latitude" />
            </div>
            <div class="col-6 col-lg-2">
              <label class="form-label">Longitude</label>
              <input class="form-control" name="longitude" />
            </div>
            <div class="col-12">
              <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card ems-card">
      <div class="card-header fw-semibold">Daftar Gedung</div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Alamat</th>
                <th>Koordinat</th>
                <th>Dibuat</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($buildings as $b): ?>
                <tr>
                  <td><?php echo (int)$b['id']; ?></td>
                  <td><?php echo htmlspecialchars($b['name']); ?></td>
                  <td><?php echo htmlspecialchars($b['address'] ?? ''); ?></td>
                  <td class="text-muted small"><?php echo htmlspecialchars(($b['latitude'] ?? '') . ', ' . ($b['longitude'] ?? '')); ?></td>
                  <td class="text-muted small"><?php echo htmlspecialchars($b['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
