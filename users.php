<?php
require_once 'includes/auth.php';require_once 'includes/layout.php';
require_role('admin');
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();$a=$_POST['a']??'';
  if($a==='toggle'){
    $id=(int)$_POST['id'];
    if($id===(int)$_SESSION['uid']){flash('You can’t deactivate your own account.',true);}
    else{$pdo->prepare('UPDATE users SET is_active=1-is_active,failed_attempts=0,locked_at=NULL WHERE id=?')->execute([$id]);audit("Toggled account status of user #$id",'warning');flash('Account status changed.');}
  }
  if($a==='create'){
    $un=trim($_POST['username']??'');$role=$_POST['role']??'';$pw=$_POST['password']??'';
    if(!preg_match('/^[a-z0-9_]{3,30}$/',$un)||!isset(ROLES[$role])||strlen($pw)<8||trim($_POST['full_name']??'')===''){flash('Check the username (a-z, 0-9, _), role, full name and an 8+ character password.',true);}
    else try{
      $pdo->prepare('INSERT INTO users(username,full_name,password_hash,role,patient_id) VALUES(?,?,?,?,?)')->execute([$un,trim($_POST['full_name']),password_hash($pw,PASSWORD_DEFAULT),$role,$role==='patient'?((int)$_POST['patient_id']?:null):null]);
      audit("Created $role account $un");flash('Account created.');
    }catch(PDOException $e){flash('That username already exists.',true);}
  }
  header('Location: users.php');exit;
}
$users=$pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
$pts=$pdo->query('SELECT id,full_name,patient_no FROM patients')->fetchAll();
page_start('Users');
echo '<p class="sub">Passwords are stored as bcrypt hashes only.</p><div class="card wrap"><table class="tbl"><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Failed</th><th>Last login</th><th></th></tr></thead><tbody>';
foreach($users as $i=>$u)echo '<tr style="--i:'.min($i,12).'"><td>'.e($u['full_name']).'<div class="lbl mono">'.e($u['username']).'</div></td><td>'.e(ROLES[$u['role']]).'</td><td><span class="tag '.($u['is_active']?'':'high').'">'.($u['is_active']?'Active':'Deactivated').'</span></td><td>'.$u['failed_attempts'].'</td><td>'.e($u['last_login']??'never').'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="a" value="toggle"><input type="hidden" name="id" value="'.$u['id'].'"><button class="btn '.($u['is_active']?'red':'').'">'.($u['is_active']?'Deactivate':'Activate').'</button></form></td></tr>';
echo '</tbody></table></div><h3>Create account</h3><form class="card" method="post" data-validate>'.csrf_field().'<input type="hidden" name="a" value="create"><div class="two"><label>Full name<input name="full_name" required></label><label>Username<input name="username" required pattern="[a-z0-9_]{3,30}"></label><label>Role<select name="role">';
foreach(ROLES as $k=>$v)echo '<option value="'.$k.'">'.e($v).'</option>';
echo '</select></label><label>Password (8+ characters)<input name="password" type="password" required minlength="8"></label><label>Linked patient (patient role only)<select name="patient_id"><option value="0">None</option>';
foreach($pts as $p)echo '<option value="'.$p['id'].'">'.e($p['patient_no'].' '.$p['full_name']).'</option>';
echo '</select></label></div><button class="btn">Create account</button></form>';page_end();
