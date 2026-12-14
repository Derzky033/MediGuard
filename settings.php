<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/settings.php';

require_login();

$userId = (int) $_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    try {
        if ($action === 'profile') {
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $contact = trim($_POST['contact_number'] ?? '');

            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
                flash('Full name must be 2 to 100 characters.', true);
            } elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) {
                flash('Username must be 3 to 30 characters: lowercase letters, numbers, or underscore.', true);
            } elseif ($contact !== '' && !preg_match('/^[0-9+()\- ]{7,20}$/', $contact)) {
                flash('Enter a valid contact number.', true);
            } else {
                $check = $pdo->prepare('SELECT id FROM users WHERE username=? AND id<>?');
                $check->execute([$username, $userId]);

                if ($check->fetch()) {
                    flash('That username is already taken.', true);
                } else {
                    $pdo->prepare('UPDATE users SET full_name=?,username=?,contact_number=? WHERE id=?')
                        ->execute([$fullName, $username, $contact !== '' ? $contact : null, $userId]);
                    audit('Updated own profile');
                    flash('Profile updated.');
                }
            }
        }

        if ($action === 'avatar') {
            $file = $_FILES['avatar'] ?? null;
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                flash('Choose an image to upload.', true);
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                flash('The picture must be 2 MB or smaller.', true);
            } else {
                $info = @getimagesize($file['tmp_name']);

                if (!$info || !isset($types[$info['mime']])) {
                    flash('Only JPG, PNG, or WEBP pictures are allowed.', true);
                } else {
                    $dir = __DIR__ . '/uploads/avatars';

                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }

                    $name = $userId . '_' . bin2hex(random_bytes(8)) . '.' . $types[$info['mime']];

                    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                        flash('Upload failed. Try again.', true);
                    } else {
                        $old = $pdo->prepare('SELECT avatar FROM users WHERE id=?');
                        $old->execute([$userId]);
                        $oldFile = $old->fetchColumn();

                        if ($oldFile) {
                            @unlink($dir . '/' . basename($oldFile));
                        }

                        $pdo->prepare('UPDATE users SET avatar=? WHERE id=?')->execute([$name, $userId]);
                        audit('Changed profile picture');
                        flash('Profile picture updated.');
                    }
                }
            }
        }
        
        if ($action === 'email_send') {
            $email = trim($_POST['email'] ?? '');

            $vq = $pdo->prepare('SELECT email_verified_at FROM users WHERE id=?');
            $vq->execute([$userId]);

            if ($vq->fetchColumn()) {
                flash('Your recovery email is already verified.', true);
            } elseif (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('Enter a valid email address.', true);
            } else {
                $check = $pdo->prepare('SELECT id FROM users WHERE email=? AND id=?');
                $check->execute([$email, $userId]);

                if ($check->fetch()) {
                    flash('That email is already used by another account.', true);
                } elseif (!issue_otp($pdo, $userId, 'verify_email', $email)) {
                    flash('Too many codes requested. Wait 15 minutes and try again.', true);
                } else {
                    $_SESSION['email_pending'] = $email;
                    flash('A code was sent to ' . $email . '. It expires in 10 minutes.');
                }
            }
        }

        if ($action === 'email_verify') {
            $vq = $pdo->prepare('SELECT email_verified_at FROM users WHERE id=?');
            $vq->execute([$userId]);
            $alreadyVerified = (bool) $vq->fetchColumn();

            $code = preg_replace('/\\D/', '', $_POST['code'] ?? '');
            $target = $alreadyVerified ? null : check_otp($pdo, $userId, 'verify_email', $code);

            if ($alreadyVerified) {
                flash('Your recovery email is already verified.', true);
            } elseif ($target === null) {
                audit('Failed email verification code', 'warning');
                flash('The code is wrong or has expired.', true);
            } else {
                $pdo->prepare('UPDATE users SET email=?,email_verified_at=NOW() WHERE id=?')
                    ->execute([$target, $userId]);
                unset($_SESSION['email_pending']);
                audit('Verified recovery email address');
                flash('Email verified. You can now use it to reset your password.');
            }
        }

        if ($action === 'password') {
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
        }
    } catch (Throwable $exception) {
        audit('Email sending failed: ' . $exception->getMessage(), 'warning');
        flash('Could not send the email: ' . $exception->getMessage(), true);
    }

    header('Location: settings.php');
    exit;
}

$statement = $pdo->prepare('SELECT * FROM users WHERE id=?');
$statement->execute([$userId]);
$me = $statement->fetch();
$isVerified = !empty($me['email_verified_at']);

$settings = get_settings($pdo, $userId);
$pending = $_SESSION['email_pending'] ?? null;

page_start('Account');
?>
        <p class="sub">Manage your profile, your recovery email, and your password.</p>

        <div class="card profile">
            <?= avatar_tag($userId, $me['avatar'], $me['full_name'], 'av-big') ?>
            <form method="post" enctype="multipart/form-data" class="upload">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="avatar">
                <label>Profile picture (JPG, PNG, or WEBP, 2 MB max)
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                </label>
                <button class="btn">Upload picture</button>
            </form>
        </div>

        <h3>Profile</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="profile">
            <div class="two">
                <label>Full name<input name="full_name" required minlength="2" maxlength="100" value="<?= e($me['full_name']) ?>"></label>
                <label>Username (a-z, 0-9, _)<input name="username" required pattern="[a-z0-9_]{3,30}" value="<?= e($me['username']) ?>"></label>
                <label>Contact number<input name="contact_number" pattern="[0-9+()\- ]{7,20}" placeholder="0917 000 0000" value="<?= e($me['contact_number']) ?>"></label>
            </div>
            <button class="btn">Save profile</button>
        </form>

        <h3>Recovery email (Gmail)</h3>
        <div class="card">
            <p>
<?php if ($isVerified): ?>
                Verified: <b><?= e($me['email']) ?></b>
<?php elseif (!empty($me['email'])): ?>
                Not verified yet: <b><?= e($me['email']) ?></b>
<?php else: ?>
                No recovery email added yet.
<?php endif; ?>
            </p>
            <form method="post" data-validate class="row">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="email_send">
                <input type="email" name="email" maxlength="120" placeholder="yourname@gmail.com" style="max-width:320px"<?= $isVerified ? ' disabled' : ' required' ?>>
                <button class="btn"<?= $isVerified ? ' disabled' : '' ?>>Send verification code</button>
            </form>
<?php if ($pending && !$isVerified): ?>
            <form method="post" data-validate class="row" style="margin-top:12px">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="email_verify">
                <input name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" required placeholder="6-digit code" style="max-width:200px">
                <button class="btn">Verify email</button>
            </form>
<?php endif; ?>
        </div>

        <h3>Password</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="password">
            <div class="two">
                <label>Current password<input name="current" type="password" required></label>
                <label>New password (8+ characters)<input name="new_password" type="password" minlength="8" required></label>
                <label>Confirm new password<input name="confirm_password" type="password" minlength="8" required></label>
            </div>
            <button class="btn">Change password</button>
        </form>

        <h3>Security settings</h3>
        <div class="card">
            <b>Session timeout:</b> <?= $settings['session_minutes'] ?> minute(s) of inactivity<br>
            <b>Account locks after:</b> <?= $settings['max_failed_logins'] ?> failed login attempt(s)
        </div>
<?php
page_end();