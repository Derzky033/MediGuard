<?php
require_once __DIR__.'/../config/db.php';
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);
session_start();
const SESSION_TTL=600; // seconds of inactivity before automatic logout
const ROLES=['admin'=>'System Administrator','doctor'=>'Doctor','nurse'=>'Nurse','records'=>'Medical Records Officer','patient'=>'Patient'];

function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}           // output escaping
function audit($action,$sev='info',$uid=null,$uname=null){
  global $pdo;
  $pdo->prepare('INSERT INTO audit_logs(user_id,username,action,severity,ip) VALUES(?,?,?,?,?)')
      ->execute([$uid??($_SESSION['uid']??null),$uname??($_SESSION['username']??'anonymous'),$action,$sev,$_SERVER['REMOTE_ADDR']??null]);
}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function csrf_field(){return '<input type="hidden" name="csrf" value="'.csrf().'">';}
function csrf_check(){
  if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){audit('CSRF token mismatch','high');http_response_code(419);exit('Invalid request. Go back and reload the page.');}
}
function flash($m=null,$bad=false){ if($m!==null){$_SESSION['flash']=[$m,$bad];return;} $f=$_SESSION['flash']??null;unset($_SESSION['flash']);return $f; }
function require_login(){
  global $pdo;
  if(empty($_SESSION['uid'])){header('Location: index.php');exit;}
  if(time()-($_SESSION['last']??0)>SESSION_TTL){
    audit('Session expired');session_unset();session_destroy();session_start();flash('Session expired after inactivity.',true);header('Location: index.php');exit;}
  $s=$pdo->prepare('SELECT is_active FROM users WHERE id=?');$s->execute([$_SESSION['uid']]);
  if(!$s->fetchColumn()){session_unset();session_destroy();session_start();flash('Your account was deactivated.',true);header('Location: index.php');exit;}
  $_SESSION['last']=time();
}
function forbid($what){
  audit('UNAUTHORIZED: '.$what,'high');http_response_code(403);
  exit('<!doctype html><link rel="stylesheet" href="assets/style.css"><body class="center"><div class="card"><h2>Access denied</h2><p>This attempt was recorded in the audit log.</p><a href="dashboard.php">Back to dashboard</a></div>');
}
function require_role(...$roles){require_login();if(!in_array($_SESSION['role'],$roles,true))forbid(basename($_SERVER['SCRIPT_NAME']).' as '.$_SESSION['role']);}
// Can the signed-in user open the clinical chart of this patient (internal id)?
function chart_ok(PDO $pdo,int $pid):bool{
  $r=$_SESSION['role'];
  if($r==='nurse')return true;
  if($r==='patient')return (int)$_SESSION['patient_id']===$pid;
  if($r==='doctor'){$s=$pdo->prepare('SELECT 1 FROM patients WHERE id=? AND doctor_id=?');$s->execute([$pid,$_SESSION['uid']]);return (bool)$s->fetchColumn();}
  return false; // admin and records officer never see clinical data
}
