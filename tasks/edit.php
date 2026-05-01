<?php
// tasks/edit.php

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

$title       = trim($_POST['title']       ?? '');
$description = trim($_POST['description'] ?? '');
$due_date    = $_POST['due_date']    ?? '';
$priority    = $_POST['priority']    ?? 'Medium';
$status      = $_POST['status']      ?? 'To Do';
$assigned_to = (int)($_POST['assigned_to'] ?? 0) ?: null;

if ($title === '') {
    flash('error', 'Task title is required.');
    header("Location: /project_details.php?id=$pid");
    exit;
}

if (!in_array($priority, ['Low','Medium','High'])) { $priority = 'Medium'; }
if (!in_array($status,   ['To Do','In Progress','Done'])) { $status = 'To Do'; }
if ($due_date === '') { $due_date = null; }

$db   = get_db();
$stmt = $db->prepare(
    'UPDATE tasks SET title=?,description=?,due_date=?,priority=?,status=?,assigned_to=?
     WHERE id=? AND project_id=?'
);
$stmt->bind_param('sssssiii',
    $title, $description, $due_date, $priority, $status,
    $assigned_to, $task_id, $pid
);
$stmt->execute();
$stmt->close();

flash('success', 'Task updated.');
header("Location: /project_details.php?id=$pid");
exit;
