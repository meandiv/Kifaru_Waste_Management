<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';

if (!isset($portalName, $portalHeading, $portalDescription, $portalRoles) || !is_array($portalRoles) || !$portalRoles) {
    http_response_code(404);
    exit;
}

$dashboardForRole = static function (string $role): string {
    return $role === 'customer' ? 'customer/index.php' : ($role === 'field_staff' ? 'staff/index.php' : 'admin/index.php');
};

if (is_logged_in()) {
    redirect($dashboardForRole((string) current_user()['role']));
}

$nonce = csp_nonce();
$error = isset($_GET['expired']) ? 'Your session expired. Please sign in again.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $phone = normalize_phone((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $since = (new DateTime('-15 minutes'))->format('Y-m-d H:i:s');

    $failed = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier=? AND ip_address=? AND succeeded=0 AND created_at>=?');
    $failed->execute([$phone ?? '', $ip, $since]);
    if ((int) $failed->fetchColumn() >= 5) {
        $error = 'Too many failed attempts. Please wait and try again.';
    } else {
        $placeholders = implode(',', array_fill(0, count($portalRoles), '?'));
        $stmt = db()->prepare("SELECT * FROM users WHERE phone=? AND status='active' AND role IN ($placeholders)");
        $stmt->execute(array_merge([$phone], $portalRoles));
        $user = $stmt->fetch();
        $valid = $user && password_verify($password, (string) $user['password_hash']);

        if ($valid && !empty($user['must_change_password']) && (empty($user['temp_password_expires_at']) || strtotime($user['temp_password_expires_at']) < time())) {
            $valid = false;
            $error = 'This temporary password has expired. Contact Kifaru for a new one.';
        }

        $attempt = db()->prepare('INSERT INTO login_attempts(identifier,ip_address,succeeded) VALUES (?,?,?)');
        $attempt->execute([$phone ?? '', $ip, $valid ? 1 : 0]);

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'phone' => $user['phone'],
                'role' => $user['role'],
            ];
            $_SESSION['must_change_password'] = (bool) $user['must_change_password'];
            $_SESSION['_last_activity'] = time();
            db()->prepare('UPDATE users SET last_login_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$user['id']]);
            audit_log('login', 'user', (int) $user['id']);

            if (!empty($user['must_change_password'])) {
                redirect('auth/change-password.php');
            }
            redirect($dashboardForRole((string) $user['role']));
        }

        if (!$error) {
            $error = 'The phone or password is incorrect for this sign-in.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?=e($portalHeading)?> | <?=e(APP_NAME)?></title>
  <link rel="icon" href="<?=e(BASE_URL)?>/assets/kifaru-mark.svg">
  <link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css">
</head>
<body>
<main class="auth-shell">
  <aside class="auth-aside">
    <a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo-white.svg" alt="Kifaru Waste Solutions Firm"></a>
    <div><span class="eyebrow"><?=e($portalName)?></span><h1><?=e($portalHeading)?></h1><p><?=e($portalDescription)?></p></div>
    <p>Use your registered Kenyan mobile number and password.</p>
  </aside>
  <section class="auth-form-wrap">
    <form class="auth-form" method="post">
      <?=csrf_field()?>
      <h1>Sign in</h1>
      <p class="muted">Continue to your <?=e(strtolower($portalName))?> dashboard.</p>
      <?php if ($error):?><p class="alert error" role="alert"><?=e($error)?></p><?php endif?>
      <label class="field"><span>Kenyan mobile number</span><input name="phone" autocomplete="tel" placeholder="0712 345 678" required></label>
      <label class="field"><span>Password</span><input type="password" name="password" autocomplete="current-password" required></label>
      <button class="button" type="submit">Sign in</button>
      <p class="muted"><a href="<?=e(BASE_URL)?>/auth/login.php">Choose another sign-in</a></p>
      <?php if (in_array('customer', $portalRoles, true)):?><p class="muted">New to Kifaru? <a href="<?=e(BASE_URL)?>/auth/register.php">Create a customer account</a>.</p><?php endif?>
      <p class="muted">Forgot your password? <a href="<?=e(BASE_URL)?>/contact.php">Contact Kifaru for verification</a>.</p>
    </form>
  </section>
</main>
</body>
</html>
