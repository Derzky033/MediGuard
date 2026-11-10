<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/settings.php';

require_role('admin');

$targetId = (int) ($_GET['id'] ?? 0);

$statement = $pdo->prepare('SELECT id,full_name,username FROM users WHERE id=?');
$statement->execute([$targetId]);
$target = $statement->fetch();

if (!$target) {
    http_response_code(404);
    exit('User not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    save_settings(
        $pdo,
        $targetId,
        (int) ($_POST['session_minutes'] ?? 10),
        (int) ($_POST['max_failed_logins'] ?? 3),
        isset($_POST['force_password_change'])
    );

    audit("Updated settings of user #$targetId ({$target['username']})", 'warning');
    flash('Settings saved.');
    header('Location: user_settings.php?id=' . $targetId);
    exit;
}

$settings = get_settings($pdo, $targetId);

page_start('Settings · ' . $target['username']);
?>
        <p class="sub">Settings for <?= e($target['full_name']) ?>. Changes apply on the user's next request.</p>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <div class="two">
                <label>Session timeout (minutes, 5 to 60)
                    <input name="session_minutes" type="number" min="5" max="60" value="<?= $settings['session_minutes'] ?>" required>
                </label>
                <label>Lock account after (failed logins, 1 to 10)
                    <input name="max_failed_logins" type="number" min="1" max="10" value="<?= $settings['max_failed_logins'] ?>" required>
                </label>
            </div>
            <label>
                <input type="checkbox" name="force_password_change" <?= $settings['force_password_change'] ? 'checked' : '' ?>>
                Require password change at next sign-in
            </label>
            <button class="btn">Save settings</button>
        </form>
        <a class="btn ghost" href="users.php">Back to users</a>
<?php
page_end();