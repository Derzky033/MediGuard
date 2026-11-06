<?php
function page_start($title){
  $nav=['admin'=>[['dashboard.php','Overview'],['users.php','Users'],['audit.php','Audit log'],['security.php','Security']],
   'doctor'=>[['dashboard.php','Overview'],['patients.php','My patients'],['records.php','Records']],
   'nurse'=>[['dashboard.php','Overview'],['patients.php','Patients'],['records.php','Records']],
   'records'=>[['dashboard.php','Overview'],['patients.php','Patient registry']],
   'patient'=>[['dashboard.php','Overview'],['records.php','My records']]][$_SESSION['role']];
  $cur=basename($_SERVER['SCRIPT_NAME']);
  echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' · MediGuard</title><link rel="stylesheet" href="assets/style.css"></head><body><div class="shell"><aside><div class="brand">🛡️ MediGuard</div>';
  foreach($nav as [$u,$l])echo '<a class="nav'.($cur===$u?' on':'').'" href="'.$u.'">'.e($l).'</a>';
  echo '</aside><main><div class="top"><div><b>'.e($_SESSION['name']).'</b> <span class="tag">'.e(ROLES[$_SESSION['role']]).'</span></div><div class="sess"><div class="mono" id="st" data-ttl="'.(SESSION_TTL-(time()-$_SESSION['last'])).'"></div><div class="bar"><i id="sb"></i></div></div><a class="btn ghost" href="logout.php">Sign out</a></div>';
  if($f=flash())echo '<div class="msg'.($f[1]?' bad':'').'">'.e($f[0]).'</div>';
  echo '<h2>'.e($title).'</h2>';
}
function page_end(){echo '</main></div><script src="assets/app.js"></script></body></html>';}
