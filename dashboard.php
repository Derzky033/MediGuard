<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_login();

$role = $_SESSION['role'];

function count_rows($sql, $params = [])
{
    global $pdo;

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return (int) $statement->fetchColumn();
}

$ownActions = count_rows('SELECT COUNT(*) FROM audit_logs WHERE user_id=?', [$_SESSION['uid']]);
$statistics = [];

if ($role === 'admin') {
    $statistics = [
        ['accounts', count_rows('SELECT COUNT(*) FROM users')],
        ['deactivated', count_rows('SELECT COUNT(*) FROM users WHERE is_active=0')],
        ['high-risk events', count_rows("SELECT COUNT(*) FROM audit_logs WHERE severity='high'")],
    ];
} elseif ($role === 'patient') {
    $statistics = [
        ['of your records', count_rows('SELECT COUNT(*) FROM medical_records WHERE patient_id=?', [$_SESSION['patient_id']])],
        ['your logged actions', $ownActions],
    ];
} elseif ($role === 'records') {
    $statistics = [
        ['registered patients', count_rows('SELECT COUNT(*) FROM patients')],
        ['your logged actions', $ownActions],
    ];
} elseif ($role === 'doctor') {
    $statistics = [
        ['patients in your care', count_rows('SELECT COUNT(*) FROM patients WHERE doctor_id=?', [$_SESSION['uid']])],
        [
            'records on file',
            count_rows(
                'SELECT COUNT(*) FROM medical_records m JOIN patients p ON p.id=m.patient_id WHERE p.doctor_id=?',
                [$_SESSION['uid']]
            ),
        ],
        ['your logged actions', $ownActions],
    ];
} else {
    $statistics = [
        ['patients', count_rows('SELECT COUNT(*) FROM patients')],
        ['records on file', count_rows('SELECT COUNT(*) FROM medical_records')],
        ['your logged actions', $ownActions],
    ];
}

$descriptions = [
    'admin' => 'Manage accounts and watch the audit trail. Medical charts stay closed to you.',
    'doctor' => 'You can view and update charts of patients assigned to you.',
    'nurse' => 'You can read charts and add nursing notes. Diagnoses are read-only for you.',
    'records' => 'Register patients and keep administrative data. Diagnoses are hidden from you.',
    'patient' => 'You can see your own records, and nobody else’s.',
];

page_start('Good day, ' . explode(' ', $_SESSION['name'])[0]);
?>
        <p class="sub"><?= e($descriptions[$role]) ?></p>
        <div class="grid">
<?php foreach ($statistics as $index => [$label, $count]): ?>
            <div class="card" style="--i:<?= $index ?>"><div class="big" data-c="<?= $count ?>">0</div><div class="lbl"><?= e($label) ?></div></div>
<?php endforeach; ?>
        </div>
<?php
page_end();