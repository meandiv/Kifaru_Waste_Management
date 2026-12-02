<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php'; require_role(['customer']);
$nonce=csp_nonce();$user=current_user();$error='';
$accountStmt=db()->prepare('SELECT account_id FROM account_users WHERE user_id=? ORDER BY id LIMIT 1');$accountStmt->execute([$user['id']]);$accountId=(int)$accountStmt->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$requestId=(int)($_POST['request_id']??0);$action=(string)($_POST['action']??'');
 try{
  $pdo=db();$pdo->beginTransaction();
  $check=$pdo->prepare('SELECT r.*,j.id job_id,j.slot_id,j.scheduled_at,j.status job_status FROM collection_requests r JOIN account_users au ON au.account_id=r.account_id LEFT JOIN collection_jobs j ON j.request_id=r.id AND j.status<>\'Cancelled\' WHERE r.id=? AND au.user_id=? FOR UPDATE');
  $check->execute([$requestId,$user['id']]);$request=$check->fetch();
  if(!$request)throw new RuntimeException('Request not found.');
  if($action==='accept'){
   if($request['status']!=='Awaiting customer')throw new RuntimeException('This request is not awaiting your confirmation.');
   $quote=$pdo->prepare("SELECT * FROM quotes WHERE request_id=? AND status='published' ORDER BY version DESC LIMIT 1 FOR UPDATE");$quote->execute([$requestId]);$quote=$quote->fetch();
   if(!$quote||strtotime($quote['valid_until'])<time())throw new RuntimeException('There is no current quote to accept.');
   $pdo->prepare("UPDATE quotes SET status='accepted',accepted_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$quote['id']]);
   confirm_collection_request($requestId,(int)$user['id'],'Quote version '.$quote['version'].' accepted by customer.');
   $pdo->commit();flash('success','Quote accepted. Your collection request is confirmed.');
  }elseif($action==='cancel'){
   if(!in_array($request['status'],['Pending review','Quoted','Awaiting customer','Confirmed'],true))throw new RuntimeException('This request cannot be cancelled.');
   if($request['status']==='Confirmed'){
    if(!$request['job_id']||!in_array($request['job_status'],['Scheduled','Assigned'],true))throw new RuntimeException('This job can no longer be cancelled from the portal.');
    $cutoff=(int)setting('cancellation_cutoff_hours','12');
    $deadline=strtotime($request['scheduled_at'].' -'.$cutoff.' hours');
    if($deadline===false||time()>=$deadline)throw new RuntimeException('The free cancellation deadline has passed. Contact Kifaru for help.');
    if($request['slot_id'])$pdo->prepare('UPDATE capacity_slots SET booked=IF(booked>0,booked-1,0) WHERE id=?')->execute([$request['slot_id']]);
    $pdo->prepare("UPDATE collection_jobs SET status='Cancelled' WHERE id=?")->execute([$request['job_id']]);
    $pdo->prepare("INSERT INTO status_history(entity_type,entity_id,old_status,new_status,actor_id,note) VALUES ('collection_job',? ,?,'Cancelled',?,'Customer cancellation')")->execute([$request['job_id'],$request['job_status'],$user['id']]);
   }
   $pdo->prepare("UPDATE collection_requests SET status='Cancelled' WHERE id=?")->execute([$requestId]);
   $pdo->prepare("INSERT INTO status_history(entity_type,entity_id,old_status,new_status,actor_id,note) VALUES ('collection_request',?,?,'Cancelled',?,'Customer cancellation')")->execute([$requestId,$request['status'],$user['id']]);
   audit_log('collection_request_cancelled','collection_request',$requestId,['status'=>$request['status']],['status'=>'Cancelled']);
   $pdo->commit();flash('success','Request cancelled.');
  }else throw new RuntimeException('Unknown request action.');
  redirect('customer/requests.php');
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$error=$e->getMessage();}
}
$stmt=db()->prepare(
 'SELECT r.*,s.name service_name,q.id quote_id,q.amount quote_amount,q.tax quote_tax,q.valid_until quote_valid_until,q.status quote_status,
  j.id job_id,j.job_number,j.status job_status,j.scheduled_at
  FROM collection_requests r JOIN account_users au ON au.account_id=r.account_id
  JOIN service_types s ON s.id=r.service_type_id
  LEFT JOIN quotes q ON q.id=(SELECT q2.id FROM quotes q2 WHERE q2.request_id=r.id ORDER BY q2.version DESC LIMIT 1)
  LEFT JOIN collection_jobs j ON j.request_id=r.id
  WHERE au.user_id=? ORDER BY r.created_at DESC'
);
$stmt->execute([$user['id']]);$rows=$stmt->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My requests | <?=e(APP_NAME)?></title><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"><script src="<?=e(BASE_URL)?>/assets/sweet-alert.js" defer></script></head><body><?php require dirname(__DIR__).'/includes/portal-shell.php'; ?><main class="app-main"><header class="app-topbar"><div><h1>My collection requests</h1><p>Review request status, accept current quotes and cancel eligible requests.</p></div><a class="button" href="<?=e(BASE_URL)?>/customer/request-new.php">New request</a></header>
<?php if($error):?><p class="alert error"><?=e($error)?></p><?php endif;if($m=flash('success')):?><p class="alert success"><?=e($m)?></p><?php endif?>
<?php if(!$rows):?><div class="empty-state">No requests yet. <a href="<?=e(BASE_URL)?>/customer/request-new.php">Start a collection request</a>.</div><?php else:?>
<?php foreach($rows as$r):?><article class="app-card" id="request-<?=(int)$r['id']?>"><div class="app-topbar"><div><h2><?=e($r['request_number'])?></h2><p><?=e($r['service_name'])?> · <?=e(format_date($r['preferred_date']))?> · <span class="status-pill"><?=e($r['status'])?></span></p></div><?php if($r['job_number']):?><a href="<?=e(BASE_URL)?>/customer/job.php?id=<?=(int)$r['job_id']?>">Track job <?=e($r['job_number'])?></a><?php endif?></div>
<?php if($r['quote_id']):?><p>Quote: <strong><?=e(format_money($r['quote_amount']))?></strong> plus tax <?=e(format_money($r['quote_tax']))?> · valid until <?=e(format_date($r['quote_valid_until'],'j M Y H:i'))?></p><?php endif?>
<div class="hero-actions"><?php if($r['status']==='Awaiting customer'&&$r['quote_status']==='published'&&strtotime($r['quote_valid_until'])>=time()):?><form method="post"><?=csrf_field()?><input type="hidden" name="request_id" value="<?=(int)$r['id']?>"><input type="hidden" name="action" value="accept"><button class="button" type="submit">Accept quote & confirm</button></form><?php endif?>
<?php if(in_array($r['status'],['Pending review','Quoted','Awaiting customer','Confirmed'],true)):?><form method="post" data-sweet-alert-confirm="Cancel this collection request? This cannot be undone." data-sweet-alert-title="Cancel request" data-sweet-alert-confirm-label="Cancel request"><input type="hidden" name="request_id" value="<?=(int)$r['id']?>"><?=csrf_field()?><input type="hidden" name="action" value="cancel"><button class="button secondary" type="submit">Cancel request</button></form><?php endif?></div>
</article><?php endforeach;endif?></main></div></body></html>
