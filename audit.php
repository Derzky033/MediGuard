<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_role('admin');

$filter = $_GET['s'] ?? 'all';
$back = 'audit.php?s=' . urlencode($filter);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    if ($action === 'delete_selected') {
        $ids = array_values(array_filter(array_map('intval', $_POST['ids'] ?? []), fn ($id) => $id > 0));

        if (!$ids) {
            flash('Select at least one entry first.', true);
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $statement = $pdo->prepare("DELETE FROM audit_logs WHERE id IN ($placeholders)");
            $statement->execute($ids);
            $count = $statement->rowCount();

            audit("Deleted $count selected audit entries", 'high');
            flash("$count entries deleted.");
        }
    }

    if ($action === 'delete_older') {
        $days = (int) ($_POST['days'] ?? 0);

        if (!in_array($days, [7, 30, 90, 365], true)) {
            flash('Choose a valid period.', true);
        } else {
            // $days is checked against a fixed list above, so it is safe to put into the query.
            $count = $pdo->exec("DELETE FROM audit_logs WHERE created_at < NOW() - INTERVAL $days DAY");

            audit("Deleted $count audit entries older than $days days", 'high');
            flash("$count entries deleted.");
        }
    }

    if ($action === 'clear_all') {
        $count = $pdo->exec('DELETE FROM audit_logs');

        audit("Cleared the entire audit log ($count entries deleted)", 'high');
        flash("All $count entries deleted. This deletion itself is recorded.");
        $back = 'audit.php';
    }

    header('Location: ' . $back);
    exit;
}

$sql = 'SELECT * FROM audit_logs';
$params = [];

if (in_array($filter, ['info', 'warning', 'high'], true)) {
    $sql .= ' WHERE severity=?';
    $params[] = $filter;
}

$statement = $pdo->prepare($sql . ' ORDER BY id DESC LIMIT 200');
$statement->execute($params);
$events = $statement->fetchAll();

page_start('Audit log');
?>
        <p class="sub">Newest 200 events. Select entries to delete them, or delete older entries in bulk. Every deletion is recorded here.</p>
        <div class="row">
<?php foreach (['all' => 'All', 'info' => 'Routine', 'warning' => 'Suspicious', 'high' => 'High risk'] as $key => $label): ?>
            <a class="btn <?= $filter === $key ? '' : 'ghost' ?>" href="?s=<?= $key ?>"><?= $label ?></a>
<?php endforeach; ?>
<?php if ($filter !== 'all'): ?>
            <a class="btn ghost" href="audit.php">Clear filter</a>
<?php endif; ?>
        </div>

        <form method="post" action="audit.php?s=<?= e($filter) ?>" data-confirm="Delete the selected audit entries? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="delete_selected">
            <div class="toolbar">
                <button class="btn red">Delete selected</button>
                <label class="inline"><input type="checkbox" data-select-all> Select all shown</label>
            </div>
            <div class="card wrap">
                <table class="tbl">
                    <thead>
                        <tr><th></th><th>Time</th><th>User</th><th>Event</th><th>IP</th><th>Level</th></tr>
                    </thead>
                    <tbody>
<?php foreach ($events as $index => $event): ?>
                        <tr style="--i:<?= min($index, 12) ?>">
                            <td><input type="checkbox" name="ids[]" value="<?= (int) $event['id'] ?>"></td>
                            <td class="mono"><?= e($event['created_at']) ?></td>
                            <td><?= e($event['username']) ?></td>
                            <td><?= e($event['action']) ?></td>
                            <td class="mono"><?= e($event['ip']) ?></td>
                            <td><span class="tag <?= $event['severity'] === 'high' ? 'high' : ($event['severity'] === 'warning' ? 'med' : '') ?>"><?= e($event['severity']) ?></span></td>
                        </tr>
<?php endforeach; ?>
<?php if (!$events): ?>
                        <tr><td colspan="6">No entries to show.</td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>

        <h3>Bulk delete</h3>
        <div class="card">
            <form method="post" action="audit.php" data-confirm="Delete all audit entries older than the selected period?" class="row">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="delete_older">
                <label class="inline">Older than
                    <select name="days">
                        <option value="7">7 days</option>
                        <option value="30">30 days</option>
                        <option value="90">90 days</option>
                        <option value="365">1 year</option>
                    </select>
                </label>
                <button class="btn red">Delete older entries</button>
            </form>
            <form method="post" action="audit.php" data-confirm="Delete ALL audit log entries? A record of this deletion will be kept." class="row" style="margin-top:14px">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="clear_all">
                <button class="btn red">Clear all logs</button>
            </form>
        </div>
<?php
page_end();