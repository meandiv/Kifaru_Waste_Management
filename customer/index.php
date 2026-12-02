<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';
require_role(['customer']);

$user = current_user();
$nonce = csp_nonce();
$accountStmt = db()->prepare('SELECT a.* FROM accounts a JOIN account_users au ON au.account_id=a.id WHERE au.user_id=? ORDER BY au.id LIMIT 1');
$accountStmt->execute([$user['id']]);
$account = $accountStmt->fetch();
if (!$account) {
    http_response_code(403);
    exit('No customer account is linked to this login.');
}

$accountId = (int) $account['id'];
$metrics = [];
$query = db()->prepare('SELECT COUNT(*) FROM account_properties ap JOIN properties p ON p.id=ap.property_id WHERE ap.account_id=? AND p.deleted_at IS NULL');
$query->execute([$accountId]);
$metrics[] = ['label' => 'My properties', 'value' => (int) $query->fetchColumn(), 'detail' => 'Locations on your account', 'url' => BASE_URL . '/customer/properties.php', 'icon' => 'PR'];
$query = db()->prepare("SELECT COUNT(*) FROM collection_requests WHERE account_id=? AND status IN ('Pending review','Quoted','Awaiting customer')");
$query->execute([$accountId]);
$metrics[] = ['label' => 'Open requests', 'value' => (int) $query->fetchColumn(), 'detail' => 'Waiting for an update', 'url' => BASE_URL . '/customer/requests.php', 'icon' => 'RQ'];
$query = db()->prepare("SELECT COUNT(*) FROM collection_jobs j JOIN collection_requests r ON r.id=j.request_id WHERE r.account_id=? AND j.scheduled_at>=CURRENT_TIMESTAMP AND j.status IN ('Scheduled','Assigned','En route','Arrived')");
$query->execute([$accountId]);
$metrics[] = ['label' => 'Upcoming collections', 'value' => (int) $query->fetchColumn(), 'detail' => 'Confirmed and scheduled', 'url' => BASE_URL . '/customer/requests.php', 'icon' => 'CL'];
$query = db()->prepare('SELECT COUNT(*),COALESCE(SUM(balance),0) FROM invoices WHERE account_id=? AND balance>0 AND status NOT IN (\'Draft\',\'Void\')');
$query->execute([$accountId]);
$invoiceTotals = $query->fetch(PDO::FETCH_NUM);
$metrics[] = ['label' => 'Unpaid invoices', 'value' => (int) $invoiceTotals[0], 'detail' => format_money((string) $invoiceTotals[1]) . ' outstanding', 'url' => BASE_URL . '/customer/invoices.php', 'icon' => 'IN'];

$stmt = db()->prepare('SELECT r.id,r.request_number,r.status,r.preferred_date,s.name service_name FROM collection_requests r JOIN service_types s ON s.id=r.service_type_id WHERE r.account_id=? ORDER BY r.created_at DESC LIMIT 6');
$stmt->execute([$accountId]);
$requests = $stmt->fetchAll();
$noticesStmt = db()->prepare('SELECT message,link,created_at,read_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5');
$noticesStmt->execute([$user['id']]);
$notices = $noticesStmt->fetchAll();
$unreadStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');
$unreadStmt->execute([$user['id']]);
$unreadNotices = (int) $unreadStmt->fetchColumn();
$supportStmt = db()->prepare("SELECT ticket_number,ticket_type,status,created_at FROM support_tickets WHERE account_id=? AND status NOT IN ('Resolved','Closed') ORDER BY created_at DESC LIMIT 1");
$supportStmt->execute([$accountId]);
$openTicket = $supportStmt->fetch();
$verifiedStmt = db()->prepare('SELECT phone_verified_at FROM users WHERE id=?');
$verifiedStmt->execute([$user['id']]);
$phoneVerified = (bool) $verifiedStmt->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Customer dashboard | <?=e(APP_NAME)?></title>
  <link rel="stylesheet" href="<?=e(BASE_URL)?>/assets/site.css">
  <script src="<?=e(BASE_URL)?>/assets/dashboard.js" defer></script>
  <script src="<?=e(BASE_URL)?>/assets/sweet-alert.js" defer></script>
