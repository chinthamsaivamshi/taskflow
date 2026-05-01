<?php
// partials/header.php — shared top nav

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();
$u = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title ?? 'TaskFlow') ?> &mdash; TaskFlow</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">
        <a href="/dashboard.php">
            <span class="logo-icon">&#x2B21;</span>
            <span class="logo-text">TaskFlow</span>
        </a>
    </div>
    <ul class="nav-links">
        <li><a href="/dashboard.php" class="nav-link <?= ($page_title??'')==='Dashboard'    ?'active':'' ?>">Dashboard</a></li>
        <li><a href="/projects.php"  class="nav-link <?= ($page_title??'')==='Projects'     ?'active':'' ?>">Projects</a></li>
        <?php if ($u['role'] === 'admin'): ?>
        <li><a href="/admin/users.php" class="nav-link <?= ($page_title??'')==='Manage Users'?'active':'' ?>">Users</a></li>
        <?php endif; ?>
    </ul>
    <div class="nav-user">
        <span class="user-badge"><?= htmlspecialchars(strtoupper(substr($u['name'],0,1))) ?></span>
        <span class="user-name"><?= htmlspecialchars($u['name']) ?></span>
        <span class="role-badge role-<?= $u['role'] ?>" style="font-size:.7rem"><?= ucfirst($u['role']) ?></span>
        <a href="/auth/logout.php" class="btn btn-ghost btn-sm">Logout</a>
    </div>
</nav>
<main class="main-content">
