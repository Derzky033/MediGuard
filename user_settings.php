<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/settings.php';

require_role('admin');

$targetId = (int) ($_GET['id'] ?? 0);

$statement = $pdo->prepare('SELECT id,full_name,username,role,patient_id FROM users WHERE id=?');
$statement->execute([$targetId]);
$target = $statement->fetch();

if (!$target) {
    http_response_code(404);
    exit('User not found.');
}

$patients = $pdo->query('SELECT id,full_name,patient_no FROM patients ORDER BY id')->fetchAll();
$patientIds = array_map('intval', array_column($patients, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    if ($action === 'role') {
        $newRole = $_POST['role'] ?? '';
        $patientLink = (int) ($_POST['patient_id'] ?? 0);

        if ($targetId === (int) $_SESSION['uid']) {
            flash("You can't change your own role.", true);
        } elseif (!isset(ROLES[$newRole])) {
            flash('Choose a valid role.', true);
        } elseif ($newRole === 'patient' && !in_array($patientLink, $patientIds, true)) {
            flash('Link this patient account to a patient record.', true);
        } else {
            $patientValue = $newRole === 'patient' ? $patientLink : null;
            $pdo->prepare('UPDATE users SET role=?,patient_id=? WHERE id=?')
                ->execute([$newRole, $patientValue, $targetId]);
            audit("Changed role of user #$targetId from {$target['role']} to $newRole", 'warning');
            flash('Role updated. The change applies on the user\'s next request.');
        }
    }

    if ($action === 'settings') {
        save_settings(
            $pdo,
            $targetId,
            (int) ($_POST['session_minutes'] ?? 10),
            (int) ($_POST['max_failed_logins'] ?? 3),
            isset($_POST['force_password_change'])
        );
        audit("Updated settings of user #$targetId ({$target['username']})", 'warning');
        flash('Settings saved.');
    }

    header('Location: user_settings.php?id=' . $targetId);
    exit;
}

$settings = get_settings($pdo, $targetId);

page_start('Settings · ' . $target['username']);
?>
        <p class="sub">Settings for <?= e($target['full_name']) ?>. Changes apply on the user's next request.</p>

        <h3>Role</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="role">
            <div class="two">
                <label>Role
                    <select name="role">
<?php foreach (ROLES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $target['role'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label>Linked patient record (required for Patient role)
                    <select name="patient_id">
                        <option value="0">None</option>
<?php foreach ($patients as $patient): ?>
                        <option value="<?= $patient['id'] ?>"<?= (int) $target['patient_id'] === (int) $patient['id'] ? ' selected' : '' ?>><?= e($patient['patient_no'] . ' ' . $patient['full_name']) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button class="btn">Save role</button>
        </form>

        <h3>Security</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="settings">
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
