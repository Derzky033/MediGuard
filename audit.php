<?php
require_once 'includes/auth.php';require_once 'includes/layout.php';
require_role('admin');
$f=$_GET['s']??'all';$sql='SELECT * FROM audit_logs';$par=[];
if(in_array($f,['info','warning','high'],true)){$sql.=' WHERE severity=?';$par[]=$f;}
$s=$pdo->prepare($sql.' ORDER BY id DESC LIMIT 200');$s->execute($par);
page_start('Audit log');
echo '<p class="sub">Append-only. Newest 200 events.</p><div class="row">';
foreach(['all'=>'All','info'=>'Routine','warning'=>'Suspicious','high'=>'High risk'] as $k=>$l)echo '<a class="btn '.($f===$k?'':'ghost').'" href="?s='.$k.'">'.$l.'</a>';
echo '</div><div class="card wrap"><table class="tbl"><thead><tr><th>Time</th><th>User</th><th>Event</th><th>IP</th><th>Level</th></tr></thead><tbody>';
foreach($s as $i=>$x)echo '<tr style="--i:'.min($i,12).'"><td class="mono">'.e($x['created_at']).'</td><td>'.e($x['username']).'</td><td>'.e($x['action']).'</td><td class="mono">'.e($x['ip']).'</td><td><span class="tag '.($x['severity']==='high'?'high':($x['severity']==='warning'?'med':'')).'">'.e($x['severity']).'</span></td></tr>';
echo '</tbody></table></div>';page_end();
