<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_role('doctor', 'nurse', 'patient');

$role = $_SESSION['role'];
$userId = $_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    if ($action === 'create') {
        if ($role !== 'doctor') {
            forbid('create medical record as ' . $role);
        }

        $patientId = (int) $_POST['patient_id'];

        if (!chart_ok($pdo, $patientId)) {
            forbid("create record for unassigned patient #$patientId");
        }

        $diagnosis = trim($_POST['diagnosis'] ?? '');

        if ($diagnosis === '') {
            flash('Diagnosis is required.', true);
            header('Location: records.php');
            exit;
        }

        $pdo->prepare('INSERT INTO medical_records(patient_id,diagnosis,treatment,attending_id) VALUES(?,?,?,?)')
            ->execute([$patientId, $diagnosis, trim($_POST['treatment']), $userId]);
        $recordId = (int) $pdo->lastInsertId();

        if (trim($_POST['medication'] ?? '') !== '') {
            $pdo->prepare('INSERT INTO prescriptions(record_id,medication,dosage,prescribed_by) VALUES(?,?,?,?)')
                ->execute([$recordId, trim($_POST['medication']), trim($_POST['dosage']), $userId]);
        }

        audit("Created medical record #$recordId");
        flash('Record created.');
        header('Location: records.php');
        exit;
    }

    $recordId = (int) ($_POST['record_id'] ?? 0);
    $statement = $pdo->prepare('SELECT * FROM medical_records WHERE id=?');
    $statement->execute([$recordId]);
    $record = $statement->fetch();

    if (!$record || !chart_ok($pdo, (int) $record['patient_id'])) {
        forbid("modify record #$recordId");
    }

    if ($action === 'update') {
        if ($role !== 'doctor') {
            forbid("edit diagnosis of record #$recordId as $role");
        }

        foreach (['diagnosis', 'treatment'] as $field) {
            $newValue = trim($_POST[$field] ?? '');

            if ($newValue !== '' && $newValue !== $record[$field]) {
                $pdo->prepare('INSERT INTO record_history(record_id,changed_by,field_name,old_value,new_value) VALUES(?,?,?,?,?)')
                    ->execute([$recordId, $userId, $field, $record[$field], $newValue]);
                $pdo->prepare("UPDATE medical_records SET $field=? WHERE id=?")
                    ->execute([$newValue, $recordId]);
            }
        }

        if (trim($_POST['medication'] ?? '') !== '') {
            $pdo->prepare('INSERT INTO prescriptions(record_id,medication,dosage,prescribed_by) VALUES(?,?,?,?)')
                ->execute([$recordId, trim($_POST['medication']), trim($_POST['dosage']), $userId]);
            $pdo->prepare('INSERT INTO record_history(record_id,changed_by,field_name,old_value,new_value) VALUES(?,?,?,?,?)')
                ->execute([$recordId, $userId, 'prescription', null, trim($_POST['medication'])]);
        }

        audit("Edited medical record #$recordId");
        flash('Changes saved and added to the history.');
    }

    if ($action === 'note') {
        if ($role !== 'nurse') {
            forbid("add nursing note as $role");
        }

        $note = trim($_POST['note'] ?? '');

        if ($note !== '') {
            $pdo->prepare('INSERT INTO record_notes(record_id,note,nurse_id) VALUES(?,?,?)')
                ->execute([$recordId, $note, $userId]);
            $pdo->prepare('INSERT INTO record_history(record_id,changed_by,field_name,old_value,new_value) VALUES(?,?,?,?,?)')
                ->execute([$recordId, $userId, 'nursing note', null, $note]);
            audit("Added nursing note to record #$recordId");
            flash('Nursing note added.');
        }
    }

    header('Location: records.php');
    exit;
}

$conditions = ['doctor' => 'p.doctor_id=?', 'patient' => 'p.id=?', 'nurse' => '?=?'];
$parameters = ['doctor' => [$userId], 'patient' => [$_SESSION['patient_id']], 'nurse' => [1, 1]];

$statement = $pdo->prepare(
    'SELECT r.*,p.full_name,p.patient_no,u.full_name attending '
    . 'FROM medical_records r '
    . 'JOIN patients p ON p.id=r.patient_id '
    . 'LEFT JOIN users u ON u.id=r.attending_id '
    . 'WHERE ' . $conditions[$role] . ' ORDER BY r.updated_at DESC'
);
$statement->execute($parameters[$role]);
$records = $statement->fetchAll();

audit('Viewed medical records (' . count($records) . ')');

if ($role === 'nurse') {
    $subtitle = 'Diagnoses are read-only for you. You may add nursing notes.';
} elseif ($role === 'doctor') {
    $subtitle = 'Only your assigned patients appear here.';
} else {
    $subtitle = 'Only your own records are shown.';
}

