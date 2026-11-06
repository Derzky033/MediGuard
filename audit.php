<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_role('admin');

$filter = $_GET['s'] ?? 'all';
$sql = 'SELECT * FROM audit_logs';
$params = [];

if (in_array($filter, ['info', 'warning', 'high'], true)) {
    $sql .= ' WHERE severity=?';
    $params[] = $filter;
}

$statement = $pdo->prepare($sql . ' ORDER BY id DESC LIMIT 200');
$statement->execute($params);

page_start('Audit log');
?>
        <p class="sub">Append-only. Newest 200 events.</p>
        <div class="row">
<?php foreach (['all' => 'All', 'info' => 'Routine', 'warning' => 'Suspicious', 'high' => 'High risk'] as $key => $label): ?>
            <a class="btn <?= $filter === $key ? '' : 'ghost' ?>" href="?s=<?= $key ?>"><?= $label ?></a>
<?php endforeach; ?>
        </div>
        <div class="card wrap">
            <table class="tbl">
                <thead>
                    <tr><th>Time</th><th>User</th><th>Event</th><th>IP</th><th>Level</th></tr>
                </thead>
                <tbody>
<?php foreach ($statement as $index => $event): ?>
                    <tr style="--i:<?= min($index, 12) ?>">
                        <td class="mono"><?= e($event['created_at']) ?></td>
                        <td><?= e($event['username']) ?></td>
                        <td><?= e($event['action']) ?></td>
                        <td class="mono"><?= e($event['ip']) ?></td>
                        <td><span class="tag <?= $event['severity'] === 'high' ? 'high' : ($event['severity'] === 'warning' ? 'med' : '') ?>"><?= e($event['severity']) ?></span></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php
page_end();