<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/session.php';

require_login();

header('Content-Type: application/json; charset=utf-8');

$range = $_GET['range'] ?? '7d';
$days = 7;
if ($range === '30d') {
    $days = 30;
} elseif ($range === '1d') {
    $days = 1;
}

[$ok1, $stmt1] = db_prepare_execute(
    'SELECT COALESCE(SUM(er.reading_kwh),0) AS total_kwh\n     FROM energy_readings er\n     WHERE er.reading_at >= DATE_SUB(NOW(), INTERVAL ? DAY)',
    'i',
    [$days]
);
$total_kwh = 0.0;
if ($ok1 && $stmt1) {
    $row = db_fetch_one_assoc($stmt1);
    $stmt1->close();
    $total_kwh = (float)($row['total_kwh'] ?? 0);
}

[$ok2, $stmt2] = db_prepare_execute('SELECT COUNT(*) AS total, SUM(status = \'active\') AS active FROM sensors');
$tot_sensors = 0;
$act_sensors = 0;
if ($ok2 && $stmt2) {
    $row = db_fetch_one_assoc($stmt2);
    $stmt2->close();
    $tot_sensors = (int)($row['total'] ?? 0);
    $act_sensors = (int)($row['active'] ?? 0);
}

[$ok3, $stmt3] = db_prepare_execute("SELECT COUNT(*) AS active_alerts FROM alerts WHERE status = 'active'");
$active_alerts = 0;
if ($ok3 && $stmt3) {
    $row = db_fetch_one_assoc($stmt3);
    $stmt3->close();
    $active_alerts = (int)($row['active_alerts'] ?? 0);
}

[$ok4, $stmt4] = db_prepare_execute(
    'SELECT DATE(er.reading_at) AS d, ROUND(SUM(er.reading_kwh),2) AS kwh\n     FROM energy_readings er\n     WHERE er.reading_at >= DATE_SUB(NOW(), INTERVAL ? DAY)\n     GROUP BY DATE(er.reading_at)\n     ORDER BY d ASC',
    'i',
    [$days]
);
$trend_labels = [];
$trend_values = [];
if ($ok4 && $stmt4) {
    $rows = db_fetch_all_assoc($stmt4);
    $stmt4->close();
    foreach ($rows as $r) {
        $trend_labels[] = $r['d'];
        $trend_values[] = (float)$r['kwh'];
    }
}

[$ok5, $stmt5] = db_prepare_execute(
    'SELECT b.name AS building, ROUND(COALESCE(SUM(er.reading_kwh),0),2) AS kwh\n     FROM buildings b\n     LEFT JOIN sensors s ON s.building_id = b.id\n     LEFT JOIN energy_readings er ON er.sensor_id = s.id AND er.reading_at >= DATE_SUB(NOW(), INTERVAL ? DAY)\n     GROUP BY b.id\n     ORDER BY kwh DESC',
    'i',
    [$days]
);
$by_building_labels = [];
$by_building_values = [];
if ($ok5 && $stmt5) {
    $rows = db_fetch_all_assoc($stmt5);
    $stmt5->close();
    foreach ($rows as $r) {
        $by_building_labels[] = $r['building'];
        $by_building_values[] = (float)$r['kwh'];
    }
}

[$ok6, $stmt6] = db_prepare_execute(
    "SELECT a.id, a.alert_type, a.severity, a.message, a.created_at, b.name AS building, s.name AS sensor\n     FROM alerts a\n     LEFT JOIN buildings b ON b.id = a.building_id\n     LEFT JOIN sensors s ON s.id = a.sensor_id\n     WHERE a.status = 'active'\n     ORDER BY a.created_at DESC\n     LIMIT 5"
);
$alerts = [];
if ($ok6 && $stmt6) {
    $alerts = db_fetch_all_assoc($stmt6);
    $stmt6->close();
}

[$ok7, $stmt7] = db_prepare_execute(
    "SELECT r.id, r.title, r.message, r.priority, r.status, b.name AS building\n     FROM recommendations r\n     LEFT JOIN buildings b ON b.id = r.building_id\n     WHERE r.status IN ('pending','in_progress')\n     ORDER BY FIELD(r.priority,'high','medium','low'), r.created_at DESC\n     LIMIT 5"
);
$recommendations = [];
if ($ok7 && $stmt7) {
    $recommendations = db_fetch_all_assoc($stmt7);
    $stmt7->close();
}

$tariff_per_kwh = 1444.70;
$estimated_cost = round($total_kwh * $tariff_per_kwh, 2);

echo json_encode([
    'meta' => [
        'range' => $range,
        'days' => $days
    ],
    'stats' => [
        'total_kwh' => round($total_kwh, 2),
        'estimated_cost_idr' => $estimated_cost,
        'sensors_active' => $act_sensors,
        'sensors_total' => $tot_sensors,
        'alerts_active' => $active_alerts
    ],
    'charts' => [
        'trend' => [
            'labels' => $trend_labels,
            'values' => $trend_values
        ],
        'by_building' => [
            'labels' => $by_building_labels,
            'values' => $by_building_values
        ]
    ],
    'alerts' => $alerts,
    'recommendations' => $recommendations
], JSON_UNESCAPED_UNICODE);
