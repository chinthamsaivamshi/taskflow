<?php
// dashboard.php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

$page_title = 'Dashboard';
require_once __DIR__ . '/partials/header.php';

$db  = get_db();
$uid = current_user()['id'];

// ── Projects visible to this user ────────────────────────────
$proj_ids_res = $db->query("
    SELECT DISTINCT p.id FROM projects p
    LEFT JOIN project_members pm ON pm.project_id = p.id
    WHERE p.created_by = $uid OR pm.user_id = $uid
");
$proj_ids = array_column($proj_ids_res->fetch_all(MYSQLI_ASSOC), 'id');

$in_clause = $proj_ids ? implode(',', $proj_ids) : '0';

// ── Total tasks ───────────────────────────────────────────────
$total = $db->query("SELECT COUNT(*) c FROM tasks WHERE project_id IN ($in_clause)")
            ->fetch_assoc()['c'];

// ── Tasks by status ───────────────────────────────────────────
$by_status_res = $db->query("
    SELECT status, COUNT(*) c FROM tasks
    WHERE project_id IN ($in_clause)
    GROUP BY status
");
$by_status = ['To Do' => 0, 'In Progress' => 0, 'Done' => 0];
while ($r = $by_status_res->fetch_assoc()) {
    $by_status[$r['status']] = (int)$r['c'];
}

// ── Overdue tasks ─────────────────────────────────────────────
$overdue = $db->query("
    SELECT COUNT(*) c FROM tasks
    WHERE project_id IN ($in_clause)
      AND due_date < CURDATE()
      AND status != 'Done'
")->fetch_assoc()['c'];

// ── Tasks per user ────────────────────────────────────────────
$per_user_res = $db->query("
    SELECT u.name, COUNT(t.id) c FROM tasks t
    JOIN users u ON u.id = t.assigned_to
    WHERE t.project_id IN ($in_clause)
    GROUP BY t.assigned_to
    ORDER BY c DESC
    LIMIT 10
");

// ── Recent tasks ──────────────────────────────────────────────
$recent_res = $db->query("
    SELECT t.*, p.name project_name, u.name assignee
    FROM tasks t
    JOIN projects p ON p.id = t.project_id
    LEFT JOIN users u ON u.id = t.assigned_to
    WHERE t.project_id IN ($in_clause)
    ORDER BY t.created_at DESC
    LIMIT 8
");
?>
<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p class="page-sub">Welcome back, <?= htmlspecialchars(current_user()['name']) ?>!</p>
    </div>
    <a href="/projects.php" class="btn btn-primary">+ New Project</a>
</div>

<!-- Stat Cards -->
<div class="stat-grid">
    <div class="stat-card stat-total">
        <div class="stat-icon">📋</div>
        <div class="stat-info">
            <span class="stat-num"><?= $total ?></span>
            <span class="stat-label">Total Tasks</span>
        </div>
    </div>
    <div class="stat-card stat-todo">
        <div class="stat-icon">🔲</div>
        <div class="stat-info">
            <span class="stat-num"><?= $by_status['To Do'] ?></span>
            <span class="stat-label">To Do</span>
        </div>
    </div>
    <div class="stat-card stat-inprogress">
        <div class="stat-icon">⚡</div>
        <div class="stat-info">
            <span class="stat-num"><?= $by_status['In Progress'] ?></span>
            <span class="stat-label">In Progress</span>
        </div>
    </div>
    <div class="stat-card stat-done">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
            <span class="stat-num"><?= $by_status['Done'] ?></span>
            <span class="stat-label">Done</span>
        </div>
    </div>
    <div class="stat-card stat-overdue">
        <div class="stat-icon">⚠️</div>
        <div class="stat-info">
            <span class="stat-num"><?= $overdue ?></span>
            <span class="stat-label">Overdue</span>
        </div>
    </div>
</div>

<div class="dash-cols">
    <!-- Tasks per User -->
    <div class="dash-panel">
        <h2 class="panel-title">Tasks per Member</h2>
        <?php if ($per_user_res->num_rows === 0): ?>
            <p class="empty-msg">No assigned tasks yet.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>Member</th><th>Tasks</th></tr></thead>
            <tbody>
            <?php while ($r = $per_user_res->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><span class="badge badge-neutral"><?= $r['c'] ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Recent Tasks -->
    <div class="dash-panel">
        <h2 class="panel-title">Recent Tasks</h2>
        <?php if ($recent_res->num_rows === 0): ?>
            <p class="empty-msg">No tasks yet. <a href="/projects.php">Create a project</a> to get started.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>Task</th><th>Project</th><th>Status</th><th>Priority</th></tr></thead>
            <tbody>
            <?php while ($t = $recent_res->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($t['title']) ?></td>
                    <td><?= htmlspecialchars($t['project_name']) ?></td>
                    <td><span class="badge badge-status-<?= strtolower(str_replace(' ','-',$t['status'])) ?>"><?= $t['status'] ?></span></td>
                    <td><span class="badge badge-priority-<?= strtolower($t['priority']) ?>"><?= $t['priority'] ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
