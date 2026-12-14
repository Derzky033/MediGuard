<?php

function initials(?string $name)
{
    $parts = preg_split('/\s+/', trim((string) $name));
    $letters = '';

    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }

    return $letters !== '' ? $letters : '?';
}

function avatar_tag(int $id, ?string $file, ?string $name, string $class = 'av')
{
    if (!empty($file)) {
        return '<img class="' . $class . '" alt="" src="avatar.php?id=' . (int) $id . '&amp;v='
            . substr(md5($file), 0, 8) . '">';
    }

    return '<span class="' . $class . ' init">' . e(initials($name)) . '</span>';
}

function page_start(string $title)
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
    $navigation[] = ['settings.php', 'Account'];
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
    <link rel="stylesheet" href="assets/account.css">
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
            <div class="who">
                <?= avatar_tag($_SESSION['uid'], $_SESSION['avatar'] ?? null, $_SESSION['name']) ?>
                <div><b><?= e($_SESSION['name']) ?></b> <span class="tag"><?= e(ROLES[$_SESSION['role']]) ?></span></div>
            </div>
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
    echo '</main></div><script src="assets/app.js"></script><script src="assets/confirm.js"></script></body></html>';
}
