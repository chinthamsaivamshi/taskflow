<?php
// admin/users.php — Admin-only: create & manage users

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_login();

// Only system admins (role = 'admin') can access this page
if (current_user()['role'] !== 'admin') {
    flash('error', 'Access denied. Admins only.');
    header('Location: /dashboard.php');
    exit;
}

$db    = get_db();
$error = '';

// ── Create User ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $name  = trim($_POST['name']     ?? '');
    $email = trim($_POST['email']    ?? '');
    $pass  = $_POST['password']      ?? '';
    $role  = $_POST['role']          ?? 'member';

    if ($name === '' || $email === '' || $pass === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!in_array($role, ['admin','member'])) {
        $error = 'Invalid role selected.';
    } else {
        $chk = $db->prepare('SELECT id FROM users WHERE email = ?');
        $chk->bind_param('s', $email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error = 'A user with that email already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $ins  = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            $ins->bind_param('ssss', $name, $email, $hash, $role);
            $ins->execute();
            $ins->close();
            flash('success', "User \"$name\" created successfully.");
            header('Location: /admin/users.php');
            exit;
        }
        $chk->close();
    }
}

// ── Delete User ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $del_id = (int)($_POST['user_id'] ?? 0);
    $me     = current_user()['id'];
    if ($del_id && $del_id !== (int)$me) {
        $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $del_id);
        $stmt->execute();
        $stmt->close();
        flash('success', 'User deleted.');
    } else {
        flash('error', 'Cannot delete your own account.');
    }
    header('Location: /admin/users.php');
    exit;
}

// ── Reset Password ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    $uid      = (int)($_POST['user_id']      ?? 0);
    $new_pass = $_POST['new_password'] ?? '';
    if (!$uid || strlen($new_pass) < 6) {
        flash('error', 'Password must be at least 6 characters.');
    } else {
        $hash = password_hash($new_pass, PASSWORD_BCRYPT);
        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $uid);
        $stmt->execute();
        $stmt->close();
        flash('success', 'Password reset successfully.');
    }
    header('Location: /admin/users.php');
    exit;
}

// ── Fetch all users ────────────────────────────────────────────
$users_res = $db->query("
    SELECT u.*,
        (SELECT COUNT(*) FROM project_members pm WHERE pm.user_id = u.id) as project_count,
        (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id) as task_count
    FROM users u
    ORDER BY u.role DESC, u.name ASC
");

$page_title = 'Manage Users';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Users</h1>
        <p class="page-sub">Create accounts and manage team members</p>
    </div>
    <button class="btn btn-primary" onclick="toggleModal('createUserModal')">+ New User</button>
</div>

<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
    <div class="alert alert-error"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Users Table -->
<div class="panel">
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Projects</th>
                <th>Tasks</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($u = $users_res->fetch_assoc()):
            $is_me = ((int)$u['id'] === (int)current_user()['id']);
        ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem">
                        <span class="user-badge"><?= strtoupper(substr($u['name'],0,1)) ?></span>
                        <strong><?= htmlspecialchars($u['name']) ?></strong>
                        <?php if ($is_me): ?><span class="badge badge-neutral" style="font-size:.7rem">You</span><?php endif; ?>
                    </div>
                </td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="role-badge role-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><?= $u['project_count'] ?></td>
                <td><?= $u['task_count'] ?></td>
                <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                        <button class="btn btn-ghost btn-sm"
                            onclick="openResetModal(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['name'])) ?>')">
                            Reset Password
                        </button>
                        <?php if (!$is_me): ?>
                        <form method="POST"
                              onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($u['name'])) ?>? This cannot be undone.')">
                            <input type="hidden" name="action"  value="delete">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- ── Create User Modal ──────────────────────────────────────── -->
<div id="createUserModal" class="modal-overlay hidden">
    <div class="modal">
        <div class="modal-header">
            <h2>Create New User</h2>
            <button class="modal-close" onclick="toggleModal('createUserModal')">&#x2715;</button>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-error" style="margin:1rem 1.5rem 0"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="modal-form">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" placeholder="Jane Smith"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" placeholder="jane@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Password * <small style="color:#9A968E;font-weight:400">(min 6 chars)</small></label>
                <input type="text" name="password" placeholder="Temporary password" required>
                <small style="color:#9A968E;font-size:.78rem">Share this with the user so they can log in.</small>
            </div>
            <div class="form-group">
                <label>Role *</label>
                <select name="role">
                    <option value="member" selected>Member</option>
                    <option value="admin">Admin</option>
                </select>
                <small style="color:#9A968E;font-size:.78rem">Admins can create projects and manage users.</small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="toggleModal('createUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Reset Password Modal ───────────────────────────────────── -->
<div id="resetModal" class="modal-overlay hidden">
    <div class="modal">
        <div class="modal-header">
            <h2>Reset Password</h2>
            <button class="modal-close" onclick="toggleModal('resetModal')">&#x2715;</button>
        </div>
        <form method="POST" class="modal-form">
            <input type="hidden" name="action"  value="reset_password">
            <input type="hidden" name="user_id" id="reset_user_id">
            <p style="color:#5A5752;font-size:.9rem">
                Set a new password for <strong id="reset_user_name"></strong>:
            </p>
            <div class="form-group">
                <label>New Password *</label>
                <input type="text" name="new_password" id="reset_password_input"
                       placeholder="Min. 6 characters" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="toggleModal('resetModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(userId, userName) {
    document.getElementById('reset_user_id').value   = userId;
    document.getElementById('reset_user_name').textContent = userName;
    document.getElementById('reset_password_input').value  = '';
    toggleModal('resetModal');
}
</script>

<?php
// Auto-open create modal if there was a validation error
if ($error): ?>
<script>document.addEventListener('DOMContentLoaded',()=>toggleModal('createUserModal'));</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
