<?php
require __DIR__.'/../config/config.php'; require __DIR__.'/../config/db.php'; require_login();
$nonce=csp_nonce();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm']??'');
 if(strlen($password)<10||common_password($password))$error='Use at least 10 characters and avoid a common password.';
 elseif($password!==$confirm)$error='Passwords do not match.';
 else{db()->prepare('UPDATE users SET password_hash=?,must_change_password=0,temp_password_expires_at=NULL WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),current_user()['id']]);$_SESSION['must_change_password']=false;audit_log('password_changed','user',current_user()['id']);flash('success','Password changed.');redirect('auth/change-password.php');}
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Change password | <?=e(APP_NAME)?></title><style nonce="<?=e($nonce)?>">body{margin:0;font-family:system-ui,sans-serif;background:#f7f8f4}.wrap{max-width:480px;margin:auto;padding:32px}.card{background:white;border:1px solid #dfe7df;border-radius:12px;padding:24px}.field{display:block;margin:14px 0}.field span{display:block;font-weight:700;margin-bottom:6px}input{width:100%;border:1px solid #bcc8bf;border-radius:8px;padding:12px;font:inherit}button{border:0;border-radius:8px;padding:12px 16px;background:#f4b740;font-weight:800}.error{background:#fff1ed;padding:10px}.success{background:#edf7ef;padding:10px}</style></head><body><main class="wrap"><a href="<?=e(BASE_URL)?>/">← Home</a><h1>Change password</h1><?php if($m=flash('success')):?><p class="success"><?=e($m)?></p><?php endif;if($error):?><p class="error"><?=e($error)?></p><?php endif?><form class="card" method="post"><?=csrf_field()?><label class="field"><span>New password</span><input type="password" name="password" minlength="10" required></label><label class="field"><span>Confirm password</span><input type="password" name="confirm" minlength="10" required></label><button>Change password</button></form></main></body></html>
