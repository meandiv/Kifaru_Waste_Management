<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';
require_role(['super_admin','operations','finance']);

$nonce=csp_nonce();
$role=current_user()['role'];
$operations=in_array($role,['super_admin','operations'],true);
$finance=in_array($role,['super_admin','finance'],true);
$today=date('Y-m-d');
$startValue=$_GET['start']??null;
$endValue=$_GET['end']??null;
$start=is_string($startValue)?$startValue:($startValue===null?date('Y-m-01'):'');
$end=is_string($endValue)?$endValue:($endValue===null?$today:'');
$validDate=static function(string $value):bool{
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))return false;
 $date=DateTime::createFromFormat('!Y-m-d',$value,new DateTimeZone(TIMEZONE_NAME));
 return $date!==false&&$date->format('Y-m-d')===$value;
};
$error='';
$reports=[];
$addReport=static function(string $title,array $rows)use(&$reports):void{$reports[]=['title'=>$title,'rows'=>$rows];};
$load=static function(string $sql,array $params):array{$stmt=db()->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();};
$cell=static function(mixed $value):string{$value=(string)$value;return preg_match('/^[\s]*[=+\-@]/u',$value)?"'".$value:$value;};

if(!$validDate($start)||!$validDate($end)||$start>$end){
 http_response_code(400);
 $error='Choose a valid date range with the start on or before the end.';
}else{
 if($operations){
  $rows=$load('SELECT status,COUNT(*) AS total FROM collection_requests WHERE created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY status ORDER BY status',[$start,$end]);
  $addReport('Requests by status',array_map(static fn($r)=>['label'=>$r['status'],'count'=>(int)$r['total'],'amount'=>null,'balance'=>null],$rows));
  $rows=$load('SELECT status,COUNT(*) AS total FROM collection_jobs WHERE scheduled_at>=? AND scheduled_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY status ORDER BY status',[$start,$end]);
  $addReport('Collections by job status',array_map(static fn($r)=>['label'=>$r['status'],'count'=>(int)$r['total'],'amount'=>null,'balance'=>null],$rows));
  $rows=$load("SELECT COALESCE(t.name,'Unassigned') AS label,COUNT(DISTINCT j.id) AS total FROM collection_jobs j LEFT JOIN job_assignments ja ON ja.job_id=j.id AND ja.ended_at IS NULL LEFT JOIN collection_teams t ON t.id=ja.team_id WHERE j.scheduled_at>=? AND j.scheduled_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY t.name ORDER BY t.name",[$start,$end]);
  $addReport('Collections by team',array_map(static fn($r)=>['label'=>$r['label'],'count'=>(int)$r['total'],'amount'=>null,'balance'=>null],$rows));
  $rows=$load('SELECT status,COUNT(*) AS total FROM support_tickets WHERE created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY status ORDER BY status',[$start,$end]);
  $addReport('Support tickets by status',array_map(static fn($r)=>['label'=>$r['status'],'count'=>(int)$r['total'],'amount'=>null,'balance'=>null],$rows));
 }
 if($finance){
  $rows=$load('SELECT status,COUNT(*) AS total,COALESCE(SUM(total),0) AS amount,COALESCE(SUM(balance),0) AS balance FROM invoices WHERE created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY status ORDER BY status',[$start,$end]);
  $addReport('Invoices by status',array_map(static fn($r)=>['label'=>$r['status'],'count'=>(int)$r['total'],'amount'=>(string)$r['amount'],'balance'=>(string)$r['balance']],$rows));
  $rows=$load("SELECT method,COUNT(*) AS total,COALESCE(SUM(amount),0) AS amount FROM payments WHERE status='Confirmed' AND paid_at>=? AND paid_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY method ORDER BY method",[$start,$end]);
  $addReport('Confirmed payments by method',array_map(static fn($r)=>['label'=>$r['method'],'count'=>(int)$r['total'],'amount'=>(string)$r['amount'],'balance'=>null],$rows));
  $rows=$load("SELECT CASE WHEN due_date>? THEN 'Not yet due' WHEN DATEDIFF(?,due_date)<=30 THEN '1-30 days' WHEN DATEDIFF(?,due_date)<=60 THEN '31-60 days' WHEN DATEDIFF(?,due_date)<=90 THEN '61-90 days' ELSE 'Over 90 days' END AS label,COUNT(*) AS total,COALESCE(SUM(balance),0) AS balance FROM invoices WHERE balance>0 AND status NOT IN ('Void','Draft') AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY label ORDER BY MIN(due_date)",[$end,$end,$end,$end,$end]);
  $addReport('Outstanding invoice ageing at period end',array_map(static fn($r)=>['label'=>$r['label'],'count'=>(int)$r['total'],'amount'=>null,'balance'=>(string)$r['balance']],$rows));
 }
}

if(!$error&&isset($_GET['export'])&&$_GET['export']==='csv'){
 header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="kifaru-report-'.$start.'-to-'.$end.'.csv"');
 $out=fopen('php://output','wb');
 fputcsv($out,['Report','Breakdown','Records','Amount (KES)','Balance (KES)']);
 foreach($reports as$report)foreach($report['rows'] as$row)fputcsv($out,array_map($cell,[$report['title'],$row['label'],$row['count'],$row['amount']??'',$row['balance']??'']));
 fclose($out);
 exit;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reports | <?=e(APP_NAME)?></title><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body><?php require dirname(__DIR__).'/includes/portal-shell.php'; ?><main class="app-main"><header class="app-topbar"><div><h1>Reports</h1><p>Live totals from the selected period. Financial data is limited to finance staff and super administrators.</p></div></header>
<?php if($error):?><p class="alert error" role="alert"><?=e($error)?></p><?php endif?>
<form class="app-card form-grid" method="get"><label class="field"><span>From</span><input type="date" name="start" value="<?=e($start)?>" required></label><label class="field"><span>To</span><input type="date" name="end" value="<?=e($end)?>" required></label><div class="hero-actions"><button class="button" type="submit">Apply date range</button><?php if(!$error):?><a class="button secondary" href="<?=e(BASE_URL)?>/admin/reports.php?start=<?=e(rawurlencode($start))?>&amp;end=<?=e(rawurlencode($end))?>&amp;export=csv">Download CSV</a><?php endif?></div></form>
<?php foreach($reports as$report):?><section class="app-card"><h2><?=e($report['title'])?></h2><?php if(!$report['rows']):?><div class="empty-state">No matching records for this period.</div><?php else:?><div class="table-wrap"><table class="data-table"><thead><tr><th>Breakdown</th><th>Records</th><th>Amount</th><th>Balance</th></tr></thead><tbody><?php foreach($report['rows'] as$row):?><tr><td><?=e($row['label'])?></td><td><?=e($row['count'])?></td><td><?=$row['amount']===null?'—':e(format_money($row['amount']))?></td><td><?=$row['balance']===null?'—':e(format_money($row['balance']))?></td></tr><?php endforeach?></tbody></table></div><?php endif?></section><?php endforeach?>
</main></div></body></html>
