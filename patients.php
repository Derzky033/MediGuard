<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_role('doctor', 'nurse', 'records');

$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['a'] ?? '';

    if ($role !== 'records') {
        forbid('patient registry change as ' . $role);
    }

    if ($action === 'register') {
        $name = trim($_POST['full_name'] ?? '');
        $birthDate = $_POST['dob'] ?? '';
        $bloodType = trim($_POST['blood_type'] ?? '?');
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);

        if ($name === '' || !preg_match('/^\d{4}-\d\d-\d\d$/', $birthDate)) {
            flash('Enter a name and a valid birth date.', true);
            header('Location: patients.php');
            exit;
        }

        $nextId = $pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM patients')->fetchColumn();
        $patientNumber = 'P-' . date('Y') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

        $pdo->prepare('INSERT INTO patients(patient_no,full_name,dob,blood_type,contact,address,doctor_id) VALUES(?,?,?,?,?,?,?)')
            ->execute([
                $patientNumber,
                $name,
                $birthDate,
                substr($bloodType, 0, 4),
                trim($_POST['contact'] ?? ''),
                trim($_POST['address'] ?? ''),
                $doctorId ?: null,
            ]);
        $patientId = (int) $pdo->lastInsertId();

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username !== '') {
            if (!preg_match('/^[a-z0-9_]{3,30}$/', $username) || strlen($password) < 8) {
                flash("Patient $patientNumber registered, but the account needs a username (a-z, 0-9, _) and an 8+ character password.", true);
                header('Location: patients.php');
                exit;
            }

            $pdo->prepare("INSERT INTO users(username,full_name,password_hash,role,patient_id) VALUES(?,?,?,'patient',?)")
                ->execute([$username, $name, password_hash($password, PASSWORD_DEFAULT), $patientId]);
            audit("Created patient account $username for $patientNumber");
        }

        audit("Registered patient $patientNumber");
        flash("Patient registered as $patientNumber.");
        header('Location: patients.php');
        exit;
    }

    if ($action === 'update') {
        $pdo->prepare('UPDATE patients SET contact=?,address=? WHERE id=?')
            ->execute([trim($_POST['contact']), trim($_POST['address']), (int) $_POST['id']]);
        audit('Updated personal information of patient #' . (int) $_POST['id']);
        flash('Personal information updated.');
        header('Location: patients.php?id=' . (int) $_POST['id']);
        exit;
    }
}

if (isset($_GET['id'])) {
    $statement = $pdo->prepare('SELECT p.*,u.full_name doc FROM patients p LEFT JOIN users u ON u.id=p.doctor_id WHERE p.id=?');
    $statement->execute([(int) $_GET['id']]);
    $patient = $statement->fetch();

    if (!$patient) {
        http_response_code(404);
        exit('Patient not found.');
    }

    if ($role === 'doctor' && !chart_ok($pdo, $patient['id'])) {
        forbid('chart of unassigned patient ' . $patient['patient_no']);
    }

    $records = [];

    if ($role === 'records') {
        audit('Viewed demographics of ' . $patient['patient_no'] . ' (clinical data restricted)');
    } else {
        audit('Viewed chart of ' . $patient['patient_no']);
        $statement = $pdo->prepare('SELECT * FROM medical_records WHERE patient_id=? ORDER BY updated_at DESC');
        $statement->execute([$patient['id']]);
        $records = $statement->fetchAll();
    }

    page_start($patient['full_name']);
    ?>
        <p class="mono"><?= e($patient['patient_no']) ?> · born <?= e($patient['dob']) ?> · <?= e($patient['blood_type']) ?> · doctor: <?= e($patient['doc'] ?? 'unassigned') ?></p>
<?php if ($role === 'records'): ?>
        <div class="lock">Clinical details are restricted for your role.</div>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="update">
            <input type="hidden" name="id" value="<?= $patient['id'] ?>">
            <label>Contact<input name="contact" value="<?= e($patient['contact']) ?>"></label>
            <label>Address<input name="address" value="<?= e($patient['address']) ?>"></label>
            <button class="btn">Save personal information</button>
        </form>
<?php else: ?>
<?php foreach ($records as $record): ?>
        <div class="card"><b><?= e($record['diagnosis']) ?></b><br><?= e($record['treatment']) ?></div>
<?php endforeach; ?>
        <a class="btn" href="records.php">Open records</a>
<?php endif; ?>
        <a class="btn ghost" href="patients.php">Back</a>
<?php
    page_end();
    exit;
}

$search = '%' . trim($_GET['q'] ?? '') . '%';
$sql = 'SELECT p.*,u.full_name doc FROM patients p LEFT JOIN users u ON u.id=p.doctor_id WHERE (p.full_name LIKE ? OR p.patient_no LIKE ?)';
$params = [$search, $search];

if ($role === 'doctor') {
    $sql .= ' AND p.doctor_id=?';
    $params[] = $_SESSION['uid'];
}

$statement = $pdo->prepare($sql . ' ORDER BY p.id');
$statement->execute($params);
$patients = $statement->fetchAll();

page_start($role === 'records' ? 'Patient registry' : 'Patients');
?>
        <form class="row" method="get">
            <input name="q" placeholder="Search by name or patient ID" value="<?= e(trim($_GET['q'] ?? '')) ?>" style="max-width:320px">
            <button class="btn">Search</button>
        </form>
        <div class="card wrap">
            <table class="tbl">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Born</th><th>Blood</th><th>Doctor</th><th></th></tr>
                </thead>
                <tbody>
<?php foreach ($patients as $index => $patient): ?>
                    <tr style="--i:<?= $index ?>">
                        <td class="mono"><?= e($patient['patient_no']) ?></td>
                        <td><?= e($patient['full_name']) ?></td>
                        <td><?= e($patient['dob']) ?></td>
                        <td><?= e($patient['blood_type']) ?></td>
                        <td><?= e($patient['doc'] ?? '—') ?></td>
                        <td><a class="btn ghost" href="patients.php?id=<?= $patient['id'] ?>">Open</a></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$patients): ?>
                    <tr><td colspan="6">No patients match your search.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
<?php if ($role === 'records'): ?>
<?php $doctors = $pdo->query("SELECT id,full_name FROM users WHERE role='doctor' AND is_active=1")->fetchAll(); ?>
        <h3>Register patient</h3>
        <form class="card" method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="register">
            <div class="two">
                <label>Full name<input name="full_name" required></label>
                <label>Date of birth<input name="dob" type="date" required></label>
                <label>Blood type<input name="blood_type" maxlength="4"></label>
                <label>Assigned doctor
                    <select name="doctor_id">
                        <option value="0">Unassigned</option>
<?php foreach ($doctors as $doctor): ?>
                        <option value="<?= $doctor['id'] ?>"><?= e($doctor['full_name']) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label>Contact<input name="contact"></label>
                <label>Address<input name="address"></label>
                <label>Portal username (optional)<input name="username" pattern="[a-z0-9_]{3,30}"></label>
                <label>Portal password (8+ characters)<input name="password" type="password" minlength="8"></label>
            </div>
            <button class="btn">Register patient</button>
        </form>
<?php endif; ?>
<?php
page_end();