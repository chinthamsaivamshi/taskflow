<?php
// tasks/update_status.php — members update their own task status

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

$task_id = (int)($_POST['task_id']    ?? 0);
$pid     = (int)($_POST['project_id'] ?? 0);
$status  = $_POST['status'] ?? '';
$uid     = current_user()['id'];

if (!$task_id || !$pid || !is_project_member($pid)) {
    flash('error', 'Not authorised.');
    header("Location: /project_details.php?id=$pid");
    exit;
}

if (!in_array($status, ['To Do','In Progress','Done'])) {
    flash('error', 'Invalid status.');
    header("Location: /project_details.php?id=$pid");
    exit;
}

$db = get_db();

// If admin, can update any; member can only update their assigned tasks
if (is_project_admin($pid)) {
    $stmt = $db->prepare('UPDATE tasks SET status=? WHERE id=? AND project_id=?');
    $stmt->bind_param('sii', $status, $task_id, $pid);
} else {
    $stmt = $db->prepare(
        'UPDATE tasks SET status=? WHERE id=? AND project_id=? AND assigned_to=?'
    );
    $stmt->bind_param('siii', $status, $task_id, $pid, $uid);
}

$stmt->execute();
$stmt->close();

flash('success', 'Status updated.');
header("Location: /project_details.php?id=$pid");
exit;
