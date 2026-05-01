<?php
// projects/add_member.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

$pid   = (int)($_POST['project_id'] ?? 0);
$email = trim($_POST['email'] ?? '');

if (!$pid || !is_project_admin($pid)) {
    flash('error', 'Not authorised.');
    header("Location: /project_details.php?id=$pid");
    exit;
}

$db   = get_db();
$stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    flash('error', "No user found with email: $email");
} else {
    $ins = $db->prepare(
        'INSERT IGNORE INTO project_members (project_id, user_id) VALUES (?, ?)'
    );
    $ins->bind_param('ii', $pid, $user['id']);
    $ins->execute();
    $ins->close();
    flash('success', 'Member added.');
}

header("Location: /project_details.php?id=$pid#members");
exit;
