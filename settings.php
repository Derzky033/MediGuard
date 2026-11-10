<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/settings.php';

require_login();

$userId = (int) $_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id=?');
    $statement->execute([$userId]);
    $hash = (string) $statement->fetchColumn();

    $current = $_POST['current'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $hash)) {
        audit('Failed password change (wrong current password)', 'warning');
        flash('Current password is incorrect.', true);
    } elseif (strlen($new) < 8) {
        flash('New password must be at least 8 characters.', true);
    } elseif ($new !== $confirm) {
        flash('New passwords do not match.', true);
    } elseif (password_verify($new, $hash)) {
        flash('New password must be different from the current one.', true);
    } else {
        $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        $pdo->prepare('UPDATE user_settings SET force_password_change=0 WHERE user_id=?')
            ->execute([$userId]);
        audit('Changed own password');
        flash('Password changed.');
    }

    header('Location: settings.php');
    exit;
}

$settings = get_settings($pdo, $userId);

page_start('Settings');
?>
        <p class="sub">Session timeout and login limits are set by an administrator. You can change your own password here.</p>
        <div class="card">
            <b>Session timeout:</b> <?= $settings['session_minutes'] ?> minute(s) of inactivity<br>
            <b>Account locks after:</b> <?= $settings['max_failed_logins'] ?> failed login attempt(s)
        </div>
        <h3>Change password</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <div class="two">
                <label>Current password<input name="current" type="password" required></label>
                <label>New password (8+ characters)<input name="new_password" type="password" minlength="8" required></label>
                <label>Confirm new password<input name="confirm_password" type="password" minlength="8" required></label>
            </div>
            <button class="btn">Change password</button>
        </form>
<?php
page_end();