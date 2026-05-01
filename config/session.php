<?php
// config/session.php — Session bootstrap & auth helpers

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
}

function current_user(): array {
    return [
        'id'   => $_SESSION['user_id']   ?? 0,
        'name' => $_SESSION['user_name'] ?? '',
        'email'=> $_SESSION['user_email']?? '',
        'role' => $_SESSION['user_role'] ?? 'member',
    ];
}

function is_project_admin(int $project_id): bool {
    $db   = get_db();
    $uid  = current_user()['id'];
    $stmt = $db->prepare('SELECT created_by FROM projects WHERE id = ?');
    $stmt->bind_param('i', $project_id);
    $stmt->execute();
    $row  = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row && (int)$row['created_by'] === $uid;
}

function is_project_member(int $project_id): bool {
    if (is_project_admin($project_id)) return true;
    $db   = get_db();
    $uid  = current_user()['id'];
    $stmt = $db->prepare(
        'SELECT id FROM project_members WHERE project_id = ? AND user_id = ?'
    );
    $stmt->bind_param('ii', $project_id, $uid);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}

function flash(string $key, string $msg = ''): string {
    if ($msg !== '') {
        $_SESSION['flash'][$key] = $msg;
        return '';
    }
    $val = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $val;
}
