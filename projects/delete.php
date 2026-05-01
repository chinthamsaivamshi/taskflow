<?php
// projects/delete.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /projects.php');
    exit;
}

$pid = (int)($_POST['project_id'] ?? 0);
if (!$pid || !is_project_admin($pid)) {
    flash('error', 'Not authorised.');
    header('Location: /projects.php');
    exit;
}

$db   = get_db();
$stmt = $db->prepare('DELETE FROM projects WHERE id = ?');
$stmt->bind_param('i', $pid);
$stmt->execute();
$stmt->close();

flash('success', 'Project deleted.');
header('Location: /projects.php');
exit;
