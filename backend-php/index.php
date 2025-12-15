<?php

require_once __DIR__ . '/auth/session.php';

if (!is_logged_in()) {
    header('Location: auth/login.php');
    exit;
}

header('Location: dashboard.php');
exit;
