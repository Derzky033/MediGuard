<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_role('admin');

$countEvents = function ($condition) use ($pdo) {
    return (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE $condition")->fetchColumn();
};

$metrics = [
    [
        'Failed logins (24h)',
        $countEvents("(action LIKE 'Failed login%' OR action LIKE 'Login attempt%') AND created_at>NOW()-INTERVAL 1 DAY"),
    ],
    ['Unauthorized access attempts', $countEvents("action LIKE 'UNAUTHORIZED%'")],
    ['Accounts locked', $countEvents("action LIKE 'Account locked%'")],
    ['Medical record changes', (int) $pdo->query('SELECT COUNT(*) FROM record_history')->fetchColumn()],
    ['Record accesses', $countEvents("action LIKE 'Viewed %'")],
];

$maximum = max(1, ...array_column($metrics, 1));

$repeatedFailures = $pdo->query(
    "SELECT username,COUNT(*) n,MAX(created_at) t FROM audit_logs "
    . "WHERE action LIKE 'Failed login%' OR action LIKE 'Login attempt%' OR action LIKE 'Account locked%' "
    . "GROUP BY username HAVING n>=2 ORDER BY n DESC"
);

page_start('Security monitor');
?>
        <p class="sub">Live counts from the audit trail.</p>
        <div class="card bars">
<?php foreach ($metrics as [$label, $count]): ?>
            <div><span class="bl"><?= e($label) ?></span><b data-w="<?= round($count / $maximum * 100) ?>"></b><span class="mono"><?= $count ?></span></div>
<?php endforeach; ?>
        </div>
        <h3>Repeated failed logins</h3>
        <div class="card wrap">
            <table class="tbl">
                <thead>
                    <tr><th>User</th><th>Attempts</th><th>Last seen</th></tr>
                </thead>
                <tbody>
<?php foreach ($repeatedFailures as $failure): ?>
                    <tr>
                        <td><?= e($failure['username']) ?></td>
                        <td><?= $failure['n'] ?></td>
                        <td class="mono"><?= e($failure['t']) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <h3>Security activity report</h3>
        <div class="card" id="report">
            <b>Generated <?= date('Y-m-d H:i') ?></b>
            <p><?= $countEvents('1=1') ?> events recorded, <?= $countEvents("severity='high'") ?> high-risk, <?= $countEvents("severity='warning'") ?> suspicious. <?= (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_active=0')->fetchColumn() ?> account(s) deactivated.</p>
            <button class="btn" data-print>Print or save as PDF</button>
        </div>
<?php
audit('Opened security monitor');
page_end();