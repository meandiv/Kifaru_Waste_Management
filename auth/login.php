<?php
require __DIR__.'/../config/config.php';
if (is_logged_in()) {
    $role = (string) current_user()['role'];
    redirect($role === 'customer' ? 'customer/index.php' : ($role === 'field_staff' ? 'staff/index.php' : 'admin/index.php'));
}
$nonce = csp_nonce();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Choose a sign-in | <?=e(APP_NAME)?></title>
  <link rel="icon" href="<?=e(BASE_URL)?>/assets/kifaru-mark.svg">
  <link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css">
</head>
<body>
<main class="auth-shell">
  <aside class="auth-aside">
    <a class="brand" href="<?=e(BASE_URL)?>/"><img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo-white.svg" alt="Kifaru Waste Solutions Firm"></a>
    <div><span class="eyebrow">Kifaru account access</span><h1>Welcome back.</h1><p>Choose the sign-in for your account to continue to the right dashboard.</p></div>
    <p>Need a customer account? <a href="<?=e(BASE_URL)?>/auth/register.php">Create one here.</a></p>
  </aside>
  <section class="auth-form-wrap">
    <div class="auth-form">
      <h1>Choose your sign-in</h1>
      <p class="muted">Each account type has its own secure sign-in and dashboard.</p>
      <nav class="portal-options" aria-label="Choose account type">
        <a class="portal-option" href="<?=e(BASE_URL)?>/auth/customer-login.php"><strong>Customer</strong><span>Requests, properties and billing</span></a>
        <a class="portal-option" href="<?=e(BASE_URL)?>/auth/staff-login.php"><strong>Staff</strong><span>Operations, finance and field work</span></a>
        <a class="portal-option" href="<?=e(BASE_URL)?>/auth/admin-login.php"><strong>Administrator</strong><span>System and service management</span></a>
      </nav>
      <p class="muted">Having trouble signing in? <a href="<?=e(BASE_URL)?>/contact.php">Contact Kifaru.</a></p>
    </div>
  </section>
</main>
</body>
</html>
