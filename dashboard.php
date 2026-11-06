<?php
require_once 'includes/auth.php';require_once 'includes/layout.php';require_login();
$r=$_SESSION['role'];
function q($sql,$p=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($p);return (int)$s->fetchColumn();}
$mine=q('SELECT COUNT(*) FROM audit_logs WHERE user_id=?',[$_SESSION['uid']]);
$st=[];
if($r==='admin'){$st=[['accounts',q('SELECT COUNT(*) FROM users')],['deactivated',q('SELECT COUNT(*) FROM users WHERE is_active=0')],['high-risk events',q("SELECT COUNT(*) FROM audit_logs WHERE severity='high'")]];}
elseif($r==='patient'){$st=[['of your records',q('SELECT COUNT(*) FROM medical_records WHERE patient_id=?',[$_SESSION['patient_id']])],['your logged actions',$mine]];}
elseif($r==='records'){$st=[['registered patients',q('SELECT COUNT(*) FROM patients')],['your logged actions',$mine]];}
elseif($r==='doctor'){$st=[['patients in your care',q('SELECT COUNT(*) FROM patients WHERE doctor_id=?',[$_SESSION['uid']])],['records on file',q('SELECT COUNT(*) FROM medical_records m JOIN patients p ON p.id=m.patient_id WHERE p.doctor_id=?',[$_SESSION['uid']])],['your logged actions',$mine]];}
else{$st=[['patients',q('SELECT COUNT(*) FROM patients')],['records on file',q('SELECT COUNT(*) FROM medical_records')],['your logged actions',$mine]];}
$blurb=['admin'=>'Manage accounts and watch the audit trail. Medical charts stay closed to you.','doctor'=>'You can view and update charts of patients assigned to you.','nurse'=>'You can read charts and add nursing notes. Diagnoses are read-only for you.','records'=>'Register patients and keep administrative data. Diagnoses are hidden from you.','patient'=>'You can see your own records, and nobody else’s.'][$r];
page_start('Good day, '.explode(' ',$_SESSION['name'])[0]);
echo '<p class="sub">'.e($blurb).'</p><div class="grid">';
foreach($st as $i=>[$l,$n])echo '<div class="card" style="--i:'.$i.'"><div class="big" data-c="'.$n.'">0</div><div class="lbl">'.e($l).'</div></div>';
echo '</div>';page_end();
