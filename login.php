<?php
// login.php — public entry point (redirects to auth/login.php)
require_once __DIR__ . '/config/session.php';
if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit;
}
header('Location: /auth/login.php');
exit;
