<?php
// tasks/create.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

$pid = (int)($_POST['project_id'] ?? 0);
if (!$pid || !is_project_admin($pid)) {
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

if (!in_array($priority, ['Low','Medium','High'])) $priority = 'Medium';
if (!in_array($status,   ['To Do','In Progress','Done'])) $status = 'To Do';
if ($due_date === '') $due_date = null;

$db   = get_db();
$stmt = $db->prepare(
    'INSERT INTO tasks (project_id,title,description,due_date,priority,status,assigned_to)
     VALUES (?,?,?,?,?,?,?)'
);
$stmt->bind_param('isssssi', $pid, $title, $description, $due_date, $priority, $status, $assigned_to);
$stmt->execute();
$stmt->close();

flash('success', "Task \"$title\" created.");
header("Location: /project_details.php?id=$pid");
exit;
