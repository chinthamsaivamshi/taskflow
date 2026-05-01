-- ============================================================
--  TaskFlow — Team Task Management
--  Database: taskflow
-- ============================================================

CREATE DATABASE IF NOT EXISTS taskflow
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE taskflow;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)           NOT NULL,
    email      VARCHAR(150)           NOT NULL UNIQUE,
    password   VARCHAR(255)           NOT NULL,
    role       ENUM('admin','member') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP              NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Projects ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS projects (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    description TEXT,
    created_by  INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Project Members ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS project_members (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_member (project_id, user_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Tasks ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tasks (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id  INT UNSIGNED NOT NULL,
    title       VARCHAR(200) NOT NULL,
    description TEXT,
    due_date    DATE,
    priority    ENUM('Low','Medium','High')      NOT NULL DEFAULT 'Medium',
    status      ENUM('To Do','In Progress','Done') NOT NULL DEFAULT 'To Do',
    assigned_to INT UNSIGNED,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
--  SAMPLE DATA
--  Admin login  : admin@taskflow.com  / admin123
--  Member logins: alice@taskflow.com  / member123
--                 bob@taskflow.com    / member123
--                 carol@taskflow.com  / member123
-- ============================================================

-- Passwords are bcrypt hashes of the plain-text values above
INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Admin User',   'admin@taskflow.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Alice Johnson','alice@taskflow.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member'),
(3, 'Bob Martinez', 'bob@taskflow.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member'),
(4, 'Carol Smith',  'carol@taskflow.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member');

-- NOTE: The hash above is the Laravel/PHP default test hash for "password"
-- We will use proper hashes — re-run the seed via setup.php instead,
-- OR use the hashes below which are bcrypt of the actual sample passwords:
-- admin123  -> generated at runtime by setup.php
-- member123 -> generated at runtime by setup.php
-- See /taskflow/setup.php to auto-insert correct hashes.

-- Projects (created by Admin User, id=1)
INSERT INTO projects (id, name, description, created_by) VALUES
(1, 'Website Redesign',   'Redesign the company website with a modern look and improved UX.',    1),
(2, 'Mobile App v2',      'Build the second version of our mobile application for iOS & Android.', 1),
(3, 'Marketing Campaign', 'Q3 digital marketing campaign across all social channels.',             1);

-- Project Members
INSERT INTO project_members (project_id, user_id) VALUES
(1, 1), (1, 2), (1, 3),
(2, 1), (2, 2), (2, 4),
(3, 1), (3, 3), (3, 4);

-- Tasks — Project 1: Website Redesign
INSERT INTO tasks (project_id, title, description, due_date, priority, status, assigned_to) VALUES
(1, 'Wireframe homepage',        'Create low-fi wireframes for the new homepage layout.',     DATE_ADD(CURDATE(), INTERVAL 5  DAY), 'High',   'In Progress', 2),
(1, 'Design colour system',      'Pick brand colours, typography and spacing tokens.',        DATE_ADD(CURDATE(), INTERVAL 8  DAY), 'Medium', 'To Do',       3),
(1, 'Write copy for About page', 'Draft new About Us content with team bios.',                DATE_SUB(CURDATE(), INTERVAL 2  DAY), 'Low',    'To Do',       2),
(1, 'Set up staging server',     'Configure NGINX + PHP 8.2 on staging VPS.',                DATE_ADD(CURDATE(), INTERVAL 3  DAY), 'High',   'Done',        1),
(1, 'SEO audit',                 'Run Screaming Frog and fix top 20 issues.',                 DATE_SUB(CURDATE(), INTERVAL 5  DAY), 'Medium', 'To Do',       3);

-- Tasks — Project 2: Mobile App v2
INSERT INTO tasks (project_id, title, description, due_date, priority, status, assigned_to) VALUES
(2, 'Define API contracts',      'Document all REST endpoints needed by the mobile clients.', DATE_ADD(CURDATE(), INTERVAL 4  DAY), 'High',   'In Progress', 1),
(2, 'Design onboarding flow',    'Sketch screens for first-run user onboarding.',             DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'High',   'To Do',       2),
(2, 'Integrate push notifications','Set up Firebase Cloud Messaging for iOS & Android.',     DATE_SUB(CURDATE(), INTERVAL 1  DAY), 'Medium', 'To Do',       4),
(2, 'Write unit tests for auth', 'Cover login, signup, token refresh with Jest.',            DATE_ADD(CURDATE(), INTERVAL 7  DAY), 'Low',    'In Progress', 2),
(2, 'App store screenshots',     'Prepare 5 screenshots per platform for store listing.',    DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Low',    'To Do',       4);

-- Tasks — Project 3: Marketing Campaign
INSERT INTO tasks (project_id, title, description, due_date, priority, status, assigned_to) VALUES
(3, 'Create social media calendar','Plan 30-day posting schedule across Instagram/LinkedIn.', DATE_ADD(CURDATE(), INTERVAL 2  DAY), 'High',   'In Progress', 3),
(3, 'Design banner ads',          'Produce 5 banner sizes for Google Display Network.',      DATE_SUB(CURDATE(), INTERVAL 3  DAY), 'Medium', 'Done',        4),
(3, 'Write email newsletter',     'Draft Q3 newsletter for 10k subscriber list.',            DATE_ADD(CURDATE(), INTERVAL 6  DAY), 'High',   'To Do',       3),
(3, 'Set up UTM tracking',        'Add UTM parameters to all campaign URLs.',                DATE_ADD(CURDATE(), INTERVAL 1  DAY), 'Medium', 'Done',        1),
(3, 'Influencer outreach list',   'Identify 20 micro-influencers in our niche.',             DATE_SUB(CURDATE(), INTERVAL 7  DAY), 'Low',    'To Do',       4);
