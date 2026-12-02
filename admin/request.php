<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php'; require_role(['super_admin','operations']);
$nonce=csp_nonce();$id=(int)($_GET['id']??0);$error='';
$load=function()use($id){$s=db()->prepare('SELECT r.*,a.name account_name,a.account_number,p.name property_name,p.county_id,p.estate_id,p.landmark,p.access_instructions,s.name service_name,s.waste_types,w.name window_name FROM collection_requests r JOIN accounts a ON a.id=r.account_id JOIN properties p ON p.id=r.property_id JOIN service_types s ON s.id=r.service_type_id LEFT JOIN time_windows w ON w.id=r.window_id WHERE r.id=?');$s->execute([$id]);return $s->fetch();};
$request=$load();if(!$request){http_response_code(404);exit('Request not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$action=(string)($_POST['action']??'');
 try{
  if($action==='quote'){
   if(!in_array($request['status'],['Pending review','Quoted','Awaiting customer'],true))throw new RuntimeException('This request can no longer be quoted.');
   $amount=money_minor_units((string)($_POST['amount']??''));if($amount===null||$amount<1)throw new RuntimeException('Enter a quote amount greater than zero.');
   $vatEnabled=setting('vat_enabled','0')==='1';$rate=money_minor_units(setting('vat_rate','16'))??0;$tax=$vatEnabled?(int)floor(($amount*$rate+5000)/10000):0;
   $pdo=db();$pdo->beginTransaction();try{
    $versionStmt=$pdo->prepare('SELECT COALESCE(MAX(version),0)+1 FROM quotes WHERE request_id=?');$versionStmt->execute([$id]);$version=(int)$versionStmt->fetchColumn();
    $days=max(1,(int)setting('quote_valid_days','7'));$validUntil=(new DateTime("+$days days"))->format('Y-m-d H:i:s');
    $pdo->prepare('INSERT INTO quotes(request_id,version,amount,tax,valid_until,status) VALUES (?,?,?,?,?,\'published\')')->execute([$id,$version,minor_units_money($amount),minor_units_money($tax),$validUntil]);
    $old=$request['status'];$pdo->prepare('UPDATE collection_requests SET status=\'Awaiting customer\' WHERE id=?')->execute([$id]);
    $pdo->prepare("INSERT INTO status_history(entity_type,entity_id,old_status,new_status,actor_id,note) VALUES ('collection_request',?,?,?,?,?)")->execute([$id,$old,'Awaiting customer',current_user()['id'],'Quote sent to customer']);
    $n=$pdo->prepare('SELECT user_id FROM account_users WHERE account_id=?');$n->execute([$request['account_id']]);foreach($n->fetchAll(PDO::FETCH_COLUMN) as $uid)create_notification((int)$uid,'quote_published','A quote is ready for your review.','customer/requests.php');
    audit_log('quote_published','collection_request',$id,null,['version'=>$version,'amount'=>minor_units_money($amount),'tax'=>minor_units_money($tax)]);$pdo->commit();
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   flash('success','Quote published. The customer can review and accept it in their account.');
  }elseif($action==='confirm_phone'){
   if($request['status']!=='Awaiting customer')throw new RuntimeException('Only a request awaiting customer confirmation can be confirmed.');
   $note=trim((string)($_POST['note']??''));if(strlen($note)<5)throw new RuntimeException('Record the customer’s phone instruction.');
   $pdo=db();$pdo->beginTransaction();try{
    $pdo->prepare("UPDATE quotes SET status='accepted',accepted_at=CURRENT_TIMESTAMP WHERE request_id=? AND status='published' ORDER BY version DESC LIMIT 1")->execute([$id]);
    $jobId=confirm_collection_request($id,(int)current_user()['id'],'Customer confirmed by phone: '.$note);
    $accountUsers=$pdo->prepare('SELECT user_id FROM account_users WHERE account_id=?');$accountUsers->execute([$request['account_id']]);
    foreach($accountUsers->fetchAll(PDO::FETCH_COLUMN) as $uid)$pdo->prepare('INSERT INTO call_log(account_id,user_id,caller_id,outcome) VALUES (?,?,?,?)')->execute([$request['account_id'],$uid,current_user()['id'],$note]);
    $pdo->commit();
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $jobLookup=$pdo->prepare('SELECT job_number FROM collection_jobs WHERE id=?');$jobLookup->execute([$jobId]);
   flash('success','Request confirmed and job created: '.$jobLookup->fetchColumn());
  }elseif($action==='reject'){
   $reason=trim((string)($_POST['reason']??''));if(strlen($reason)<5)throw new RuntimeException('A rejection reason is required.');
   if(!in_array($request['status'],['Pending review','Quoted','Awaiting customer'],true))throw new RuntimeException('This request cannot be rejected in its current state.');
   db()->beginTransaction();try{$db=db();$db->prepare("UPDATE collection_requests SET status='Rejected' WHERE id=?")->execute([$id]);$db->prepare("INSERT INTO status_history(entity_type,entity_id,old_status,new_status,actor_id,note) VALUES ('collection_request',?,?,?,?,?)")->execute([$id,$request['status'],'Rejected',current_user()['id'],$reason]);audit_log('collection_request_rejected','collection_request',$id,['status'=>$request['status']],['status'=>'Rejected','reason'=>$reason]);$n=$db->prepare('SELECT user_id FROM account_users WHERE account_id=?');$n->execute([$request['account_id']]);foreach($n->fetchAll(PDO::FETCH_COLUMN) as $uid)create_notification((int)$uid,'request_rejected','Your request was reviewed. Please see the portal for an update.','customer/requests.php');$db->commit();}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
   flash('success','Request rejected with a recorded reason.');
  }else throw new RuntimeException('Unknown request action.');
  redirect('admin/request.php?id='.$id);
 }catch(Throwable $e){$error=$e->getMessage();}
}
$request=$load();$quotes=db()->prepare('SELECT * FROM quotes WHERE request_id=? ORDER BY version DESC');$quotes->execute([$id]);$quotes=$quotes->fetchAll();
$history=db()->prepare("SELECT h.*,u.full_name FROM status_history h LEFT JOIN users u ON u.id=h.actor_id WHERE h.entity_type='collection_request' AND h.entity_id=? ORDER BY h.created_at DESC");$history->execute([$id]);$history=$history->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($request['request_number'])?> | <?=e(APP_NAME)?></title><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"><script src="<?=e(BASE_URL)?>/assets/sweet-alert.js" defer></script></head><body><?php require dirname(__DIR__).'/includes/portal-shell.php'; ?><main class="app-main"><header class="app-topbar"><div><h1><?=e($request['request_number'])?></h1><p><?=e($request['account_name'])?> · <?=e($request['property_name'])?> · <span class="status-pill"><?=e($request['status'])?></span></p></div><a class="button secondary" href="<?=e(BASE_URL)?>/admin/requests.php">All requests</a></header>
<?php if($error):?><p class="alert error"><?=e($error)?></p><?php endif;if($m=flash('success')):?><p class="alert success"><?=e($m)?></p><?php endif?>
<section class="app-card"><h2>Request details</h2><div class="form-grid"><p><strong>Service:</strong> <?=e($request['service_name'])?></p><p><strong>Waste:</strong> <?=e($request['waste_type'])?> · <?=e($request['approximate_quantity']??'Quantity not provided')?></p><p><strong>Date and window:</strong> <?=e(format_date($request['preferred_date']))?> · <?=e($request['window_name']??'No window selected')?></p><p><strong>Account:</strong> <?=e($request['account_number'])?> — <?=e($request['account_name'])?></p><p><strong>Landmark:</strong> <?=e($request['landmark'])?></p><p><strong>Access notes:</strong> <?=e($request['access_instructions']?:'None provided')?></p></div><p><?=e($request['notes']?:'No additional request notes.')?></p></section>
<section class="app-card"><h2>Quotes</h2><?php if(!$quotes):?><div class="empty-state">No quote has been prepared.</div><?php else:?><div class="table-wrap"><table class="data-table"><thead><tr><th>Version</th><th>Amount</th><th>Tax</th><th>Valid until</th><th>Status</th></tr></thead><tbody><?php foreach($quotes as$q):?><tr><td><?=e($q['version'])?></td><td><?=e(format_money($q['amount']))?></td><td><?=e(format_money($q['tax']))?></td><td><?=e(format_date($q['valid_until'],'j M Y H:i'))?></td><td><?=e($q['status'])?></td></tr><?php endforeach?></tbody></table></div><?php endif?></section>
<?php if(in_array($request['status'],['Pending review','Quoted','Awaiting customer'],true)):?>
<section class="app-card"><h2>Publish a quote</h2><p>Pricing is entered by operations. VAT is calculated using the current system setting.</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="quote"><label class="field"><span>Quote amount (KES)</span><input name="amount" type="number" step=".01" min=".01" required></label><button class="button" type="submit">Publish quote</button></form></section>
<section class="app-card"><h2>Other actions</h2><form method="post" data-sweet-alert-confirm="Confirm the customer's request and book the collection?" data-sweet-alert-title="Confirm collection"><input type="hidden" name="action" value="confirm_phone"><?=csrf_field()?><label class="field"><span>Customer instruction recorded by phone</span><input name="note" minlength="5" required></label><button class="button green" type="submit">Confirm by phone and book</button></form><hr><form method="post" data-sweet-alert-confirm="Reject this collection request? The customer will be notified." data-sweet-alert-title="Reject request" data-sweet-alert-confirm-label="Reject request"><input type="hidden" name="action" value="reject"><?=csrf_field()?><label class="field"><span>Reason for rejection</span><textarea name="reason" minlength="5" required></textarea></label><button class="button secondary" type="submit">Reject request</button></form></section>
<?php endif?>
<section class="app-card"><h2>Status history</h2><?php if(!$history):?><div class="empty-state">No status updates.</div><?php else:?><div class="table-wrap"><table class="data-table"><thead><tr><th>When</th><th>Change</th><th>By</th><th>Note</th></tr></thead><tbody><?php foreach($history as$h):?><tr><td><?=e(format_date($h['created_at'],'j M Y H:i'))?></td><td><?=e($h['old_status']?:'New')?> → <?=e($h['new_status'])?></td><td><?=e($h['full_name']??'System')?></td><td><?=e($h['note'])?></td></tr><?php endforeach?></tbody></table></div><?php endif?></section>
</main></div></body></html>