</head>
<body>
<div class="app-shell dashboard-layout" data-dashboard-layout>
  <button class="app-sidebar-backdrop" type="button" aria-label="Close navigation" data-sidebar-backdrop></button>
  <header class="dashboard-global-nav">
    <div class="dashboard-nav-brand">
      <button class="mobile-sidebar-toggle" type="button" data-sidebar-mobile-toggle aria-controls="dashboard-sidebar" aria-expanded="false"><span aria-hidden="true">☰</span><span class="sr-only">Open navigation</span></button>
      <a class="brand" href="<?=e(BASE_URL)?>/customer/index.php">
        <img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm">
        <span class="brand-context">Customer portal</span>
      </a>
      <button class="sidebar-collapse-toggle" type="button" data-sidebar-collapse aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar"><span aria-hidden="true" data-sidebar-collapse-icon>‹</span></button>
    </div>
    <nav class="dashboard-primary-nav" aria-label="Primary navigation">
      <a class="dashboard-primary-link" aria-current="page" href="<?=e(BASE_URL)?>/customer/index.php">Overview</a>
      <a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/customer/requests.php">Requests</a>
      <a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/customer/payments.php">Payments</a>
      <a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/customer/request-new.php">Request collection</a>
    </nav>
  </header>
  <aside class="app-sidebar" id="dashboard-sidebar">
    <button class="sidebar-mobile-close" type="button" data-sidebar-mobile-close aria-label="Close navigation" title="Close navigation"><span aria-hidden="true">×</span></button>
    <nav class="app-nav" aria-label="Customer navigation">
      <a class="nav-link sidebar-home-link" aria-current="page" href="<?=e(BASE_URL)?>/customer/index.php"><span class="nav-icon" aria-hidden="true">▦</span><span class="nav-label">Overview</span></a>
      <a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/customer/requests.php"><span class="nav-icon" aria-hidden="true">RQ</span><span class="nav-label">Requests</span></a>
      <a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/customer/payments.php"><span class="nav-icon" aria-hidden="true">PM</span><span class="nav-label">Payments</span></a>
      <a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/customer/request-new.php"><span class="nav-icon" aria-hidden="true">+</span><span class="nav-label">Request collection</span></a>
      <details class="nav-section" open><summary><span class="nav-icon" aria-hidden="true">⌂</span><span class="nav-label">My account</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/customer/properties.php"><span class="nav-icon" aria-hidden="true">PR</span><span class="nav-label">Properties</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/customer/invoices.php"><span class="nav-icon" aria-hidden="true">IN</span><span class="nav-label">Invoices</span></a>
      </details>
      <details class="nav-section"><summary><span class="nav-icon" aria-hidden="true">?</span><span class="nav-label">Support</span><span class="nav-chevron">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/customer/tickets.php"><span class="nav-icon" aria-hidden="true">ST</span><span class="nav-label">Support tickets</span><?php if($openTicket):?><span class="nav-count">1</span><?php endif?></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/customer/profile.php"><span class="nav-icon" aria-hidden="true">ME</span><span class="nav-label">My profile</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/contact.php"><span class="nav-icon" aria-hidden="true">☎</span><span class="nav-label">Contact Kifaru</span></a>
      </details>
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <span class="profile-avatar" aria-hidden="true"><?=e(strtoupper(substr($user['full_name'],0,1)))?></span>
        <span class="sidebar-user-meta"><strong><?=e($user['full_name'])?></strong><small>Customer</small></span>
      </div>
      <nav class="sidebar-footer-nav" aria-label="Account links">
        <a href="<?=e(BASE_URL)?>/customer/tickets.php" title="Get customer support"><span class="nav-icon" aria-hidden="true">SP</span><span>Get support</span></a>
        <a href="<?=e(BASE_URL)?>/auth/change-password.php" title="Change password"><span class="nav-icon" aria-hidden="true">PW</span><span>Change password</span></a>
        <a href="<?=e(BASE_URL)?>/auth/logout.php" title="Sign out"><span class="nav-icon" aria-hidden="true">↪</span><span>Sign out</span></a>
      </nav>
    </div>
  </aside>
  <main class="app-main">
    <header class="dashboard-topbar customer-topbar">
      <div class="dashboard-heading">
        <div><p class="dashboard-kicker">Customer portal</p><h1>Welcome, <?=e($user['full_name'])?></h1><p>Account <?=e($account['account_number'])?> · <?=e(ucwords(str_replace('_',' ',$account['type'])))?></p></div>
      </div>
    </header>

    <?php if(!$phoneVerified):?><div class="alert customer-verification"><strong>Phone verification needed.</strong> Kifaru will call your registered number before confirming a collection booking.</div><?php endif?>
    <section class="dashboard-welcome customer-welcome">
      <div><span class="eyebrow">Your service, at a glance</span><h2>Keep every collection on track.</h2><p>Review request updates, manage your service locations and stay on top of billing.</p></div>
      <a class="button" href="<?=e(BASE_URL)?>/customer/request-new.php">Start a request <span aria-hidden="true">→</span></a>
    </section>

    <section class="dashboard-grid dashboard-metrics" aria-label="Customer account summary">
      <?php foreach($metrics as$metric):?><a class="metric-card metric-link" href="<?=e($metric['url'])?>"><span class="metric-icon" aria-hidden="true"><?=e($metric['icon'])?></span><span class="metric-label"><?=e($metric['label'])?></span><strong><?=e(number_format($metric['value']))?></strong><span class="metric-detail"><?=e($metric['detail'])?></span><span class="metric-open">View details <span aria-hidden="true">→</span></span></a><?php endforeach?>
    </section>

    <section class="quick-actions customer-actions">
      <a href="<?=e(BASE_URL)?>/customer/request-new.php"><span aria-hidden="true">+</span><strong>Request a pickup</strong><small>Choose a service and preferred time</small></a>
      <a href="<?=e(BASE_URL)?>/customer/properties.php"><span aria-hidden="true">PR</span><strong>Manage properties</strong><small>Update collection locations</small></a>
      <a href="<?=e(BASE_URL)?>/customer/tickets.php"><span aria-hidden="true">ST</span><strong>Get support</strong><small>Contact the Kifaru team</small></a>
    </section>

    <section class="dashboard-panels activity-panels">
      <article class="app-card">
        <div class="app-card-heading"><div><h2>Recent requests</h2><p>Track progress or respond to a quote.</p></div><a href="<?=e(BASE_URL)?>/customer/requests.php">View all →</a></div>
        <?php if(!$requests):?><div class="empty-state">No requests yet. <a href="<?=e(BASE_URL)?>/customer/request-new.php">Start your first request</a>.</div><?php else:?><div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Service</th><th>Preferred date</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($requests as$request):?><tr><td><strong><?=e($request['request_number'])?></strong></td><td><?=e($request['service_name'])?></td><td><?=e(format_date($request['preferred_date']))?></td><td><span class="status-pill"><?=e($request['status'])?></span></td><td><a href="<?=e(BASE_URL)?>/customer/requests.php#request-<?=(int)$request['id']?>">Open</a></td></tr><?php endforeach?></tbody></table></div><?php endif?>
      </article>
      <article class="app-card">
        <div class="app-card-heading"><div><h2>Account updates</h2><p><?=$unreadNotices?> unread notice<?=$unreadNotices===1?'':'s'?></p></div><a href="<?=e(BASE_URL)?>/customer/tickets.php">Get help →</a></div>
        <?php if(!$notices):?><div class="empty-state">You’re all caught up. New quote and service updates will appear here.</div><?php else:?><ul class="activity-list"><?php foreach($notices as$notice):?><li><span class="activity-dot" aria-hidden="true"></span><div><strong><?=e($notice['message'])?></strong><small><?=e(format_date($notice['created_at'],'j M, H:i'))?><?=!$notice['read_at']?' · New':''?></small></div><?php if($notice['link']):?><a href="<?=e(BASE_URL)?>/<?=e(ltrim($notice['link'],'/'))?>">Open</a><?php endif?></li><?php endforeach?></ul><?php endif?>
        <?php if($openTicket):?><div class="ticket-highlight"><span class="status-pill"><?=e($openTicket['status'])?></span><span><?=e($openTicket['ticket_number'])?> · <?=e($openTicket['ticket_type'])?></span><a href="<?=e(BASE_URL)?>/customer/tickets.php">View ticket</a></div><?php endif?>
      </article>
    </section>
  </main>
</div>
</body>
</html>
