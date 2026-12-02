<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php';
$nonce=csp_nonce();$error='';$ip=$_SERVER['REMOTE_ADDR']??'127.0.0.1';$since=(new DateTime('-1 hour'))->format('Y-m-d H:i:s');
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$attempts=db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE identifier='registration' AND ip_address=? AND created_at>=?");$attempts->execute([$ip,$since]);
 $name=trim((string)($_POST['full_name']??''));$phone=normalize_phone((string)($_POST['phone']??''));$email=trim((string)($_POST['email']??''));$password=(string)($_POST['password']??'');$type=(string)($_POST['account_type']??'household');$contactTime=trim((string)($_POST['preferred_contact_time']??''));$consent=isset($_POST['privacy_consent']);
 if((int)$attempts->fetchColumn()>=5)$error='Registration is temporarily limited from this connection. Please try again later.';
 elseif(strlen($name)<3||strlen($name)>120)$error='Enter your full name.';
 elseif(!$phone)$error='Enter a valid Kenyan mobile number.';
 elseif($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))$error='Enter a valid email address.';
 elseif(strlen($password)<10||common_password($password))$error='Use at least 10 characters and avoid a common password.';
 elseif(!in_array($type,['household','business','property_manager'],true))$error='Choose a valid account type.';
 elseif(!in_array($contactTime,['morning','afternoon','anytime'],true))$error='Choose a preferred contact time.';
 elseif(!$consent)$error='Please confirm that you have read the privacy notice.';
 else{
  $exists=db()->prepare('SELECT id FROM users WHERE phone=?');$exists->execute([$phone]);
  if($exists->fetch())$error='An account already uses this phone number.';
  else{
   db()->beginTransaction();try{
    $accountNumber=next_reference('KFW','accounts','account_number');
    db()->prepare('INSERT INTO accounts(account_number,type,name,status) VALUES (?,?,?,\'active\')')->execute([$accountNumber,$type,$name]);$accountId=(int)db()->lastInsertId();
    db()->prepare('INSERT INTO users(full_name,phone,email,preferred_contact_time,privacy_consent_at,password_hash,role,status) VALUES (?,?,?,?,CURRENT_TIMESTAMP,?,\'customer\',\'active\')')->execute([$name,$phone,$email!==''?$email:null,$contactTime,password_hash($password,PASSWORD_DEFAULT)]);
    $userId=(int)db()->lastInsertId();db()->prepare('INSERT INTO account_users(account_id,user_id,account_role) VALUES (?, ?, \'owner\')')->execute([$accountId,$userId]);
    audit_log('customer_registered','user',$userId);$pdo=db();$pdo->commit();
    session_regenerate_id(true);$_SESSION['user']=['id'=>$userId,'full_name'=>$name,'phone'=>$phone,'role'=>'customer'];$_SESSION['must_change_password']=false;$_SESSION['_last_activity']=time();
    redirect('customer/properties.php?onboarding=1');
   }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$error='We could not create the account. Please try again.';}
  }
 }
 $log=db()->prepare("INSERT INTO login_attempts(identifier,ip_address,succeeded) VALUES ('registration',?,?)");$log->execute([$ip,$error===''?1:0]);
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create account | <?=e(APP_NAME)?></title><link rel="icon" href="<?=e(BASE_URL)?>/assets/kifaru-mark.svg"><link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css"></head><body><main class="auth-shell"><aside class="auth-aside"><a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo-white.svg" alt="Kifaru Waste Solutions Firm"></a><div><span class="eyebrow">Join the Kifaru portal</span><h1>Your collections, clearly organised.</h1><p>Create an account to add a property, request service and follow your collection updates.</p></div><p>Our team verifies customer phone numbers by call before confirming collection bookings.</p></aside><div class="auth-form-wrap"><form class="auth-form" method="post"><?=csrf_field()?><h1>Create an account</h1><p class="muted">Fields marked required are needed to get started.</p><?php if($error):?><p class="alert error" role="alert"><?=e($error)?></p><?php endif?>
<label class="field"><span>Full name</span><input name="full_name" value="<?=e($_POST['full_name']??'')?>" maxlength="120" autocomplete="name" required></label><label class="field"><span>Phone</span><input name="phone" value="<?=e($_POST['phone']??'')?>" autocomplete="tel" placeholder="0712 345 678" required></label><label class="field"><span>Email (optional)</span><input type="email" name="email" value="<?=e($_POST['email']??'')?>" autocomplete="email"></label><label class="field"><span>Account type</span><select name="account_type"><option value="household">Household</option><option value="business">Business</option><option value="property_manager">Property manager</option></select></label><label class="field"><span>Preferred time for a call</span><select name="preferred_contact_time"><option value="anytime">Any time</option><option value="morning">Morning</option><option value="afternoon">Afternoon</option></select></label><label class="field"><span>Password</span><input type="password" name="password" minlength="10" autocomplete="new-password" required></label><label class="field inline-check"><input type="checkbox" name="privacy_consent" value="1" required><span>I have read the <a href="<?=e(BASE_URL)?>/privacy.php">privacy notice</a>.</span></label><button class="button" type="submit">Create account</button><p class="muted">Already registered? <a href="<?=e(BASE_URL)?>/auth/customer-login.php">Sign in</a>.</p></form></div></main></body></html>
