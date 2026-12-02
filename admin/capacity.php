<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php'; require_role(['super_admin','operations']);
$nonce=csp_nonce();$error='';$success=flash('success');
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$area=(int)($_POST['area_id']??0);$window=(int)($_POST['window_id']??0);$weekday=(int)($_POST['weekday']??-1);$max=(int)($_POST['max_jobs']??0);
 if($area<1||$window<1||$weekday<0||$weekday>6||$max<1||$max>500)$error='Choose an area, time window, weekday and a capacity between 1 and 500.';
 else{
  db()->beginTransaction();try{
   db()->prepare('INSERT INTO capacity_rules(area_id,window_id,weekday,max_jobs) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE max_jobs=VALUES(max_jobs)')->execute([$area,$window,$weekday,$max]);
   for($offset=1;$offset<=30;$offset++){$date=(new DateTime("+$offset days"))->format('Y-m-d');if((int)(new DateTime($date))->format('N')-1===$weekday)db()->prepare('INSERT INTO capacity_slots(area_id,window_id,slot_date,max_jobs) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE max_jobs=VALUES(max_jobs)')->execute([$area,$window,$date,$max]);}
   audit_log('capacity_rule_updated','capacity_rule',null,null,['area_id'=>$area,'window_id'=>$window,'weekday'=>$weekday,'max_jobs'=>$max]);db()->commit();flash('success','Capacity rule saved and dates populated for the next 30 days.');redirect('admin/capacity.php');
  }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$error='Capacity could not be saved.';}
 }
}
$areas=db()->query('SELECT id,name FROM service_areas WHERE is_active=1 ORDER BY name')->fetchAll();$windows=db()->query('SELECT id,name FROM time_windows WHERE is_active=1 ORDER BY starts_at')->fetchAll();
$rules=db()->query('SELECT cr.*,sa.name area_name,w.name window_name FROM capacity_rules cr JOIN service_areas sa ON sa.id=cr.area_id JOIN time_windows w ON w.id=cr.window_id ORDER BY sa.name,w.starts_at,cr.weekday')->fetchAll();$days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Capacity | <?=e(APP_NAME)?></title><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body><?php require dirname(__DIR__).'/includes/portal-shell.php'; ?><main class="app-main"><header class="app-topbar"><div><h1>Collection capacity</h1><p>Set weekly limits by service area, time window and day.</p></div></header>
<?php if($error):?><p class="alert error"><?=e($error)?></p><?php endif;if($success):?><p class="alert success"><?=e($success)?></p><?php endif?>
<section class="app-card"><h2>Add or update a capacity rule</h2><form method="post"><?=csrf_field()?><div class="form-grid"><label class="field"><span>Service area</span><select name="area_id" required><?php foreach($areas as$a):?><option value="<?=$a['id']?>"><?=e($a['name'])?></option><?php endforeach?></select></label><label class="field"><span>Time window</span><select name="window_id" required><?php foreach($windows as$w):?><option value="<?=$w['id']?>"><?=e($w['name'])?></option><?php endforeach?></select></label><label class="field"><span>Weekday</span><select name="weekday"><?php foreach($days as$i=>$day):?><option value="<?=$i?>"><?=e($day)?></option><?php endforeach?></select></label><label class="field"><span>Maximum jobs</span><input type="number" name="max_jobs" min="1" max="500" required></label></div><button class="button" type="submit">Save capacity</button></form></section>
<section class="app-card"><h2>Weekly rules</h2><?php if(!$rules):?><div class="empty-state">No capacity rules configured.</div><?php else:?><div class="table-wrap"><table class="data-table"><thead><tr><th>Area</th><th>Window</th><th>Weekday</th><th>Max jobs</th></tr></thead><tbody><?php foreach($rules as$r):?><tr><td><?=e($r['area_name'])?></td><td><?=e($r['window_name'])?></td><td><?=e($days[(int)$r['weekday']]??'')?></td><td><?=e($r['max_jobs'])?></td></tr><?php endforeach?></tbody></table></div><?php endif?></section>
</main></div></body></html>
