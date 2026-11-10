<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    if ($action === 'toggle') {
        $targetId = (int) $_POST['id'];

        if ($targetId === (int) $_SESSION['uid']) {
            flash('You can’t deactivate your own account.', true);
        } else {
            $pdo->prepare('UPDATE users SET is_active=1-is_active,failed_attempts=0,locked_at=NULL WHERE id=?')
                ->execute([$targetId]);
            audit("Toggled account status of user #$targetId", 'warning');
            flash('Account status changed.');
        }
    }

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';

        if (
            !preg_match('/^[a-z0-9_]{3,30}$/', $username)
            || !isset(ROLES[$role])
            || strlen($password) < 8
            || trim($_POST['full_name'] ?? '') === ''
        ) {
            flash('Check the username (a-z, 0-9, _), role, full name and an 8+ character password.', true);
        } else {
            try {
                $pdo->prepare('INSERT INTO users(username,full_name,password_hash,role,patient_id) VALUES(?,?,?,?,?)')
                    ->execute([
                        $username,
                        trim($_POST['full_name']),
                        password_hash($password, PASSWORD_DEFAULT),
                        $role,
                        $role === 'patient' ? ((int) $_POST['patient_id'] ?: null) : null,
                    ]);
                audit("Created $role account $username");
                flash('Account created.');
            } catch (PDOException $exception) {
                flash('That username already exists.', true);
            }
        }
    }

    header('Location: users.php');
    exit;
}

$users = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
$patients = $pdo->query('SELECT id,full_name,patient_no FROM patients')->fetchAll();

page_start('Users');
?>
        <p class="sub">Passwords are stored as bcrypt hashes only.</p>
        <div class="card wrap">
            <table class="tbl">
                <thead>
                    <tr><th>User</th><th>Role</th><th>Status</th><th>Failed</th><th>Last login</th><th></th></tr>
                </thead>
                <tbody>
<?php foreach ($users as $index => $user): ?>
                    <tr style="--i:<?= min($index, 12) ?>">
                        <td><?= e($user['full_name']) ?><div class="lbl mono"><?= e($user['username']) ?></div></td>
                        <td><?= e(ROLES[$user['role']]) ?></td>
                        <td><span class="tag <?= $user['is_active'] ? '' : 'high' ?>"><?= $user['is_active'] ? 'Active' : 'Deactivated' ?></span></td>
                        <td><?= $user['failed_attempts'] ?></td>
                        <td><?= e($user['last_login'] ?? 'never') ?></td>
                        <td>
                            <a class="btn ghost" href="user_settings.php?id=<?= $user['id'] ?>">Settings</a>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="a" value="toggle">
                                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                <button class="btn <?= $user['is_active'] ? 'red' : '' ?>"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <h3>Create account</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="create">
            <div class="two">
                <label>Full name<input name="full_name" required></label>
                <label>Username<input name="username" required pattern="[a-z0-9_]{3,30}"></label>
                <label>Role
                    <select name="role">
<?php foreach (ROLES as $key => $label): ?>
                        <option value="<?= $key ?>"><?= e($label) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label>Password (8+ characters)<input name="password" type="password" required minlength="8"></label>
                <label>Linked patient (patient role only)
                    <select name="patient_id">
                        <option value="0">None</option>
<?php foreach ($patients as $patient): ?>
                        <option value="<?= $patient['id'] ?>"><?= e($patient['patient_no'] . ' ' . $patient['full_name']) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button class="btn">Create account</button>
        </form>
<?php
page_end();