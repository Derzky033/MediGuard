<?php
require_once 'includes/auth.php';require_once 'includes/layout.php';
require_role('doctor','nurse','patient');
$role=$_SESSION['role'];$uid=$_SESSION['uid'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();$a=$_POST['a']??'';
  if($a==='create'){
    if($role!=='doctor')forbid('create medical record as '.$role);
    $pid=(int)$_POST['patient_id'];if(!chart_ok($pdo,$pid))forbid("create record for unassigned patient #$pid");
    $dx=trim($_POST['diagnosis']??'');if($dx===''){flash('Diagnosis is required.',true);header('Location: records.php');exit;}
    $pdo->prepare('INSERT INTO medical_records(patient_id,diagnosis,treatment,attending_id) VALUES(?,?,?,?)')->execute([$pid,$dx,trim($_POST['treatment']),$uid]);
    $rid=(int)$pdo->lastInsertId();
    if(trim($_POST['medication']??'')!=='')$pdo->prepare('INSERT INTO prescriptions(record_id,medication,dosage,prescribed_by) VALUES(?,?,?,?)')->execute([$rid,trim($_POST['medication']),trim($_POST['dosage']),$uid]);
    audit("Created medical record #$rid");flash('Record created.');header('Location: records.php');exit;
  }
  $rid=(int)($_POST['record_id']??0);
  $s=$pdo->prepare('SELECT * FROM medical_records WHERE id=?');$s->execute([$rid]);$rec=$s->fetch();
  if(!$rec||!chart_ok($pdo,(int)$rec['patient_id']))forbid("modify record #$rid");
  if($a==='update'){
    if($role!=='doctor')forbid("edit diagnosis of record #$rid as $role"); // nurses cannot modify a doctor's diagnosis
    foreach(['diagnosis','treatment'] as $f){
      $new=trim($_POST[$f]??'');
      if($new!==''&&$new!==$rec[$f]){
        $pdo->prepare('INSERT INTO record_history(record_id,changed_by,field_name,old_value,new_value) VALUES(?,?,?,?,?)')->execute([$rid,$uid,$f,$rec[$f],$new]);
        $pdo->prepare("UPDATE medical_records SET $f=? WHERE id=?")->execute([$new,$rid]);
      }
    }
    if(trim($_POST['medication']??'')!==''){
      $pdo->prepare('INSERT INTO prescriptions(record_id,medication,dosage,prescribed_by) VALUES(?,?,?,?)')->execute([$rid,trim($_POST['medication']),trim($_POST['dosage']),$uid]);
      $pdo->prepare('INSERT INTO record_history(record_id,changed_by,field_name,old_value,new_value) VALUES(?,?,?,?,?)')->execute([$rid,$uid,'prescription',null,trim($_POST['medication'])]);
    }
    audit("Edited medical record #$rid");flash('Changes saved and added to the history.');
  }
  if($a==='note'){
    if($role!=='nurse')forbid("add nursing note as $role");
    $n=trim($_POST['note']??'');if($n!==''){
      $pdo->prepare('INSERT INTO record_notes(record_id,note,nurse_id) VALUES(?,?,?)')->execute([$rid,$n,$uid]);
      $pdo->prepare('INSERT INTO record_history(record_id,changed_by,field_name,old_value,new_value) VALUES(?,?,?,?,?)')->execute([$rid,$uid,'nursing note',null,$n]);
      audit("Added nursing note to record #$rid");flash('Nursing note added.');}
  }
  header('Location: records.php');exit;
}
$w=['doctor'=>'p.doctor_id=?','patient'=>'p.id=?','nurse'=>'?=?'][$role];
$par=['doctor'=>[$uid],'patient'=>[$_SESSION['patient_id']],'nurse'=>[1,1]][$role];
$s=$pdo->prepare("SELECT r.*,p.full_name,p.patient_no,u.full_name attending FROM medical_records r JOIN patients p ON p.id=r.patient_id LEFT JOIN users u ON u.id=r.attending_id WHERE $w ORDER BY r.updated_at DESC");
$s->execute($par);$recs=$s->fetchAll();
audit('Viewed medical records ('.count($recs).')');
page_start($role==='patient'?'My records':'Medical records');
echo '<p class="sub">'.($role==='nurse'?'Diagnoses are read-only for you. You may add nursing notes.':($role==='doctor'?'Only your assigned patients appear here.':'Only your own records are shown.')).'</p>';
if($role==='doctor'){
  $s=$pdo->prepare('SELECT id,full_name FROM patients WHERE doctor_id=?');$s->execute([$uid]);
  echo '<details class="card"><summary class="btn">Create record</summary><form method="post" data-validate>'.csrf_field().'<input type="hidden" name="a" value="create"><div class="two"><label>Patient<select name="patient_id">';
  foreach($s as $p)echo '<option value="'.$p['id'].'">'.e($p['full_name']).'</option>';
  echo '</select></label><label>Diagnosis<input name="diagnosis" required maxlength="255"></label><label>Treatment<input name="treatment"></label><label>Prescription<input name="medication"></label><label>Dosage<input name="dosage"></label></div><button class="btn">Create record</button></form></details>';
}
foreach($recs as $i=>$r){
  echo '<div class="card" style="--i:'.min($i,8).'"><div class="row"><div><b>'.e($r['diagnosis']).'</b> <span class="tag">'.e($r['patient_no']).'</span><div class="lbl">'.e($r['full_name']).' · attending '.e($r['attending']??'—').' · updated '.e($r['updated_at']).'</div></div></div><p><b>Treatment:</b> '.e($r['treatment']).'</p>';
  $x=$pdo->prepare('SELECT * FROM prescriptions WHERE record_id=?');$x->execute([$r['id']]);
  foreach($x as $m)echo '<div class="hist"><b>Rx</b> '.e($m['medication']).' · '.e($m['dosage']).'</div>';
  $x=$pdo->prepare('SELECT n.*,u.full_name FROM record_notes n LEFT JOIN users u ON u.id=n.nurse_id WHERE record_id=?');$x->execute([$r['id']]);
  foreach($x as $n)echo '<div class="hist"><b>Nursing note</b> '.e($n['full_name']).' · '.e($n['created_at']).'<br>'.e($n['note']).'</div>';
  if($role==='doctor')echo '<details><summary class="btn ghost">Edit</summary><form method="post" data-validate>'.csrf_field().'<input type="hidden" name="a" value="update"><input type="hidden" name="record_id" value="'.$r['id'].'"><div class="two"><label>Diagnosis<input name="diagnosis" value="'.e($r['diagnosis']).'" required></label><label>Treatment<input name="treatment" value="'.e($r['treatment']).'"></label><label>Add prescription<input name="medication"></label><label>Dosage<input name="dosage"></label></div><button class="btn">Save changes</button></form></details>';
  if($role==='nurse')echo '<details><summary class="btn ghost">Add nursing note</summary><form method="post" data-validate>'.csrf_field().'<input type="hidden" name="a" value="note"><input type="hidden" name="record_id" value="'.$r['id'].'"><label>Note<input name="note" required></label><button class="btn">Add note</button></form></details>';
  if($role!=='patient'){
    $x=$pdo->prepare('SELECT h.*,u.full_name FROM record_history h LEFT JOIN users u ON u.id=h.changed_by WHERE record_id=? ORDER BY h.id DESC');$x->execute([$r['id']]);$h=$x->fetchAll();
    echo '<details><summary class="btn ghost">History ('.count($h).')</summary>';
    foreach($h as $e)echo '<div class="hist"><b>'.e($e['full_name']).'</b> · '.e($e['changed_at']).'<br>'.e($e['field_name']).': “'.e($e['old_value']).'” → “'.e($e['new_value']).'”</div>';
    echo '</details>';
  }
  echo '</div>';
}
if(!$recs)echo '<div class="card">No records yet.</div>';
page_end();
