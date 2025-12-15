USE energy_monitoring;

INSERT INTO buildings (name, address, latitude, longitude) VALUES
('Balai Kota Yogyakarta', 'Jl. Kenari No. 56, Muja Muju, Umbulharjo, Kota Yogyakarta', -7.8013890, 110.3811110),
('Dinas Pendidikan Kota Yogyakarta', 'Jl. Suroto No. 11, Kotabaru, Gondokusuman, Kota Yogyakarta', -7.7847220, 110.3741670),
('RSUD Kota Yogyakarta', 'Jl. Ki Ageng Pemanahan No. 56, Sorosutan, Umbulharjo, Kota Yogyakarta', -7.8163890, 110.3925000);

INSERT INTO sensors (building_id, name, room, sensor_code, status, threshold_kwh) VALUES
(1, 'Main Meter', 'Panel Utama', 'BK-PLN-001', 'active', 10.00),
(1, 'HVAC Meter', 'Lobi', 'BK-HVAC-001', 'active', 8.00),
(1, 'Lighting Meter', 'Lantai 1', 'BK-LIGHT-001', 'active', 6.50),
(2, 'Main Meter', 'Panel Utama', 'DP-PLN-001', 'active', 9.50),
(2, 'Server Room Meter', 'Ruang Server', 'DP-SRV-001', 'active', 7.50),
(3, 'Main Meter', 'Panel Utama', 'RS-PLN-001', 'active', 12.00),
(3, 'ICU Meter', 'ICU', 'RS-ICU-001', 'active', 11.00);

INSERT INTO users (username, password_hash, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@energymonitoring.local', 'admin'),
('operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Building Operator', 'operator@energymonitoring.local', 'operator'),
('viewer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Management Viewer', 'viewer@energymonitoring.local', 'viewer');

INSERT INTO energy_readings (sensor_id, reading_kwh, reading_at) VALUES
(1, 5.20, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 6.10, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 7.00, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 6.70, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 8.30, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 7.90, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 6.50, NOW()),
(4, 4.10, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 4.80, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 5.20, NOW()),
(6, 9.40, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 10.10, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, 9.80, NOW());

INSERT INTO alerts (building_id, sensor_id, alert_type, severity, message, status, created_at) VALUES
(1, 2, 'threshold', 'high', 'Pemakaian HVAC melebihi ambang batas pada jam operasional.', 'active', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(3, 7, 'anomaly', 'medium', 'Terjadi lonjakan konsumsi energi di ICU dibandingkan pola historis.', 'active', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO recommendations (building_id, title, message, priority, status) VALUES
(1, 'Optimalkan Jadwal AC', 'Kurangi penggunaan AC pada jam non-operasional dan pastikan suhu disetel 24-26°C.', 'high', 'pending'),
(2, 'Audit Beban Ruang Server', 'Periksa pendinginan dan konsolidasi perangkat untuk mengurangi konsumsi energi.', 'medium', 'pending'),
(3, 'Manajemen Pencahayaan', 'Terapkan jadwal lampu dan gunakan sensor gerak di area koridor.', 'low', 'pending');