page_start($role === 'patient' ? 'My records' : 'Medical records');
?>
        <p class="sub"><?= $subtitle ?></p>
<?php if ($role === 'doctor'): ?>
<?php
    $statement = $pdo->prepare('SELECT id,full_name FROM patients WHERE doctor_id=?');
    $statement->execute([$userId]);
    $assignedPatients = $statement->fetchAll();
?>
        <details class="card">
            <summary class="btn">Create record</summary>
            <form method="post" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="create">
                <div class="two">
                    <label>Patient
                        <select name="patient_id">
<?php foreach ($assignedPatients as $assigned): ?>
                            <option value="<?= $assigned['id'] ?>"><?= e($assigned['full_name']) ?></option>
<?php endforeach; ?>
                        </select>
                    </label>
                    <label>Diagnosis<input name="diagnosis" required maxlength="255"></label>
                    <label>Treatment<input name="treatment"></label>
                    <label>Prescription<input name="medication"></label>
                    <label>Dosage<input name="dosage"></label>
                </div>
                <button class="btn">Create record</button>
            </form>
        </details>
<?php endif; ?>
<?php foreach ($records as $index => $record): ?>
        <div class="card" style="--i:<?= min($index, 8) ?>">
            <div class="row">
                <div>
                    <b><?= e($record['diagnosis']) ?></b> <span class="tag"><?= e($record['patient_no']) ?></span>
                    <div class="lbl"><?= e($record['full_name']) ?> · attending <?= e($record['attending'] ?? '—') ?> · updated <?= e($record['updated_at']) ?></div>
                </div>
            </div>
            <p><b>Treatment:</b> <?= e($record['treatment']) ?></p>
<?php
    $statement = $pdo->prepare('SELECT * FROM prescriptions WHERE record_id=?');
    $statement->execute([$record['id']]);
    foreach ($statement as $prescription):
?>
            <div class="hist"><b>Rx</b> <?= e($prescription['medication']) ?> · <?= e($prescription['dosage']) ?></div>
<?php endforeach; ?>
<?php
    $statement = $pdo->prepare('SELECT n.*,u.full_name FROM record_notes n LEFT JOIN users u ON u.id=n.nurse_id WHERE record_id=?');
    $statement->execute([$record['id']]);
    foreach ($statement as $note):
?>
            <div class="hist"><b>Nursing note</b> <?= e($note['full_name']) ?> · <?= e($note['created_at']) ?><br><?= e($note['note']) ?></div>
<?php endforeach; ?>
<?php if ($role === 'doctor'): ?>
            <details>
                <summary class="btn ghost">Edit</summary>
                <form method="post" data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="a" value="update">
                    <input type="hidden" name="record_id" value="<?= $record['id'] ?>">
                    <div class="two">
                        <label>Diagnosis<input name="diagnosis" value="<?= e($record['diagnosis']) ?>" required></label>
                        <label>Treatment<input name="treatment" value="<?= e($record['treatment']) ?>"></label>
                        <label>Add prescription<input name="medication"></label>
                        <label>Dosage<input name="dosage"></label>
                    </div>
                    <button class="btn">Save changes</button>
                </form>
            </details>
<?php endif; ?>
<?php if ($role === 'nurse'): ?>
            <details>
                <summary class="btn ghost">Add nursing note</summary>
                <form method="post" data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="a" value="note">
                    <input type="hidden" name="record_id" value="<?= $record['id'] ?>">
                    <label>Note<input name="note" required></label>
                    <button class="btn">Add note</button>
                </form>
            </details>
<?php endif; ?>
<?php if ($role !== 'patient'): ?>
<?php
    $statement = $pdo->prepare('SELECT h.*,u.full_name FROM record_history h LEFT JOIN users u ON u.id=h.changed_by WHERE record_id=? ORDER BY h.id DESC');
    $statement->execute([$record['id']]);
    $history = $statement->fetchAll();
?>
            <details>
                <summary class="btn ghost">History (<?= count($history) ?>)</summary>
<?php foreach ($history as $entry): ?>
                <div class="hist"><b><?= e($entry['full_name']) ?></b> · <?= e($entry['changed_at']) ?><br><?= e($entry['field_name']) ?>: “<?= e($entry['old_value']) ?>” → “<?= e($entry['new_value']) ?>”</div>
<?php endforeach; ?>
            </details>
<?php endif; ?>
        </div>
<?php endforeach; ?>
<?php if (!$records): ?>
        <div class="card">No records yet.</div>
<?php endif; ?>
<?php
page_end();