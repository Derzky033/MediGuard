<?php

function page_start($title)
{
    $menus = [
        'admin' => [
            ['dashboard.php', 'Overview'],
            ['users.php', 'Users'],
            ['audit.php', 'Audit log'],
            ['security.php', 'Security'],
        ],
        'doctor' => [
            ['dashboard.php', 'Overview'],
            ['patients.php', 'My patients'],
            ['records.php', 'Records'],
        ],
        'nurse' => [
            ['dashboard.php', 'Overview'],
            ['patients.php', 'Patients'],
            ['records.php', 'Records'],
        ],
        'records' => [
            ['dashboard.php', 'Overview'],
            ['patients.php', 'Patient registry'],
        ],
        'patient' => [
            ['dashboard.php', 'Overview'],
            ['records.php', 'My records'],
        ],
    ];

    $navigation = $menus[$_SESSION['role']];
    $navigation[] = ['settings.php', 'Settings'];
    $current = basename($_SERVER['SCRIPT_NAME']);
    $remaining = ($_SESSION['ttl'] ?? SESSION_TTL) - (time() - $_SESSION['last']);
    $notice = flash();
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> · MediGuard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand">🛡️ MediGuard</div>
<?php foreach ($navigation as [$url, $label]): ?>
        <a class="nav<?= $current === $url ? ' on' : '' ?>" href="<?= $url ?>"><?= e($label) ?></a>
<?php endforeach; ?>
    </aside>
    <main>
        <div class="top">
            <div><b><?= e($_SESSION['name']) ?></b> <span class="tag"><?= e(ROLES[$_SESSION['role']]) ?></span></div>
            <div class="sess">
                <div class="mono" id="st" data-ttl="<?= $remaining ?>"></div>
                <div class="bar"><i id="sb"></i></div>
            </div>
            <a class="btn ghost" href="logout.php">Sign out</a>
        </div>
<?php if ($notice): ?>
        <div class="msg<?= $notice[1] ? ' bad' : '' ?>"><?= e($notice[0]) ?></div>
<?php endif; ?>
        <h2><?= e($title) ?></h2>
<?php
}

function page_end()
{
    echo '</main></div><script src="assets/app.js"></script></body></html>';
}