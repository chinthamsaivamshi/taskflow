<?php
// index.php — root redirect
require_once __DIR__ . '/config/session.php';
if (is_logged_in()) {
    header('Location: /dashboard.php');
} else {
    header('Location: /auth/login.php');
}
exit;
