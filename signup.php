<?php
// signup.php — public entry point
require_once __DIR__ . '/config/session.php';
if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit;
}
header('Location: /auth/signup.php');
exit;
