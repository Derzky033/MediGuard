<?php
require_once 'includes/auth.php';require_once 'includes/layout.php';
require_role('doctor','nurse','records');
$role=$_SESSION['role'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();$a=$_POST['a']??'';
  if($role!=='records')forbid('patient registry change as '.$role);
  if($a==='register'){
    $n=trim($_POST['full_name']??'');$d=$_POST['dob']??'';$b=trim($_POST['blood_type']??'?');$doc=(int)($_POST['doctor_id']??0);
    if($n===''||!preg_match('/^\d{4}-\d\d-\d\d$/',$d)){flash('Enter a name and a valid birth date.',true);header('Location: patients.php');exit;}
    $no='P-'.date('Y').'-'.str_pad((string)($pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM patients')->fetchColumn()),4,'0',STR_PAD_LEFT); // patient identification number
    $pdo->prepare('INSERT INTO patients(patient_no,full_name,dob,blood_type,contact,address,doctor_id) VALUES(?,?,?,?,?,?,?)')
        ->execute([$no,$n,$d,substr($b,0,4),trim($_POST['contact']??''),trim($_POST['address']??''),$doc?:null]);
    $pid=(int)$pdo->lastInsertId();
    $un=trim($_POST['username']??'');$pw=$_POST['password']??'';
    if($un!==''){ // patient account management
      if(!preg_match('/^[a-z0-9_]{3,30}$/',$un)||strlen($pw)<8){flash("Patient $no registered, but the account needs a username (a-z, 0-9, _) and an 8+ character password.",true);header('Location: patients.php');exit;}
      $pdo->prepare("INSERT INTO users(username,full_name,password_hash,role,patient_id) VALUES(?,?,?,'patient',?)")->execute([$un,$n,password_hash($pw,PASSWORD_DEFAULT),$pid]);
      audit("Created patient account $un for $no");
    }
    audit("Registered patient $no");flash("Patient registered as $no.");header('Location: patients.php');exit;
  }
  if($a==='update'){
    $pdo->prepare('UPDATE patients SET contact=?,address=? WHERE id=?')->execute([trim($_POST['contact']),trim($_POST['address']),(int)$_POST['id']]);
    audit('Updated personal information of patient #'.(int)$_POST['id']);flash('Personal information updated.');header('Location: patients.php?id='.(int)$_POST['id']);exit;
  }
}
// ---- detail view ----
if(isset($_GET['id'])){
  $s=$pdo->prepare('SELECT p.*,u.full_name doc FROM patients p LEFT JOIN users u ON u.id=p.doctor_id WHERE p.id=?');$s->execute([(int)$_GET['id']]);$p=$s->fetch();
  if(!$p){http_response_code(404);exit('Patient not found.');}
  if($role==='doctor'&&!chart_ok($pdo,$p['id']))forbid('chart of unassigned patient '.$p['patient_no']);
  page_start($p['full_name']);
  echo '<p class="mono">'.e($p['patient_no']).' · born '.e($p['dob']).' · '.e($p['blood_type']).' · doctor: '.e($p['doc']??'unassigned').'</p>';
  if($role==='records'){
    audit('Viewed demographics of '.$p['patient_no'].' (clinical data restricted)');
    echo '<div class="lock">Clinical details are restricted for your role.</div><form class="card" method="post" data-validate>'.csrf_field().'<input type="hidden" name="a" value="update"><input type="hidden" name="id" value="'.$p['id'].'"><label>Contact<input name="contact" value="'.e($p['contact']).'"></label><label>Address<input name="address" value="'.e($p['address']).'"></label><button class="btn">Save personal information</button></form>';
  }else{
    audit('Viewed chart of '.$p['patient_no']);
    $s=$pdo->prepare('SELECT * FROM medical_records WHERE patient_id=? ORDER BY updated_at DESC');$s->execute([$p['id']]);
    foreach($s as $r)echo '<div class="card"><b>'.e($r['diagnosis']).'</b><br>'.e($r['treatment']).'</div>';
    echo '<a class="btn" href="records.php">Open records</a>';
  }
  echo ' <a class="btn ghost" href="patients.php">Back</a>';page_end();exit;
}
// ---- list ----
$q='%'.trim($_GET['q']??'').'%';
$sql='SELECT p.*,u.full_name doc FROM patients p LEFT JOIN users u ON u.id=p.doctor_id WHERE (p.full_name LIKE ? OR p.patient_no LIKE ?)';$par=[$q,$q];
if($role==='doctor'){$sql.=' AND p.doctor_id=?';$par[]=$_SESSION['uid'];}
$s=$pdo->prepare($sql.' ORDER BY p.id');$s->execute($par);$rows=$s->fetchAll();
page_start($role==='records'?'Patient registry':'Patients');
echo '<form class="row" method="get"><input name="q" placeholder="Search by name or patient ID" value="'.e(trim($_GET['q']??'')).'" style="max-width:320px"><button class="btn">Search</button></form>';
echo '<div class="card wrap"><table class="tbl"><thead><tr><th>ID</th><th>Name</th><th>Born</th><th>Blood</th><th>Doctor</th><th></th></tr></thead><tbody>';
foreach($rows as $i=>$p)echo '<tr style="--i:'.$i.'"><td class="mono">'.e($p['patient_no']).'</td><td>'.e($p['full_name']).'</td><td>'.e($p['dob']).'</td><td>'.e($p['blood_type']).'</td><td>'.e($p['doc']??'—').'</td><td><a class="btn ghost" href="patients.php?id='.$p['id'].'">Open</a></td></tr>';
if(!$rows)echo '<tr><td colspan="6">No patients match your search.</td></tr>';
echo '</tbody></table></div>';
if($role==='records'){
  $docs=$pdo->query("SELECT id,full_name FROM users WHERE role='doctor' AND is_active=1")->fetchAll();
  echo '<h3>Register patient</h3><form class="card" method="post" data-validate>'.csrf_field().'<input type="hidden" name="a" value="register"><div class="two"><label>Full name<input name="full_name" required></label><label>Date of birth<input name="dob" type="date" required></label><label>Blood type<input name="blood_type" maxlength="4"></label><label>Assigned doctor<select name="doctor_id"><option value="0">Unassigned</option>';
  foreach($docs as $d)echo '<option value="'.$d['id'].'">'.e($d['full_name']).'</option>';
  echo '</select></label><label>Contact<input name="contact"></label><label>Address<input name="address"></label><label>Portal username (optional)<input name="username" pattern="[a-z0-9_]{3,30}"></label><label>Portal password (8+ characters)<input name="password" type="password" minlength="8"></label></div><button class="btn">Register patient</button></form>';
}
page_end();
