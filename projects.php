<?php
// projects.php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

$page_title = 'Projects';
$db  = get_db();
$uid = current_user()['id'];

// ── Create project ───────────────────────────────────────────
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $name = trim($_POST['pname'] ?? '');
    $desc = trim($_POST['pdesc'] ?? '');
    if ($name === '') {
        $error = 'Project name is required.';
    } else {
        $stmt = $db->prepare(
            'INSERT INTO projects (name, description, created_by) VALUES (?, ?, ?)'
        );
        $stmt->bind_param('ssi', $name, $desc, $uid);
        $stmt->execute();
        $pid = $stmt->insert_id;
        $stmt->close();
        // creator auto-joins as member
        $m = $db->prepare('INSERT IGNORE INTO project_members (project_id, user_id) VALUES (?, ?)');
        $m->bind_param('ii', $pid, $uid);
        $m->execute();
        $m->close();
        flash('success', "Project \"$name\" created!");
        header('Location: /projects.php');
        exit;
    }
}

// ── List projects for this user ──────────────────────────────
$projects_res = $db->query("
    SELECT p.*, u.name creator,
           (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) task_count,
           (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) member_count
    FROM projects p
    JOIN users u ON u.id = p.created_by
    LEFT JOIN project_members pm2 ON pm2.project_id = p.id AND pm2.user_id = $uid
    WHERE p.created_by = $uid OR pm2.user_id = $uid
    GROUP BY p.id
    ORDER BY p.created_at DESC
");

require_once __DIR__ . '/partials/header.php';
?>
<div class="page-header">
    <div>
        <h1>Projects</h1>
        <p class="page-sub">Manage your team projects</p>
    </div>
    <button class="btn btn-primary" onclick="toggleModal('createModal')">+ New Project</button>
</div>

<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Projects Grid -->
<?php if ($projects_res->num_rows === 0): ?>
<div class="empty-state">
    <div class="empty-icon">📁</div>
    <h2>No projects yet</h2>
    <p>Create your first project to get started.</p>
    <button class="btn btn-primary" onclick="toggleModal('createModal')">+ New Project</button>
</div>
<?php else: ?>
<div class="project-grid">
<?php while ($p = $projects_res->fetch_assoc()):
    $is_admin = (int)$p['created_by'] === $uid;
?>
    <div class="project-card">
        <div class="project-card-header">
            <h3 class="project-name"><?= htmlspecialchars($p['name']) ?></h3>
            <?php if ($is_admin): ?>
                <span class="role-badge role-admin">Admin</span>
            <?php else: ?>
                <span class="role-badge role-member">Member</span>
            <?php endif; ?>
        </div>
        <p class="project-desc"><?= htmlspecialchars($p['description'] ?: 'No description.') ?></p>
        <div class="project-meta">
            <span>👤 <?= $p['member_count'] ?> members</span>
            <span>📋 <?= $p['task_count'] ?> tasks</span>
        </div>
        <div class="project-footer">
            <a href="/project_details.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">Open →</a>
            <?php if ($is_admin): ?>
            <form method="POST" action="/projects/delete.php"
                  onsubmit="return confirm('Delete this project and all its tasks?')">
                <input type="hidden" name="project_id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
<?php endwhile; ?>
</div>
<?php endif; ?>

<!-- Create Project Modal -->
<div id="createModal" class="modal-overlay hidden">
    <div class="modal">
        <div class="modal-header">
            <h2>New Project</h2>
            <button class="modal-close" onclick="toggleModal('createModal')">✕</button>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="modal-form">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label for="pname">Project Name *</label>
                <input type="text" id="pname" name="pname" placeholder="My Awesome Project" required>
            </div>
            <div class="form-group">
                <label for="pdesc">Description</label>
                <textarea id="pdesc" name="pdesc" rows="3"
                          placeholder="What is this project about?"></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="toggleModal('createModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Project</button>
            </div>
        </form>
    </div>
</div>

<?php
// Auto-open modal if there was a validation error
if ($error): ?>
<script>document.addEventListener('DOMContentLoaded',()=>toggleModal('createModal'));</script>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
