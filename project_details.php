<?php
// project_details.php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

$pid = (int)($_GET['id'] ?? 0);
if (!$pid) {
    header('Location: /projects.php');
    exit;
}

if (!is_project_member($pid)) {
    flash('error', 'Access denied.');
    header('Location: /projects.php');
    exit;
}

$db       = get_db();
$uid      = current_user()['id'];
$is_admin = is_project_admin($pid);

// Fetch project
$proj_stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
$proj_stmt->bind_param('i', $pid);
$proj_stmt->execute();
$project = $proj_stmt->get_result()->fetch_assoc();
$proj_stmt->close();

if (!$project) {
    header('Location: /projects.php');
    exit;
}

// Members list
$members_res = $db->query("
    SELECT u.id, u.name, u.email FROM users u
    JOIN project_members pm ON pm.user_id = u.id
    WHERE pm.project_id = $pid
    ORDER BY u.name
");

// Task filter
$status_filter   = $_GET['status']   ?? '';
$priority_filter = $_GET['priority'] ?? '';

$where = "WHERE t.project_id = $pid";
if (!$is_admin) {
    $where .= " AND (t.assigned_to = $uid OR t.assigned_to IS NULL)";
}
if (in_array($status_filter, ['To Do','In Progress','Done'])) {
    $sf     = $db->real_escape_string($status_filter);
    $where .= " AND t.status = '$sf'";
}
if (in_array($priority_filter, ['Low','Medium','High'])) {
    $pf     = $db->real_escape_string($priority_filter);
    $where .= " AND t.priority = '$pf'";
}

$tasks_res = $db->query("
    SELECT t.*, u.name assignee_name
    FROM tasks t
    LEFT JOIN users u ON u.id = t.assigned_to
    $where
    ORDER BY FIELD(t.priority,'High','Medium','Low'), t.due_date ASC
");

$page_title = htmlspecialchars($project['name']);
require_once __DIR__ . '/partials/header.php';
?>

<div class="page-header">
    <div>
        <a href="/projects.php" class="breadcrumb">← Projects</a>
        <h1><?= htmlspecialchars($project['name']) ?></h1>
        <p class="page-sub"><?= htmlspecialchars($project['description'] ?: '') ?></p>
    </div>
    <?php if ($is_admin): ?>
        <button class="btn btn-primary" onclick="toggleModal('taskModal')">+ New Task</button>
    <?php endif; ?>
</div>

<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
    <div class="alert alert-error"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="detail-cols">
<!-- ── Tasks Panel ──────────────────────────────────────── -->
<div class="tasks-panel">
    <div class="panel-toolbar">
        <h2 class="panel-title">Tasks</h2>
        <form method="GET" class="filter-bar">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <select name="status" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <?php foreach (['To Do','In Progress','Done'] as $s): ?>
                <option value="<?= $s ?>" <?= $status_filter===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <select name="priority" onchange="this.form.submit()">
                <option value="">All Priorities</option>
                <?php foreach (['Low','Medium','High'] as $p): ?>
                <option value="<?= $p ?>" <?= $priority_filter===$p?'selected':'' ?>><?= $p ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($tasks_res->num_rows === 0): ?>
        <p class="empty-msg">No tasks found. <?= $is_admin ? '<button class="btn btn-primary btn-sm" onclick="toggleModal(\'taskModal\')">Add First Task</button>' : '' ?></p>
    <?php else: ?>
    <div class="task-list">
    <?php while ($t = $tasks_res->fetch_assoc()):
        $overdue = ($t['due_date'] && $t['due_date'] < date('Y-m-d') && $t['status'] !== 'Done');
        $can_edit = $is_admin || ((int)$t['assigned_to'] === $uid);
    ?>
        <div class="task-card <?= $overdue ? 'task-overdue' : '' ?>">
            <div class="task-card-top">
                <h4 class="task-title"><?= htmlspecialchars($t['title']) ?></h4>
                <div class="task-badges">
                    <span class="badge badge-priority-<?= strtolower($t['priority']) ?>"><?= $t['priority'] ?></span>
                    <span class="badge badge-status-<?= strtolower(str_replace(' ','-',$t['status'])) ?>"><?= $t['status'] ?></span>
                    <?php if ($overdue): ?><span class="badge badge-overdue">Overdue</span><?php endif; ?>
                </div>
            </div>
            <?php if ($t['description']): ?>
                <p class="task-desc"><?= htmlspecialchars($t['description']) ?></p>
            <?php endif; ?>
            <div class="task-meta">
                <span>👤 <?= $t['assignee_name'] ? htmlspecialchars($t['assignee_name']) : 'Unassigned' ?></span>
                <?php if ($t['due_date']): ?>
                    <span>📅 <?= htmlspecialchars($t['due_date']) ?></span>
                <?php endif; ?>
            </div>
            <?php if ($can_edit): ?>
            <div class="task-actions">
                <?php if (!$is_admin): ?>
                <!-- Member: status update only -->
                <form method="POST" action="/tasks/update_status.php" class="inline-form">
                    <input type="hidden" name="task_id"    value="<?= $t['id'] ?>">
                    <input type="hidden" name="project_id" value="<?= $pid ?>">
                    <select name="status" onchange="this.form.submit()">
                        <?php foreach (['To Do','In Progress','Done'] as $s): ?>
                        <option value="<?= $s ?>" <?= $t['status']===$s?'selected':'' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php else: ?>
                <!-- Admin: full edit & delete -->
                <button class="btn btn-ghost btn-sm"
                    onclick="openEditModal(<?= htmlspecialchars(json_encode($t)) ?>)">Edit</button>
                <form method="POST" action="/tasks/delete.php"
                      onsubmit="return confirm('Delete this task?')" class="inline-form">
                    <input type="hidden" name="task_id"    value="<?= $t['id'] ?>">
                    <input type="hidden" name="project_id" value="<?= $pid ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

<!-- ── Members Panel ───────────────────────────────────── -->
<div class="members-panel" id="members">
    <h2 class="panel-title">Members</h2>
    <ul class="member-list">
    <?php
    $members_res->data_seek(0);
    while ($m = $members_res->fetch_assoc()):
        $is_creator = ((int)$project['created_by'] === (int)$m['id']);
    ?>
        <li class="member-item">
            <span class="user-badge"><?= strtoupper(substr($m['name'],0,1)) ?></span>
            <div class="member-info">
                <strong><?= htmlspecialchars($m['name']) ?></strong>
                <small><?= htmlspecialchars($m['email']) ?></small>
            </div>
            <?php if ($is_creator): ?>
                <span class="role-badge role-admin">Admin</span>
            <?php else: ?>
                <span class="role-badge role-member">Member</span>
                <?php if ($is_admin): ?>
                <form method="POST" action="/projects/remove_member.php"
                      onsubmit="return confirm('Remove this member?')" class="inline-form">
                    <input type="hidden" name="project_id" value="<?= $pid ?>">
                    <input type="hidden" name="user_id"    value="<?= $m['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs">✕</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </li>
    <?php endwhile; ?>
    </ul>

    <?php if ($is_admin): ?>
    <div class="add-member-form">
        <h3>Add Member by Email</h3>
        <form method="POST" action="/projects/add_member.php">
            <input type="hidden" name="project_id" value="<?= $pid ?>">
            <div class="input-row">
                <input type="email" name="email" placeholder="user@example.com" required>
                <button type="submit" class="btn btn-primary btn-sm">Add</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>
</div><!-- end detail-cols -->

<?php if ($is_admin): ?>
<!-- ── Create Task Modal ──────────────────────────────────── -->
<div id="taskModal" class="modal-overlay hidden">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h2>New Task</h2>
            <button class="modal-close" onclick="toggleModal('taskModal')">✕</button>
        </div>
        <form method="POST" action="/tasks/create.php" class="modal-form">
            <input type="hidden" name="project_id" value="<?= $pid ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" required placeholder="Task title">
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2" placeholder="Optional details"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority">
                        <option>Low</option>
                        <option selected>Medium</option>
                        <option>High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option>To Do</option>
                        <option>In Progress</option>
                        <option>Done</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign To</label>
                    <select name="assigned_to">
                        <option value="">Unassigned</option>
                        <?php
                        $members_res->data_seek(0);
                        while ($m = $members_res->fetch_assoc()): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="toggleModal('taskModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Task</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Edit Task Modal ──────────────────────────────────── -->
<div id="editModal" class="modal-overlay hidden">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h2>Edit Task</h2>
            <button class="modal-close" onclick="toggleModal('editModal')">✕</button>
        </div>
        <form method="POST" action="/tasks/edit.php" class="modal-form" id="editForm">
            <input type="hidden" name="task_id"    id="edit_task_id">
            <input type="hidden" name="project_id" value="<?= $pid ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" id="edit_title" required>
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date" id="edit_due_date">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_description" rows="2"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority" id="edit_priority">
                        <option>Low</option><option>Medium</option><option>High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status">
                        <option>To Do</option><option>In Progress</option><option>Done</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign To</label>
                    <select name="assigned_to" id="edit_assigned_to">
                        <option value="">Unassigned</option>
                        <?php
                        $members_res->data_seek(0);
                        while ($m = $members_res->fetch_assoc()): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="toggleModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>