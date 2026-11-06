<?php
require_once 'includes/auth.php';
if(!empty($_SESSION['uid'])){header('Location: dashboard.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $un=trim($_POST['username']??'');$pw=$_POST['password']??'';
  $s=$pdo->prepare('SELECT * FROM users WHERE username=?');$s->execute([$un]);$u=$s->fetch();
  if(!$u){audit('Login attempt for unknown user "'.substr($un,0,30).'"','warning',null,'anonymous');$err='Wrong username or password.';}
  elseif(!$u['is_active']){audit('Blocked login: account deactivated','high',$u['id'],$u['username']);$err='This account is deactivated. Contact an administrator.';}
  elseif(!password_verify($pw,$u['password_hash'])){
    $n=$u['failed_attempts']+1;
    if($n>=3){$pdo->prepare('UPDATE users SET failed_attempts=?,is_active=0,locked_at=NOW() WHERE id=?')->execute([$n,$u['id']]);audit('Account locked after 3 failed logins','high',$u['id'],$u['username']);$err='Account locked after 3 failed attempts.';}
    else{$pdo->prepare('UPDATE users SET failed_attempts=? WHERE id=?')->execute([$n,$u['id']]);audit("Failed login ($n/3)",'warning',$u['id'],$u['username']);$err='Wrong username or password. '.(3-$n).' attempt(s) left.';}
  }else{
    session_regenerate_id(true);
    $_SESSION=['uid'=>$u['id'],'username'=>$u['username'],'name'=>$u['full_name'],'role'=>$u['role'],'patient_id'=>$u['patient_id'],'last'=>time()];
    $pdo->prepare('UPDATE users SET failed_attempts=0,last_login=NOW() WHERE id=?')->execute([$u['id']]);
    audit('Login success');header('Location: dashboard.php');exit;
  }
}
if($f=flash())$err=$f[0];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · MediGuard</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login"><section class="hero"><div class="shield">🛡️</div><h1>MediGuard</h1>
<svg class="ecg" viewBox="0 0 400 80"><path d="M0 40H60L70 40 78 10 90 70 100 40H160L168 33 176 40H260L270 40 278 10 290 70 300 40H400"/></svg>
<p>Patient records, protected by role. Every view, change and failed attempt is written to the audit trail.</p><p class="mono">Fictional patients only</p></section>
<form class="pane" method="post" data-validate autocomplete="off"><h2>Sign in</h2>
<div class="lbl">Demo password for all accounts: <span class="mono">demo123</span></div>
<div class="chips"><?php foreach(['admin'=>'Admin','drsantos'=>'Doctor','nurse'=>'Nurse','records'=>'Records officer','juan'=>'Patient','oldstaff'=>'Deactivated'] as $k=>$l)echo '<button type="button" class="chip" data-fill="'.$k.'">'.$l.'</button>';?></div>
<?=csrf_field()?><label>Username<input name="username" required maxlength="30"></label>
<label>Password<input name="password" type="password" required></label>
<div class="err" role="alert"><?=e($err)?></div><button class="btn" type="submit">Sign in</button></form>
<script src="assets/app.js"></script></body></html>
