# MediGuard: Healthcare Information Security and Patient Records System
IAS 1 Final Project 2. Stack: PHP, MySQL/MariaDB, Apache (XAMPP), HTML5, CSS3, JavaScript. No frameworks.

## Setup (XAMPP)
1. Copy the `mediguard` folder into `C:\xampp\htdocs\`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open http://localhost/phpmyadmin, click **Import**, choose `database/mediguard.sql`, click **Import**.
4. Open http://localhost/mediguard/
5. If your MySQL root user has a password, edit `config/db.php`.

## Demo accounts (password: demo123)
| Username | Role |
|---|---|
| admin | System Administrator |
| drsantos, drlim | Doctor |
| nurse | Nurse |
| records | Medical Records Officer |
| juan, maria | Patient |
| oldstaff | Deactivated (cannot sign in) |

## Where each requirement lives
- Password hashing: `password_hash` / `password_verify` (index.php, users.php)
- Role-based access control: `require_role()`, `chart_ok()` in includes/auth.php
- Secure sessions: regenerate ID on login, HttpOnly + SameSite cookies, 10-minute inactivity expiry, CSRF tokens
- SQL injection prevention: PDO prepared statements with emulation off
- Input validation / output escaping: server checks plus `e()` (htmlspecialchars) on every output; JS checks in assets/app.js
- Failed login monitoring: 3 failures lock the account (index.php), shown in security.php
- Audit logging: `audit()` writes to `audit_logs` (views, changes, denials, logins)
- Modification history: every change inserts into `record_history`
- Complex requirements 1-7: patients see only their own record; nurses cannot edit diagnoses (records.php); records officer is blocked from admin pages and clinical data; deactivated accounts cannot authenticate

## Try these tests
- Sign in as `nurse` and open `users.php` in the address bar: blocked and logged as high risk.
- Enter a wrong password for `juan` three times: the account locks. Reactivate it as `admin`.
- As `drsantos`, edit a diagnosis, then open History.
