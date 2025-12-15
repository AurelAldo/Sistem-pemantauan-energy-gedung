<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: auth/login.php');
        exit;
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_role(array $allowed_roles): void
{
    require_login();

    $user = current_user();
    $role = $user['role'] ?? '';
    if (!in_array($role, $allowed_roles, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}
