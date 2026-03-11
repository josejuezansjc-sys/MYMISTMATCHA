# MistMatcha – PHP + MySQL Setup Guide

## Folder Structure (after conversion)

```
mistmatcha/
├── admin/
│   └── admin.php          ← Admin panel (PHP)
├── css/
│   ├── style.css          ← UNCHANGED
│   ├── login-style.css    ← UNCHANGED
│   ├── admin.css          ← UNCHANGED
│   ├── dashboard-style.css← UNCHANGED
│   └── dashboard-new.css  ← UNCHANGED
├── html/                  ← Rename .html files or use .php files below
│   ├── index.php          ← replaces index.html
│   ├── login.php          ← replaces login.html
│   ├── signup.php         ← replaces signup.html
│   ├── dashboard.php      ← replaces dashboard.html
│   └── logout.php         ← NEW
├── image/                 ← UNCHANGED
├── js/
│   ├── script.js          ← UNCHANGED (landing page)
│   ├── dashboard-script.js← UNCHANGED (cart etc.)
│   ├── dashboard-new.js   ← UNCHANGED (kept for UI)
│   └── dashboard-php.js   ← NEW (bridges PHP ↔ JS)
├── php/
│   └── config.php         ← Database config & helpers
└── sql/
    └── database.sql       ← Run this FIRST
```

---

## Step 1 — Install Requirements

| Tool | Version |
|------|---------|
| PHP  | 8.0+    |
| MySQL| 8.0+    |
| Apache / Nginx | any |

Easiest option: **XAMPP** (Windows/Mac) or **Laragon** (Windows)

---

## Step 2 — Create the Database

### Option A – phpMyAdmin (GUI)
1. Open `http://localhost/phpmyadmin`
2. Click **Import** tab
3. Choose `sql/database.sql`
4. Click **Go**

### Option B – MySQL CLI
```bash
mysql -u root -p < sql/database.sql
```

---

## Step 3 — Edit Database Credentials

Open **`php/config.php`** and update:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'mistmatcha_db');
define('DB_USER', 'root');       // ← your MySQL username
define('DB_PASS', '');           // ← your MySQL password
define('BASE_URL', 'http://localhost/mistmatcha'); // ← your local URL
```

---

## Step 4 — Create the Admin Account

The SQL seed inserts an admin row **without a real password hash**.
Run this one-time PHP script to set the admin password properly:

Create `setup_admin.php` in your root:

```php
<?php
require_once 'php/config.php';

$hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
db()->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'")
   ->execute([$hash]);
echo 'Admin password set! Delete this file now.';
```

Visit `http://localhost/mistmatcha/setup_admin.php`, then **delete it**.

Admin login credentials:
- Username: `admin`
- Password: `admin123`

---

## Step 5 — File Placement

Copy files into your XAMPP `htdocs/mistmatcha/` folder matching the structure above.

Key path changes from HTML to PHP:

| Old file (HTML)         | New file (PHP)             |
|-------------------------|----------------------------|
| `html/index.html`       | `html/index.php`           |
| `html/login.html`       | `html/login.php`           |
| `html/signup.html`      | `html/signup.php`          |
| `html/dashboard.html`   | `html/dashboard.php`       |
| `admin/admin.html`      | `admin/admin.php`          |

---

## Step 6 — Update JS References

In `dashboard.php`, the script src for the new JS bridge is:
```html
<script src="../js/dashboard-php.js"></script>
```

Copy `php/dashboard-php.js` → `js/dashboard-php.js`

---

## Features Now Powered by MySQL

| Feature | Storage |
|---------|---------|
| User accounts | `users` table |
| Login / Logout | PHP sessions |
| Product catalog | `products` table |
| Favorites (hearts) | `favorites` table |
| Order history | `orders` + `order_items` |
| Admin CRUD | PHP AJAX endpoints |
| Password hashing | `password_hash()` (bcrypt) |
| CSRF protection | Session tokens |

---

## Security Notes

- Passwords are hashed with **bcrypt** (cost 12) — never stored in plain text
- All DB queries use **PDO prepared statements** — no SQL injection
- **CSRF tokens** protect every form and AJAX action
- Sessions use **httponly** cookies
- `requireLogin()` / `requireAdmin()` guard every protected page

---

## Troubleshooting

**"Database connection failed"** → Check credentials in `config.php`

**Blank page** → Enable PHP errors temporarily:
```php
ini_set('display_errors', 1); error_reporting(E_ALL);
```

**Login redirects back to login** → Make sure `BASE_URL` in `config.php` matches your actual URL exactly

**Admin can't login** → Run `setup_admin.php` to set the password hash
