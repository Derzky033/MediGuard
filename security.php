<?php
require_once 'includes/auth.php';require_once 'includes/layout.php';
require_role('admin');
$c=fn($w)=>(int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE $w")->fetchColumn();
$rows=[['Failed logins (24h)',$c("(action LIKE 'Failed login%' OR action LIKE 'Login attempt%') AND created_at>NOW()-INTERVAL 1 DAY")],
 ['Unauthorized access attempts',$c("action LIKE 'UNAUTHORIZED%'")],['Accounts locked',$c("action LIKE 'Account locked%'")],
 ['Medical record changes',(int)$pdo->query('SELECT COUNT(*) FROM record_history')->fetchColumn()],['Record accesses',$c("action LIKE 'Viewed %'")]];
$max=max(1,...array_column($rows,1));
page_start('Security monitor');
echo '<p class="sub">Live counts from the audit trail.</p><div class="card bars">';
foreach($rows as [$l,$n])echo '<div><span class="bl">'.e($l).'</span><b data-w="'.round($n/$max*100).'"></b><span class="mono">'.$n.'</span></div>';
echo '</div><h3>Repeated failed logins</h3><div class="card wrap"><table class="tbl"><thead><tr><th>User</th><th>Attempts</th><th>Last seen</th></tr></thead><tbody>';
foreach($pdo->query("SELECT username,COUNT(*) n,MAX(created_at) t FROM audit_logs WHERE action LIKE 'Failed login%' OR action LIKE 'Login attempt%' OR action LIKE 'Account locked%' GROUP BY username HAVING n>=2 ORDER BY n DESC") as $r)echo '<tr><td>'.e($r['username']).'</td><td>'.$r['n'].'</td><td class="mono">'.e($r['t']).'</td></tr>';
echo '</tbody></table></div><h3>Security activity report</h3><div class="card" id="report"><b>Generated '.date('Y-m-d H:i').'</b><p>'.$c('1=1').' events recorded, '.$c("severity='high'").' high-risk, '.$c("severity='warning'").' suspicious. '.(int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_active=0')->fetchColumn().' account(s) deactivated.</p><button class="btn" data-print>Print or save as PDF</button></div>';
audit('Opened security monitor');page_end();
