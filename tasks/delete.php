<?php
// tasks/delete.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

$task_id = (int)($_POST['task_id']    ?? 0);
$pid     = (int)($_POST['project_id'] ?? 0);

if (!$task_id || !$pid || !is_project_admin($pid)) {
    flash('error', 'Not authorised.');
    header("Location: /project_details.php?id=$pid");
    exit;
}

$db   = get_db();
$stmt = $db->prepare('DELETE FROM tasks WHERE id = ? AND project_id = ?');
$stmt->bind_param('ii', $task_id, $pid);
$stmt->execute();
$stmt->close();

flash('success', 'Task deleted.');
header("Location: /project_details.php?id=$pid");
exit;
