<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php'; require_role(['super_admin','operations','finance']);
$nonce=csp_nonce();$role=current_user()['role'];
$statuses=['Pending review','Quoted','Awaiting customer','Confirmed','Rejected','Cancelled','Expired'];
$status=trim((string)($_GET['status']??''));if(!in_array($status,$statuses,true))$status='';
$sql="SELECT r.id,r.request_number,r.status,r.preferred_date,a.name account_name,p.name property_name,s.name service_name,
  (SELECT COUNT(*) FROM users u JOIN account_users au ON au.user_id=u.id WHERE au.account_id=a.id AND u.phone_verified_at IS NOT NULL AND u.status='active') verified_contacts
  FROM collection_requests r JOIN accounts a ON a.id=r.account_id JOIN properties p ON p.id=r.property_id
  JOIN service_types s ON s.id=r.service_type_id";
$params=[];if($status!==''){$sql.=' WHERE r.status=?';$params[]=$status;}
$sql.=' ORDER BY r.created_at DESC';
$stmt=db()->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Collection requests | <?=e(APP_NAME)?></title><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body><?php require dirname(__DIR__).'/includes/portal-shell.php'; ?><main class="app-main"><header class="app-topbar"><div><h1>Collection requests</h1><p>Review requests, prepare quotes and confirm a booking after customer verification.</p></div><a class="button secondary" href="<?=e(BASE_URL)?>/admin/index.php">Dashboard</a></header>
<form class="app-card filter-form" method="get"><label class="field"><span>Request status</span><select name="status"><option value="">All requests</option><?php foreach($statuses as$s):?><option value="<?=e($s)?>" <?=$status===$s?'selected':''?>><?=e($s)?></option><?php endforeach?></select></label><button class="button" type="submit">Filter requests</button><?php if($status!==''):?><a class="button secondary" href="<?=e(BASE_URL)?>/admin/requests.php">Clear</a><?php endif?></form>
<div class="table-wrap app-card"><table class="data-table"><thead><tr><th>Reference</th><th>Account & property</th><th>Service</th><th>Preferred date</th><th>Phone</th><th>Status</th><th></th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="7"><div class="empty-state">No collection requests have been submitted.</div></td></tr><?php endif;foreach($rows as $row):?><tr><td><strong><?=e($row['request_number'])?></strong></td><td><?=e($row['account_name'])?><br><small><?=e($row['property_name'])?></small></td><td><?=e($row['service_name'])?></td><td><?=e(format_date($row['preferred_date']))?></td><td><?=$row['verified_contacts']?'<span class="status-pill">Verified</span>':'<span class="status-pill">Call to verify</span>'?></td><td><span class="status-pill"><?=e($row['status'])?></span></td><td><a class="button secondary" href="<?=e(BASE_URL)?>/admin/request.php?id=<?=(int)$row['id']?>">Review</a></td></tr><?php endforeach?>
</tbody></table></div></main></div></body></html>
