<?php

require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../config/db.php';

require_login();

$user = current_user();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin']);

    $building_id = (int)($_POST['building_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $sensor_code = trim($_POST['sensor_code'] ?? '');
    $threshold_kwh = (float)($_POST['threshold_kwh'] ?? 8.0);

    if ($building_id <= 0 || $name === '' || $sensor_code === '') {
        $error = 'Building, nama sensor, dan kode sensor wajib diisi.';
    } else {
        [$ok, $stmt] = db_prepare_execute(
            'INSERT INTO sensors (building_id, name, room, sensor_code, status, threshold_kwh) VALUES (?,?,?,?,\'active\',?)',
            'isssd',
            [$building_id, $name, $room, $sensor_code, $threshold_kwh]
        );

        if ($ok && $stmt) {
            $stmt->close();
            header('Location: sensors.php');
            exit;
        }

        $error = 'Gagal menyimpan data sensor (cek apakah kode sensor sudah ada).';
    }
}

[$okB, $stmtB] = db_prepare_execute('SELECT id, name FROM buildings ORDER BY name ASC');
$buildings = [];
if ($okB && $stmtB) {
    $buildings = db_fetch_all_assoc($stmtB);
    $stmtB->close();
}

[$okS, $stmtS] = db_prepare_execute(
    'SELECT s.id, s.sensor_code, s.name, s.room, s.status, s.threshold_kwh, b.name AS building\n     FROM sensors s\n     JOIN buildings b ON b.id = s.building_id\n     ORDER BY s.id DESC'
);
$sensors = [];
if ($okS && $stmtS) {
    $sensors = db_fetch_all_assoc($stmtS);
    $stmtS->close();
}

?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sensors - Energy Monitoring</title>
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
      <h1 class="h4 mb-0">Sensors</h1>
      <a class="btn btn-outline-secondary btn-sm" href="../dashboard.php"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (($user['role'] ?? '') === 'admin'): ?>
      <div class="card ems-card mb-3">
        <div class="card-header fw-semibold">Tambah Sensor</div>
        <div class="card-body">
          <form method="post" class="row g-2">
            <div class="col-12 col-lg-3">
              <label class="form-label">Building</label>
              <select class="form-select" name="building_id" required>
                <option value="">Pilih</option>
                <?php foreach ($buildings as $b): ?>
                  <option value="<?php echo (int)$b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-lg-3">
              <label class="form-label">Nama Sensor</label>
              <input class="form-control" name="name" required />
            </div>
            <div class="col-12 col-lg-2">
              <label class="form-label">Ruangan</label>
              <input class="form-control" name="room" />
            </div>
            <div class="col-12 col-lg-2">
              <label class="form-label">Kode Sensor</label>
              <input class="form-control" name="sensor_code" required />
            </div>
            <div class="col-12 col-lg-2">
              <label class="form-label">Threshold (kWh)</label>
              <input class="form-control" name="threshold_kwh" value="8.00" />
            </div>
            <div class="col-12">
              <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card ems-card">
      <div class="card-header fw-semibold">Daftar Sensor</div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>ID</th>
                <th>Kode</th>
                <th>Nama</th>
                <th>Ruangan</th>
                <th>Gedung</th>
                <th>Status</th>
                <th>Threshold</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sensors as $s): ?>
                <tr>
                  <td><?php echo (int)$s['id']; ?></td>
                  <td class="text-muted small"><?php echo htmlspecialchars($s['sensor_code']); ?></td>
                  <td><?php echo htmlspecialchars($s['name']); ?></td>
                  <td><?php echo htmlspecialchars($s['room'] ?? ''); ?></td>
                  <td><?php echo htmlspecialchars($s['building']); ?></td>
                  <td>
                    <?php if (($s['status'] ?? '') === 'active'): ?>
                      <span class="badge text-bg-success">Active</span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-muted small"><?php echo htmlspecialchars(number_format((float)$s['threshold_kwh'], 2)); ?> kWh</td>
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
