<?php

function db()
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    $host = getenv('EMS_DB_HOST') ?: '127.0.0.1';
    $user = getenv('EMS_DB_USER') ?: 'root';
    $pass = getenv('EMS_DB_PASS') ?: '';
    $name = getenv('EMS_DB_NAME') ?: 'energy_monitoring';

    $conn = new mysqli($host, $user, $pass, $name);
    if ($conn->connect_error) {
        http_response_code(500);
        echo 'Database connection failed.';
        exit;
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

function db_prepare_execute(string $sql, string $types = '', array $params = [])
{
    $stmt = db()->prepare($sql);
    if (!$stmt) {
        return [false, null];
    }

    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $ok = $stmt->execute();
    return [$ok, $stmt];
}

function db_fetch_all_assoc(mysqli_stmt $stmt): array
{
    $res = $stmt->get_result();
    if (!$res) {
        return [];
    }
    return $res->fetch_all(MYSQLI_ASSOC);
}

function db_fetch_one_assoc(mysqli_stmt $stmt): ?array
{
    $res = $stmt->get_result();
    if (!$res) {
        return null;
    }
    $row = $res->fetch_assoc();
    return $row ?: null;
}
