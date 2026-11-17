<?php

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

if (!empty($_SESSION['uid'])) {
    header('Location: dashboard.php');
    exit;
}

csrf_check();

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';


$throttle = $pdo->prepare(
    "SELECT COUNT(*) FROM audit_logs WHERE ip=? "
    . "AND (action LIKE 'Failed login%' OR action LIKE 'Login attempt for unknown user%') "
    . "AND created_at > NOW() - INTERVAL 15 MINUTE"
);
$throttle->execute([$ip]);

if ((int) $throttle->fetchColumn() >= 20) {
    audit('High-risk: login throttled for this address', 'high', null, 'anonymous');
    flash('Too many failed attempts from this network. Try again in 15 minutes.', true);
    header('Location: index.html');
    exit;
}

$statement = $pdo->prepare('SELECT * FROM users WHERE username=?');
$statement->execute([$username]);
$user = $statement->fetch();

if (!$user) {
    audit('Login attempt for unknown user "' . substr($username, 0, 30) . '"', 'warning', null, 'anonymous');
    $error = 'Wrong username or password.';
} elseif (!$user['is_active']) {
    audit('Blocked login: account deactivated', 'high', $user['id'], $user['username']);
    $error = 'This account is deactivated. Contact an administrator.';
} elseif (!password_verify($password, $user['password_hash'])) {
    $limit = login_attempt_limit($pdo, (int) $user['id']);
    $attempts = $user['failed_attempts'] + 1;

    if ($attempts >= $limit) {
        $pdo->prepare('UPDATE users SET failed_attempts=?,is_active=0,locked_at=NOW() WHERE id=?')
            ->execute([$attempts, $user['id']]);
        audit("Account locked after $limit failed logins", 'high', $user['id'], $user['username']);
        $error = "Account locked after $limit failed attempts.";
    } else {
        $pdo->prepare('UPDATE users SET failed_attempts=? WHERE id=?')
            ->execute([$attempts, $user['id']]);
        audit("Failed login ($attempts/$limit)", 'warning', $user['id'], $user['username']);
        $error = 'Wrong username or password. ' . ($limit - $attempts) . ' attempt(s) left.';
    }
} else {
    session_regenerate_id(true);
    $_SESSION = [
        'uid' => $user['id'],
        'username' => $user['username'],
        'name' => $user['full_name'],
        'role' => $user['role'],
        'patient_id' => $user['patient_id'],
        'avatar' => $user['avatar'],
        'last' => time(),
    ];
    $pdo->prepare('UPDATE users SET failed_attempts=0,last_login=NOW() WHERE id=?')->execute([$user['id']]);
    audit('Login success');
    header('Location: dashboard.php');
    exit;
}

flash($error, true);
header('Location: index.html');
exit;