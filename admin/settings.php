<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php'; require_role(['super_admin']);
$nonce=csp_nonce();$error='';$notice=flash('success');
$definitions=[
 'cancellation_cutoff_hours'=>['label'=>'Free cancellation cut-off (hours)','default'=>'12','min'=>0,'max'=>72],
 'missed_collection_hours'=>['label'=>'Missed-collection reporting window (hours)','default'=>'48','min'=>1,'max'=>720],
 'first_response_hours'=>['label'=>'Ticket first response target (hours)','default'=>'24','min'=>1,'max'=>720],
 'resolution_target_days'=>['label'=>'Ticket resolution target (days)','default'=>'3','min'=>1,'max'=>30],
 'quote_valid_days'=>['label'=>'Quote validity (days)','default'=>'7','min'=>1,'max'=>365],
 'invoice_due_days'=>['label'=>'Invoice payment due (days)','default'=>'14','min'=>1,'max'=>365],
];
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$values=$_POST['settings']??[];$normal=[];
 foreach($definitions as$key=>$def){$value=trim((string)($values[$key]??''));if(!preg_match('/^\d{1,3}$/',$value)||(int)$value<$def['min']||(int)$value>$def['max']){$error='Check the value for '.$def['label'].'.';break;}$normal[$key]=$value;}
 $vat=(string)($values['vat_enabled']??'0');$rate=trim((string)($values['vat_rate']??'0'));
 if(!$error&& !in_array($vat,['0','1'],true))$error='Choose whether VAT is enabled.';
 if(!$error&&money_minor_units($rate)===null||(!$error&&((money_minor_units($rate)??0)>10000)))$error='VAT rate must be between 0 and 100 percent.';
 $paybill=trim((string)($values['paybill_or_till']??''));$contactPhone=trim((string)($values['contact_phone']??''));$contactEmail=trim((string)($values['contact_email']??''));
 if(!$error&&$paybill!==''&&!preg_match('/^[A-Za-z0-9 -]{1,60}$/',$paybill))$error='Enter a valid Paybill or Till display value.';
 if(!$error&&$contactPhone!==''&&!normalize_phone($contactPhone))$error='Enter a valid contact phone number.';
 if(!$error&&$contactEmail!==''&&!filter_var($contactEmail,FILTER_VALIDATE_EMAIL))$error='Enter a valid contact email address.';
 if(!$error){$normal['vat_enabled']=$vat;$normal['vat_rate']=$rate;$normal['paybill_or_till']=$paybill;$normal['contact_phone']=$contactPhone;$normal['contact_email']=$contactEmail;db()->beginTransaction();try{$up=db()->prepare('INSERT INTO system_settings(setting_key,setting_value,setting_label) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),setting_label=VALUES(setting_label)');foreach($normal as$key=>$value){$old=setting($key,'');$up->execute([$key,$value,$definitions[$key]['label']??$key]);if($old!==$value)audit_log('system_setting_updated','system_setting',null,['key'=>$key,'value'=>$old],['key'=>$key,'value'=>$value]);}db()->commit();flash('success','Settings saved.');redirect('admin/settings.php');}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$error='Settings could not be saved.';}}
}
$values=[];foreach($definitions as$key=>$def)$values[$key]=setting($key,$def['default']);$values['vat_enabled']=setting('vat_enabled','0');$values['vat_rate']=setting('vat_rate','16');$values['paybill_or_till']=setting('paybill_or_till','');$values['contact_phone']=setting('contact_phone','');$values['contact_email']=setting('contact_email','');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Settings | <?=e(APP_NAME)?></title><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body><?php require dirname(__DIR__).'/includes/portal-shell.php'; ?><main class="app-main"><header class="app-topbar"><div><h1>System settings</h1><p>Business rules, payment display details and verified public contacts.</p></div></header><?php if($notice):?><p class="alert success"><?=e($notice)?></p><?php endif;if($error):?><p class="alert error"><?=e($error)?></p><?php endif?>
<form class="app-card" method="post"><?=csrf_field()?><h2>Service and finance rules</h2><div class="form-grid"><?php foreach($definitions as$key=>$def):?><label class="field"><span><?=e($def['label'])?></span><input type="number" name="settings[<?=e($key)?>]" min="<?=$def['min']?>" max="<?=$def['max']?>" value="<?=e($values[$key])?>" required></label><?php endforeach?><label class="field"><span>VAT</span><select name="settings[vat_enabled]"><option value="0" <?=$values['vat_enabled']==='0'?'selected':''?>>Disabled</option><option value="1" <?=$values['vat_enabled']==='1'?'selected':''?>>Enabled</option></select></label><label class="field"><span>VAT rate (%)</span><input type="number" name="settings[vat_rate]" min="0" max="100" step=".01" value="<?=e($values['vat_rate'])?>"></label></div><h2>Public information</h2><p>Leave contact details empty until Kifaru confirms the official information.</p><div class="form-grid"><label class="field"><span>Paybill or Till (optional)</span><input name="settings[paybill_or_till]" value="<?=e($values['paybill_or_till'])?>" maxlength="60"></label><label class="field"><span>Contact phone</span><input name="settings[contact_phone]" value="<?=e($values['contact_phone'])?>" placeholder="0712 345 678"></label><label class="field"><span>Contact email</span><input type="email" name="settings[contact_email]" value="<?=e($values['contact_email'])?>"></label></div><button class="button" type="submit">Save settings</button></form>
</main></div></body></html>
