# TaskFlow — Team Task Management

A full-stack PHP + MySQL team task management application.

---

## Quick Setup (XAMPP / WAMP)

### 1. Copy the project folder
Place the `taskflow` folder inside your web root:
- **XAMPP**: `C:\xampp\htdocs\taskflow\`
- **WAMP**:  `C:\wamp64\www\taskflow\`

### 2. Create the database
1. Start **Apache** and **MySQL** in XAMPP/WAMP Control Panel.
2. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
3. Click **Import** (top menu)
4. Choose `taskflow/database.sql` → click **Go**

### 3. Configure the database (if needed)
Open `config/db.php` and adjust if your setup differs:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // XAMPP default: empty
define('DB_NAME', 'taskflow');
```

### 4. Open the app
Visit: **http://localhost/taskflow/**

You'll be redirected to the login page. Click **Sign up** to create your first account.

---

## Project Structure

```
taskflow/
├── index.php                  ← Root redirect
├── login.php                  ← Public login entry
├── signup.php                 ← Public signup entry
├── dashboard.php              ← Stats & overview
├── projects.php               ← Project list & creation
├── project_details.php        ← Task management per project
├── database.sql               ← DB schema (import this first)
│
├── config/
│   ├── db.php                 ← Database connection (mysqli)
│   └── session.php            ← Session helpers & auth guards
│
├── auth/
│   ├── login.php              ← Login form & handler
│   ├── signup.php             ← Signup form & handler
│   └── logout.php             ← Session destroy & redirect
│
├── projects/
│   ├── add_member.php         ← Add member by email (Admin only)
│   ├── remove_member.php      ← Remove member (Admin only)
│   └── delete.php             ← Delete project (Admin only)
│
├── tasks/
│   ├── create.php             ← Create task (Admin only)
│   ├── edit.php               ← Edit task (Admin only)
│   ├── delete.php             ← Delete task (Admin only)
│   └── update_status.php      ← Update task status (Member: own tasks)
│
├── partials/
│   ├── header.php             ← Shared navbar + <head>
│   └── footer.php             ← Shared footer + JS
│
└── assets/
    ├── css/style.css          ← All styling
    └── js/main.js             ← Modal & UI interactions
```

---

## Features

### Authentication
- Sign up with name, email, password
- Passwords hashed with `password_hash()` (bcrypt)
- Verified with `password_verify()`
- PHP sessions with `session_regenerate_id()`

### Roles
| Feature                          | Admin | Member |
|----------------------------------|:-----:|:------:|
| Create projects                  |  ✅   |   ✅   |
| See own projects                 |  ✅   |   ✅   |
| Add / remove members             |  ✅   |   ❌   |
| Create / edit / delete tasks     |  ✅   |   ❌   |
| Update status of assigned tasks  |  ✅   |   ✅   |
| View all project tasks           |  ✅   |   ❌   |
| View own assigned tasks          |  ✅   |   ✅   |

> **Admin** = the user who created that specific project.  
> A user can be Admin of some projects and Member of others.

### Dashboard
- Total tasks count
- Tasks grouped by status (To Do / In Progress / Done)
- Overdue tasks count
- Tasks per member table
- Recent tasks list

### Task Fields
- Title, Description, Due Date
- Priority: Low / Medium / High
- Status: To Do / In Progress / Done
- Assigned To (project member)

---

## Security
- All DB queries use **prepared statements** (mysqli)
- Passwords hashed with **bcrypt**
- Session-based authentication on every internal page
- Role/membership checks on every write operation
- `htmlspecialchars()` on all output to prevent XSS
- Input validation before any DB write
