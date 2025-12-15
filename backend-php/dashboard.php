<?php

require_once __DIR__ . '/auth/session.php';
require_login();
$user = current_user();

?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard - Energy Monitoring System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="../frontend/assets/css/app.css" rel="stylesheet" />
</head>
<body class="ems-bg">
  <nav class="navbar navbar-expand-lg navbar-dark ems-navbar">
    <div class="container-fluid">
      <a class="navbar-brand" href="#">Energy Monitoring</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link active" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="admin/buildings.php"><i class="bi bi-building me-1"></i>Buildings</a></li>
          <li class="nav-item"><a class="nav-link" href="admin/sensors.php"><i class="bi bi-cpu me-1"></i>Sensors</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <span class="text-white-50 small"><?php echo htmlspecialchars($user['full_name'] ?? ''); ?> (<?php echo htmlspecialchars($user['role'] ?? ''); ?>)</span>
          <a class="btn btn-outline-light btn-sm" href="auth/logout.php">Logout</a>
        </div>
      </div>
    </div>
  </nav>

  <main class="container-fluid py-4">
    <div class="row g-3 mb-3">
      <div class="col-12 col-lg-3">
        <div class="card ems-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="text-muted small">Total Pemakaian</div>
                <div class="h3 mb-0" id="statTotalKwh">-</div>
                <div class="text-muted small">kWh (range)</div>
              </div>
              <div class="ems-icon bg-primary-subtle text-primary"><i class="bi bi-lightning-charge"></i></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-3">
        <div class="card ems-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="text-muted small">Estimasi Biaya</div>
                <div class="h3 mb-0" id="statCost">-</div>
                <div class="text-muted small">IDR (tarif referensi)</div>
              </div>
              <div class="ems-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-3">
        <div class="card ems-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="text-muted small">Sensor Aktif</div>
                <div class="h3 mb-0"><span id="statSensorsActive">-</span>/<span id="statSensorsTotal">-</span></div>
                <div class="text-muted small">Status</div>
              </div>
              <div class="ems-icon bg-info-subtle text-info"><i class="bi bi-broadcast"></i></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-3">
        <div class="card ems-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="text-muted small">Alert Aktif</div>
                <div class="h3 mb-0" id="statAlerts">-</div>
                <div class="text-muted small">Perlu tindak lanjut</div>
              </div>
              <div class="ems-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle"></i></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-12 col-lg-8">
        <div class="card ems-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div class="fw-semibold">Tren Konsumsi Energi</div>
            <div class="d-flex gap-2">
              <select id="rangeSelect" class="form-select form-select-sm" style="width: 120px;">
                <option value="1d">1 Hari</option>
                <option value="7d" selected>7 Hari</option>
                <option value="30d">30 Hari</option>
              </select>
              <span class="badge text-bg-secondary" id="wsStatus">WS: disconnected</span>
            </div>
          </div>
          <div class="card-body">
            <canvas id="chartTrend" height="120"></canvas>
          </div>
        </div>
      </div>
      <div class="col-12 col-lg-4">
        <div class="card ems-card">
          <div class="card-header fw-semibold">Konsumsi per Gedung</div>
          <div class="card-body">
            <canvas id="chartBuilding" height="200"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-12 col-lg-6">
        <div class="card ems-card">
          <div class="card-header fw-semibold">Alert Terbaru</div>
          <div class="card-body">
            <div id="alertsList" class="vstack gap-2"></div>
          </div>
        </div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="card ems-card">
          <div class="card-header fw-semibold">Rekomendasi</div>
          <div class="card-body">
            <div id="recoList" class="vstack gap-2"></div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script>
    window.EMS_WS_URL = 'ws://localhost:3001';
  </script>
  <script src="../frontend/assets/js/dashboard.js"></script>
</body>
</html>
