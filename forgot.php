<?php

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['uid'])) {
    header('Location: dashboard.php');
    exit;
}

$codeSent = !empty($_SESSION['reset_uid']) && time() < ($_SESSION['reset_expires'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    if ($action === 'request') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Only verified emails work, and locked accounts can be recovered this way too.
        $statement = $pdo->prepare(
            'SELECT id,email FROM users WHERE username=? AND email=? AND email_verified_at IS NOT NULL '
            . 'AND (is_active=1 OR locked_at IS NOT NULL)'
        );
        $statement->execute([$username, $email]);
        $account = $statement->fetch();

        try {
            if ($account && issue_otp($pdo, (int) $account['id'], 'reset_password', $account['email'])) {
                $_SESSION['reset_uid'] = (int) $account['id'];
                $_SESSION['reset_expires'] = time() + 600;
                audit('Password reset code sent', 'warning', (int) $account['id'], $username);
            } elseif (!$account) {
                audit('Password reset requested for unknown details', 'warning', null, 'anonymous');
            }
        } catch (Throwable $exception) {
            flash('We could not send the code. Ask an administrator to check config/mail.php.', true);
            header('Location: forgot.php');
            exit;
        }

        // Same message whether or not the account exists, so nobody can probe for usernames.
        flash('If the details match a verified account, a code was sent to its Gmail address.');
        header('Location: forgot.php');
        exit;
    }

    if ($action === 'reset') {
        if (!$codeSent) {
            flash('Your code has expired. Start again.', true);
            header('Location: forgot.php');
            exit;
        }

        $uid = (int) $_SESSION['reset_uid'];
        $code = preg_replace('/\D/', '', $_POST['code'] ?? '');
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($new) < 8 || $new !== $confirm) {
            flash('Use a new password of at least 8 characters, and make sure both entries match.', true);
        } elseif (check_otp($pdo, $uid, 'reset_password', $code) === null) {
            audit('Failed password reset code', 'warning', $uid);
            flash('The code is wrong or has expired.', true);
        } else {
            $pdo->prepare(
                'UPDATE users SET password_hash=?,failed_attempts=0,is_active=IF(locked_at IS NULL,is_active,1),locked_at=NULL WHERE id=?'
            )->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            $pdo->prepare('UPDATE user_settings SET force_password_change=0 WHERE user_id=?')->execute([$uid]);

            audit('Password reset with email code', 'warning', $uid);
            unset($_SESSION['reset_uid'], $_SESSION['reset_expires']);

            flash('Password reset. You can now sign in with your new password.');
            header('Location: index.html');
            exit;
        }

        header('Location: forgot.php');
        exit;
    }

    if ($action === 'cancel') {
        unset($_SESSION['reset_uid'], $_SESSION['reset_expires']);
        header('Location: forgot.php');
        exit;
    }
}

$notice = flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Forgot password · MediGuard</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/login.css">
</head>
<body class="login">
<div class="bg" aria-hidden="true"><span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span><div class="grid"></div></div>
<main class="wrap">
    <section class="hero">
        <div class="shield-wrap"><div class="pulse"></div><div class="shield">🛡️</div></div>
        <h1 class="brand">Recovery</h1>
        <p class="tagline">Enter your username and the Gmail address you verified in your account. We will send a 6-digit code.</p>
    </section>

    <div class="pane">
<?php if ($notice): ?>
        <div class="msg<?= $notice[1] ? ' bad' : '' ?>"><?= e($notice[0]) ?></div>
<?php endif; ?>
<?php if (!$codeSent): ?>
        <form method="post" action="forgot.php" data-validate autocomplete="off">
            <h2>Forgot password</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="request">
            <label>Username<input name="username" required maxlength="30"></label>
            <label>Verified Gmail address<input name="email" type="email" required maxlength="120"></label>
            <button class="btn" type="submit"><span>Send code</span></button>
        </form>
<?php else: ?>
        <form method="post" action="forgot.php" data-validate autocomplete="off">
            <h2>Enter the code</h2>
            <p class="hint">The 6-digit code expires in 10 minutes.</p>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="reset">
            <label>Code<input name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" required></label>
            <label>New password (8+ characters)<input name="new_password" type="password" minlength="8" required></label>
            <label>Confirm new password<input name="confirm_password" type="password" minlength="8" required></label>
            <button class="btn" type="submit"><span>Reset password</span></button>
        </form>
        <form method="post" action="forgot.php">
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="cancel">
            <button class="btn ghost" type="submit">Use a different account</button>
        </form>
<?php endif; ?>
        <a class="back" href="index.html">Back to sign in</a>
    </div>
</main>
<script src="assets/app.js"></script>
</body>
</html>
