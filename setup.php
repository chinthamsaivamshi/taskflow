<?php
// setup.php — Run once to insert sample users with correct bcrypt hashes.
// Visit: http://localhost/taskflow/setup.php
// DELETE this file after running it.

require_once __DIR__ . '/config/db.php';

$db = get_db();

// Check if already seeded
$count = $db->query('SELECT COUNT(*) c FROM users')->fetch_assoc()['c'];
if ($count > 0) {
    echo '<p style="font-family:sans-serif;color:orange">⚠️ Users table already has data. 
    Skipping seed. Delete existing users from phpMyAdmin first if you want to re-seed.</p>';
    echo '<p><a href="/login.php">→ Go to Login</a></p>';
    exit;
}

$users = [
    ['Admin User',    'admin@taskflow.com',  'admin123',  'admin'],
    ['Alice Johnson', 'alice@taskflow.com',  'member123', 'member'],
    ['Bob Martinez',  'bob@taskflow.com',    'member123', 'member'],
    ['Carol Smith',   'carol@taskflow.com',  'member123', 'member'],
];

$stmt = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
foreach ($users as $u) {
    $hash = password_hash($u[2], PASSWORD_BCRYPT);
    $stmt->bind_param('ssss', $u[0], $u[1], $hash, $u[3]);
    $stmt->execute();
}
$stmt->close();

// Projects
$db->query("INSERT INTO projects (id, name, description, created_by) VALUES
(1, 'Website Redesign',   'Redesign the company website with a modern look and improved UX.',     1),
(2, 'Mobile App v2',      'Build the second version of our mobile application for iOS & Android.',1),
(3, 'Marketing Campaign', 'Q3 digital marketing campaign across all social channels.',            1)");

// Members
$db->query("INSERT INTO project_members (project_id, user_id) VALUES
(1,1),(1,2),(1,3),
(2,1),(2,2),(2,4),
(3,1),(3,3),(3,4)");

// Tasks
$db->query("INSERT INTO tasks (project_id,title,description,due_date,priority,status,assigned_to) VALUES
(1,'Wireframe homepage',       'Create low-fi wireframes for the new homepage layout.',    DATE_ADD(CURDATE(),INTERVAL 5 DAY), 'High',  'In Progress',2),
(1,'Design colour system',     'Pick brand colours, typography and spacing tokens.',       DATE_ADD(CURDATE(),INTERVAL 8 DAY), 'Medium','To Do',      3),
(1,'Write copy for About page','Draft new About Us content with team bios.',               DATE_SUB(CURDATE(),INTERVAL 2 DAY), 'Low',   'To Do',      2),
(1,'Set up staging server',    'Configure NGINX + PHP 8.2 on staging VPS.',               DATE_ADD(CURDATE(),INTERVAL 3 DAY), 'High',  'Done',       1),
(1,'SEO audit',                'Run Screaming Frog and fix top 20 issues.',                DATE_SUB(CURDATE(),INTERVAL 5 DAY), 'Medium','To Do',      3),
(2,'Define API contracts',     'Document all REST endpoints needed by mobile clients.',    DATE_ADD(CURDATE(),INTERVAL 4 DAY), 'High',  'In Progress',1),
(2,'Design onboarding flow',   'Sketch screens for first-run user onboarding.',            DATE_ADD(CURDATE(),INTERVAL 10 DAY),'High',  'To Do',      2),
(2,'Push notifications',       'Set up Firebase Cloud Messaging for iOS & Android.',       DATE_SUB(CURDATE(),INTERVAL 1 DAY), 'Medium','To Do',      4),
(2,'Unit tests for auth',      'Cover login, signup, token refresh with Jest.',            DATE_ADD(CURDATE(),INTERVAL 7 DAY), 'Low',   'In Progress',2),
(2,'App store screenshots',    'Prepare 5 screenshots per platform for store listing.',    DATE_ADD(CURDATE(),INTERVAL 14 DAY),'Low',   'To Do',      4),
(3,'Social media calendar',    'Plan 30-day posting schedule across Instagram/LinkedIn.',  DATE_ADD(CURDATE(),INTERVAL 2 DAY), 'High',  'In Progress',3),
(3,'Design banner ads',        'Produce 5 banner sizes for Google Display Network.',       DATE_SUB(CURDATE(),INTERVAL 3 DAY), 'Medium','Done',       4),
(3,'Write email newsletter',   'Draft Q3 newsletter for 10k subscriber list.',             DATE_ADD(CURDATE(),INTERVAL 6 DAY), 'High',  'To Do',      3),
(3,'Set up UTM tracking',      'Add UTM parameters to all campaign URLs.',                 DATE_ADD(CURDATE(),INTERVAL 1 DAY), 'Medium','Done',       1),
(3,'Influencer outreach list', 'Identify 20 micro-influencers in our niche.',              DATE_SUB(CURDATE(),INTERVAL 7 DAY), 'Low',   'To Do',      4)");

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TaskFlow Setup</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-card">
    <div class="auth-logo">
        <span class="logo-icon">⬡</span>
        <span class="logo-text">TaskFlow Setup</span>
    </div>
    <div class="alert alert-success">✅ Database seeded successfully!</div>
    <h2 style="font-size:1rem;margin-bottom:1rem;font-weight:600">Sample Login Credentials</h2>
    <table style="width:100%;border-collapse:collapse;font-size:.88rem">
        <thead>
            <tr style="border-bottom:2px solid #E5E3DB">
                <th style="text-align:left;padding:.5rem .4rem;color:#5A5752">Role</th>
                <th style="text-align:left;padding:.5rem .4rem;color:#5A5752">Email</th>
                <th style="text-align:left;padding:.5rem .4rem;color:#5A5752">Password</th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom:1px solid #E5E3DB">
                <td style="padding:.5rem .4rem"><span class="role-badge role-admin">Admin</span></td>
                <td style="padding:.5rem .4rem">admin@taskflow.com</td>
                <td style="padding:.5rem .4rem;font-family:monospace">admin123</td>
            </tr>
            <tr style="border-bottom:1px solid #E5E3DB">
                <td style="padding:.5rem .4rem"><span class="role-badge role-member">Member</span></td>
                <td style="padding:.5rem .4rem">alice@taskflow.com</td>
                <td style="padding:.5rem .4rem;font-family:monospace">member123</td>
            </tr>
            <tr style="border-bottom:1px solid #E5E3DB">
                <td style="padding:.5rem .4rem"><span class="role-badge role-member">Member</span></td>
                <td style="padding:.5rem .4rem">bob@taskflow.com</td>
                <td style="padding:.5rem .4rem;font-family:monospace">member123</td>
            </tr>
            <tr>
                <td style="padding:.5rem .4rem"><span class="role-badge role-member">Member</span></td>
                <td style="padding:.5rem .4rem">carol@taskflow.com</td>
                <td style="padding:.5rem .4rem;font-family:monospace">member123</td>
            </tr>
        </tbody>
    </table>
    <div style="margin-top:1.25rem;padding:.75rem;background:#FFF7ED;border:1.5px solid #FCD34D;border-radius:8px;font-size:.83rem;color:#92400E">
        ⚠️ <strong>Delete setup.php</strong> from your server after use!
    </div>
    <a href="/login.php" class="btn btn-primary btn-full" style="margin-top:1rem">→ Go to Login</a>
</div>
</body>
</html>
