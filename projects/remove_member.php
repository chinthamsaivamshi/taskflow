<?php
// projects/remove_member.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

$pid = (int)($_POST['project_id'] ?? 0);
$mid = (int)($_POST['user_id']    ?? 0);

if (!$pid || !$mid || !is_project_admin($pid)) {
    flash('error', 'Not authorised.');
    header("Location: /project_details.php?id=$pid");
    exit;
}

// Prevent admin from removing themselves
$db   = get_db();
$proj = $db->query("SELECT created_by FROM projects WHERE id=$pid")->fetch_assoc();
if ((int)$proj['created_by'] === $mid) {
    flash('error', 'Cannot remove the project creator.');
    header("Location: /project_details.php?id=$pid#members");
    exit;
}

$stmt = $db->prepare(
    'DELETE FROM project_members WHERE project_id = ? AND user_id = ?'
);
$stmt->bind_param('ii', $pid, $mid);
$stmt->execute();
$stmt->close();

flash('success', 'Member removed.');
header("Location: /project_details.php?id=$pid#members");
exit;
