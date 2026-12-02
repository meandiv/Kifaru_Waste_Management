<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';
require_role(['super_admin','operations','finance']);

$user = current_user();
$role = (string) $user['role'];
$roleLabel = ['super_admin' => 'Administrator', 'operations' => 'Operations', 'finance' => 'Finance'][$role] ?? 'Staff';
$nonce = csp_nonce();
$operations = in_array($role, ['super_admin', 'operations'], true);
$finance = in_array($role, ['super_admin', 'finance'], true);
$today = new DateTimeImmutable('today', new DateTimeZone(TIMEZONE_NAME));
$todayString = $today->format('Y-m-d');
$period = (string) ($_GET['period'] ?? 'week');
$periods = ['today', 'week', 'month', 'year', 'custom'];
if (!in_array($period, $periods, true)) $period = 'week';
$rangeError = '';
$dateIsValid = static function (string $value): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) return false;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(TIMEZONE_NAME));
    return $date !== false && $date->format('Y-m-d') === $value;
};

if ($period === 'today') {
    $rangeStart = $today;
    $rangeEnd = $today;
    $periodLabel = 'Today';
} elseif ($period === 'month') {
    $rangeStart = $today->modify('first day of this month');
    $rangeEnd = $today;
    $periodLabel = 'This month';
} elseif ($period === 'year') {
    $rangeStart = $today->setDate((int) $today->format('Y'), 1, 1);
    $rangeEnd = $today;
    $periodLabel = 'This year';
} elseif ($period === 'custom') {
    $startInput = (string) ($_GET['start'] ?? $today->modify('first day of this month')->format('Y-m-d'));
    $endInput = (string) ($_GET['end'] ?? $todayString);
    if (!$dateIsValid($startInput) || !$dateIsValid($endInput) || $startInput > $endInput) {
        $rangeError = 'Choose a valid date range with the start on or before the end.';
        $rangeStart = $today->modify('monday this week');
        $rangeEnd = $today;
        $period = 'week';
        $periodLabel = 'This week';
    } else {
        $rangeStart = new DateTimeImmutable($startInput, new DateTimeZone(TIMEZONE_NAME));
        $rangeEnd = new DateTimeImmutable($endInput, new DateTimeZone(TIMEZONE_NAME));
        if ($rangeStart->diff($rangeEnd)->days > 365) {
            $rangeError = 'Choose a date range of 366 days or less.';
            $rangeStart = $today->modify('monday this week');
            $rangeEnd = $today;
            $period = 'week';
            $periodLabel = 'This week';
        } else {
            $periodLabel = $rangeStart->format('j M Y') . ' – ' . $rangeEnd->format('j M Y');
        }
    }
} else {
    $rangeStart = $today->modify('monday this week');
    $rangeEnd = $today;
    $periodLabel = 'This week';
}

$startDate = $rangeStart->format('Y-m-d');
$endDate = $rangeEnd->format('Y-m-d');
$monthlyBuckets = $rangeStart->diff($rangeEnd)->days > 31;
$bucketExpression = $monthlyBuckets ? "DATE_FORMAT(created_at,'%Y-%m')" : 'DATE(created_at)';
$bucketStart = $monthlyBuckets ? $rangeStart->modify('first day of this month') : $rangeStart;
$bucketEnd = $monthlyBuckets ? $rangeEnd->modify('first day of this month') : $rangeEnd;
$bucketLabels = [];
for ($cursor = $bucketStart; $cursor <= $bucketEnd; $cursor = $cursor->modify($monthlyBuckets ? '+1 month' : '+1 day')) {
    $bucketKey = $monthlyBuckets ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
    $bucketLabels[$bucketKey] = [
        'label' => $monthlyBuckets ? $cursor->format('M') : $cursor->format('j M'),
        'value' => 0,
    ];
}

$collectionSeries = [];
$revenueSeries = [];
if ($operations) {
    $stmt = db()->prepare("SELECT $bucketExpression AS bucket,COUNT(*) AS total FROM collection_requests WHERE created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY bucket ORDER BY bucket");
    $stmt->execute([$startDate, $endDate]);
    foreach ($stmt->fetchAll() as $row) {
        if (isset($bucketLabels[$row['bucket']])) $bucketLabels[$row['bucket']]['value'] = (int) $row['total'];
    }
    foreach ($bucketLabels as $point) $collectionSeries[] = $point;
    $bucketLabels = array_map(static function (array $point): array {
        $point['value'] = 0;
        return $point;
    }, $bucketLabels);
}
if ($finance) {
    $stmt = db()->prepare("SELECT " . str_replace('created_at', 'paid_at', $bucketExpression) . " AS bucket,COALESCE(SUM(amount),0) AS total FROM payments WHERE status='Confirmed' AND paid_at>=? AND paid_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY bucket ORDER BY bucket");
    $stmt->execute([$startDate, $endDate]);
    foreach ($stmt->fetchAll() as $row) {
        if (isset($bucketLabels[$row['bucket']])) $bucketLabels[$row['bucket']]['value'] = (string) $row['total'];
    }
    foreach ($bucketLabels as $point) $revenueSeries[] = $point;
}

$customers = $newCustomers = $activeProperties = 0;
$pendingRequests = $jobsToday = $activeTeams = $availableVehicles = 0;
$openTickets = $unassignedJobs = $maintenanceVehicles = 0;
$outstandingCount = $overdueInvoices = $pendingPayments = 0;
$outstandingBalance = '0.00';
$monthlyRevenue = '0.00';

if ($operations) {
    $customers = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='customer' AND status='active' AND deleted_at IS NULL")->fetchColumn();
    $newCustomers = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='customer' AND status='active' AND deleted_at IS NULL AND created_at>=DATE_FORMAT(CURRENT_DATE,'%Y-%m-01')")->fetchColumn();
    $activeProperties = (int) db()->query("SELECT COUNT(DISTINCT p.id) FROM properties p JOIN account_properties ap ON ap.property_id=p.id JOIN accounts a ON a.id=ap.account_id WHERE p.deleted_at IS NULL AND a.status='active'")->fetchColumn();
    $pendingRequests = (int) db()->query("SELECT COUNT(*) FROM collection_requests WHERE status='Pending review'")->fetchColumn();
    $jobsToday = (int) db()->query("SELECT COUNT(*) FROM collection_jobs WHERE DATE(scheduled_at)=CURRENT_DATE AND status IN ('Scheduled','Assigned','En route','Arrived')")->fetchColumn();
    $activeTeams = (int) db()->query("SELECT COUNT(*) FROM collection_teams t WHERE t.status='active' AND EXISTS (SELECT 1 FROM team_members tm WHERE tm.team_id=t.id AND tm.starts_on<=CURRENT_DATE AND (tm.ends_on IS NULL OR tm.ends_on>=CURRENT_DATE))")->fetchColumn();
    $availableVehicles = (int) db()->query("SELECT COUNT(*) FROM vehicles WHERE status='available'")->fetchColumn();
    $openTickets = (int) db()->query("SELECT COUNT(*) FROM support_tickets WHERE status NOT IN ('Resolved','Closed')")->fetchColumn();
    $unassignedJobs = (int) db()->query("SELECT COUNT(*) FROM collection_jobs j WHERE j.status='Scheduled' AND NOT EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id=j.id AND ja.ended_at IS NULL)")->fetchColumn();
    $maintenanceVehicles = (int) db()->query("SELECT COUNT(*) FROM vehicles WHERE status='maintenance'")->fetchColumn();
}
if ($finance) {
    $outstandingCount = (int) db()->query("SELECT COUNT(*) FROM invoices WHERE balance>0 AND status NOT IN ('Draft','Void')")->fetchColumn();
    $outstandingBalance = (string) db()->query("SELECT COALESCE(SUM(balance),0) FROM invoices WHERE balance>0 AND status NOT IN ('Draft','Void')")->fetchColumn();
    $overdueInvoices = (int) db()->query("SELECT COUNT(*) FROM invoices WHERE balance>0 AND due_date<CURRENT_DATE AND status NOT IN ('Draft','Void')")->fetchColumn();
    $pendingPayments = (int) db()->query("SELECT COUNT(*) FROM payments WHERE status='Pending'")->fetchColumn();
    $monthlyRevenue = (string) db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Confirmed' AND paid_at>=DATE_FORMAT(CURRENT_DATE,'%Y-%m-01') AND paid_at<DATE_ADD(CURRENT_DATE,INTERVAL 1 DAY)")->fetchColumn();
}

$cards = [];
$addCard = static function (string $label, string $value, string $detail, string $url, string $icon) use (&$cards): void {
    $cards[] = ['label' => $label, 'value' => $value, 'detail' => $detail, 'url' => $url, 'icon' => $icon];
};
if ($operations) {
    $addCard('Total customers', number_format($customers), number_format($newCustomers) . ' new this month', BASE_URL . '/admin/users.php', 'CU');
    $addCard('Active properties', number_format($activeProperties), 'Linked to active accounts', BASE_URL . '/admin/properties.php', 'PR');
    $addCard('Pending requests', number_format($pendingRequests), 'Awaiting operations review', BASE_URL . '/admin/requests.php?status=' . urlencode('Pending review'), 'RQ');
    $addCard('Scheduled today', number_format($jobsToday), format_date($todayString, 'l, j M'), BASE_URL . '/admin/schedule.php?date=' . $todayString, 'TD');
    $addCard('Active teams', number_format($activeTeams), 'With current field membership', BASE_URL . '/admin/teams.php', 'TM');
    $addCard('Available vehicles', number_format($availableVehicles), 'Ready for assignment', BASE_URL . '/admin/vehicles.php?status=available', 'VH');
    $addCard('Open complaints', number_format($openTickets), 'Tickets requiring follow-up', BASE_URL . '/admin/tickets.php?status=unresolved', 'SP');
}
if ($finance) {
    $addCard('Outstanding invoices', format_money($outstandingBalance), number_format($outstandingCount) . ' unpaid invoices', BASE_URL . '/admin/invoices.php?view=outstanding', 'AR');
    $addCard('Overdue invoices', number_format($overdueInvoices), 'Past due with a balance', BASE_URL . '/admin/invoices.php?view=overdue', 'OD');
    $addCard('Pending payments', number_format($pendingPayments), 'Waiting for reconciliation', BASE_URL . '/admin/payments.php?status=Pending', 'PM');
    $addCard('Monthly revenue', format_money($monthlyRevenue), 'Confirmed payments this month', BASE_URL . '/admin/payments.php?status=Confirmed', 'RV');
}

$attention = [];
if ($operations) {
    if ($pendingRequests > 0) $attention[] = ['title' => 'Requests waiting review', 'detail' => $pendingRequests . ' collection requests need an operations review.', 'action' => 'Review requests', 'url' => BASE_URL . '/admin/requests.php?status=' . urlencode('Pending review'), 'tone' => 'warning'];
    if ($unassignedJobs > 0) $attention[] = ['title' => 'Unassigned collection jobs', 'detail' => $unassignedJobs . ' scheduled jobs need a team assignment.', 'action' => 'Assign a team', 'url' => BASE_URL . '/admin/schedule.php?status=Scheduled&unassigned=1', 'tone' => 'warning'];
    if ($maintenanceVehicles > 0) $attention[] = ['title' => 'Vehicles in maintenance', 'detail' => $maintenanceVehicles . ' vehicles are not available for collection.', 'action' => 'View fleet', 'url' => BASE_URL . '/admin/vehicles.php?status=maintenance', 'tone' => 'danger'];
    if ($openTickets > 0) $attention[] = ['title' => 'Customer complaints', 'detail' => $openTickets . ' support tickets remain unresolved.', 'action' => 'Open tickets', 'url' => BASE_URL . '/admin/tickets.php?status=unresolved', 'tone' => 'warning'];
}
if ($finance) {
    if ($overdueInvoices > 0) $attention[] = ['title' => 'Overdue invoices', 'detail' => $overdueInvoices . ' invoices are past due and still have a balance.', 'action' => 'Review overdue', 'url' => BASE_URL . '/admin/invoices.php?view=overdue', 'tone' => 'danger'];
    if ($pendingPayments > 0) $attention[] = ['title' => 'Payments to reconcile', 'detail' => $pendingPayments . ' payments are waiting for verification.', 'action' => 'Reconcile payments', 'url' => BASE_URL . '/admin/payments.php?status=Pending', 'tone' => 'warning'];
}

$notificationCount = 0;
$notificationStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');
$notificationStmt->execute([$user['id']]);
$notificationCount = (int) $notificationStmt->fetchColumn();
$notificationStmt = db()->prepare('SELECT message,link,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5');
$notificationStmt->execute([$user['id']]);
$notifications = $notificationStmt->fetchAll();

if ($role === 'super_admin') {
    $activityStmt = db()->query('SELECT l.action,l.entity_type,l.entity_id,l.created_at,u.full_name,u.role FROM audit_logs l LEFT JOIN users u ON u.id=l.actor_id ORDER BY l.created_at DESC LIMIT 8');
} else {
    $activityStmt = db()->prepare('SELECT l.action,l.entity_type,l.entity_id,l.created_at,u.full_name,u.role FROM audit_logs l LEFT JOIN users u ON u.id=l.actor_id WHERE l.actor_id=? ORDER BY l.created_at DESC LIMIT 8');
    $activityStmt->execute([$user['id']]);
}
$activity = $activityStmt->fetchAll();
$activityUrl = static function (array $entry) use ($operations, $finance): ?string {
    $id = (int) ($entry['entity_id'] ?? 0);
    if ($id < 1) return null;
    switch ($entry['entity_type']) {
        case 'collection_request': return $operations ? BASE_URL . '/admin/request.php?id=' . $id : null;
        case 'collection_job': return $operations ? BASE_URL . '/admin/job.php?id=' . $id : null;
        case 'invoice': return $finance ? BASE_URL . '/admin/invoice.php?id=' . $id : null;
        case 'payment': return $finance ? BASE_URL . '/admin/payments.php#payment-' . $id : null;
        case 'ticket': return $operations ? BASE_URL . '/admin/ticket.php?id=' . $id : null;
        case 'team': return $operations ? BASE_URL . '/admin/teams.php' : null;
        case 'vehicle': return $operations ? BASE_URL . '/admin/vehicles.php#vehicle-' . $id : null;
        case 'user':
            if (!$operations) return null;
            $anchor = ($entry['role'] ?? '') === 'customer' ? 'customer-' : 'staff-';
            return BASE_URL . '/admin/users.php#' . $anchor . $id;
        default: return null;
    }
};

$renderChart = static function (array $series, string $type): string {
    $values = array_map(static fn(array $point): float => (float) $point['value'], $series);
    $maximum = max($values ?: [0]);
    $count = max(1, count($series));
    $step = 700 / $count;
    $barWidth = min(34, max(5, $step * 0.62));
    $output = '<svg class="dashboard-chart" viewBox="0 0 740 230" role="img" aria-label="' . e($type === 'money' ? 'Confirmed revenue by date' : 'Collection requests by date') . '">';
    foreach ([36, 76, 116, 156] as $y) {
        $output .= '<line class="chart-grid-line" x1="20" y1="' . $y . '" x2="730" y2="' . $y . '"></line>';
    }
    foreach ($series as $index => $point) {
        $x = 20 + ($index * $step) + (($step - $barWidth) / 2);
        $height = $maximum > 0 ? max(3, (int) round(((float) $point['value'] / $maximum) * 112)) : 3;
        $y = 156 - $height;
        $label = e($point['label']);
        $valueText = $type === 'money' ? e(format_money((string) $point['value'])) : number_format((int) $point['value']);
        $output .= '<g><title>' . $label . ': ' . $valueText . '</title><rect class="chart-bar-shape ' . ($type === 'money' ? 'chart-bar-gold' : '') . '" x="' . (int) round($x) . '" y="' . $y . '" width="' . (int) round($barWidth) . '" height="' . $height . '" rx="4"></rect>';
        if ($count <= 12 || $index % 5 === 0 || $index === $count - 1) {
            $output .= '<text class="chart-axis-label" x="' . (int) round($x + ($barWidth / 2)) . '" y="184" text-anchor="middle">' . $label . '</text>';
        }
        $output .= '</g>';
    }
    return $output . '</svg>';
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin dashboard | <?=e(APP_NAME)?></title>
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
      <a class="brand" href="<?=e(BASE_URL)?>/admin/index.php">
        <img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm">
        <span class="brand-context">Admin portal</span>
      </a>
      <button class="sidebar-collapse-toggle" type="button" data-sidebar-collapse aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar"><span aria-hidden="true" data-sidebar-collapse-icon>‹</span></button>
    </div>
    <nav class="dashboard-primary-nav" aria-label="Primary navigation">
      <a class="dashboard-primary-link" aria-current="page" href="<?=e(BASE_URL)?>/admin/index.php">Dashboard</a>
      <?php if($operations):?>
      <a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/admin/requests.php">Requests<?php if($pendingRequests):?><span class="nav-count" title="<?=$pendingRequests?> requests pending review"><?=$pendingRequests?></span><?php endif?></a>
      <a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/admin/schedule.php">Schedule<?php if($unassignedJobs):?><span class="nav-count" title="<?=$unassignedJobs?> jobs awaiting assignment"><?=$unassignedJobs?></span><?php endif?></a>
      <?php endif?>
      <?php if($finance):?><a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/admin/payments.php">Payments<?php if($pendingPayments):?><span class="nav-count" title="<?=$pendingPayments?> payments awaiting reconciliation"><?=$pendingPayments?></span><?php endif?></a><?php endif?>
    </nav>
  </header>
  <aside class="app-sidebar" id="dashboard-sidebar">
    <button class="sidebar-mobile-close" type="button" data-sidebar-mobile-close aria-label="Close navigation" title="Close navigation"><span aria-hidden="true">×</span></button>
    <nav class="app-nav" aria-label="Administrator navigation">
      <a class="nav-link sidebar-home-link" aria-current="page" href="<?=e(BASE_URL)?>/admin/index.php"><span class="nav-icon" aria-hidden="true">▦</span><span class="nav-label">Dashboard</span></a>
      <?php if($operations):?>
      <a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/admin/requests.php"><span class="nav-icon" aria-hidden="true">RQ</span><span class="nav-label">Requests</span><?php if($pendingRequests):?><span class="nav-count" title="<?=$pendingRequests?> requests pending review"><?=$pendingRequests?></span><?php endif?></a>
      <a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/admin/schedule.php"><span class="nav-icon" aria-hidden="true">SC</span><span class="nav-label">Schedule</span><?php if($unassignedJobs):?><span class="nav-count" title="<?=$unassignedJobs?> jobs awaiting assignment"><?=$unassignedJobs?></span><?php endif?></a>
      <?php endif?>
      <?php if($finance):?><a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/admin/payments.php"><span class="nav-icon" aria-hidden="true">PM</span><span class="nav-label">Payments</span><?php if($pendingPayments):?><span class="nav-count" title="<?=$pendingPayments?> payments awaiting reconciliation"><?=$pendingPayments?></span><?php endif?></a><?php endif?>
      <?php if($operations):?>
      <details class="nav-section" open><summary><span class="nav-icon" aria-hidden="true">↻</span><span class="nav-label">Operations</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/teams.php"><span class="nav-icon" aria-hidden="true">TM</span><span class="nav-label">Teams</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/vehicles.php"><span class="nav-icon" aria-hidden="true">VH</span><span class="nav-label">Vehicles</span></a>
      </details>
      <details class="nav-section"><summary><span class="nav-icon" aria-hidden="true">?</span><span class="nav-label">Customer support</span><span class="nav-chevron">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/tickets.php"><span class="nav-icon" aria-hidden="true">SP</span><span class="nav-label">Support tickets</span><?php if($openTickets):?><span class="nav-count"><?=$openTickets?></span><?php endif?></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/call-list.php"><span class="nav-icon" aria-hidden="true">☎</span><span class="nav-label">Call list</span></a>
      </details>
      <?php endif?>
      <?php if($finance):?>
      <details class="nav-section" <?=$role==='finance'?'open':''?>><summary><span class="nav-icon" aria-hidden="true">$</span><span class="nav-label">Finance</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/invoices.php"><span class="nav-icon" aria-hidden="true">IN</span><span class="nav-label">Invoices</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/credits.php"><span class="nav-icon" aria-hidden="true">CR</span><span class="nav-label">Credit notes & refunds</span></a>
        <?php if($role==='finance'):?><a class="nav-link" href="<?=e(BASE_URL)?>/admin/tickets.php"><span class="nav-icon" aria-hidden="true">ST</span><span class="nav-label">Billing support</span></a><?php endif?>
      </details>
      <?php endif?>
      <?php if($role==='super_admin'):?>
      <details class="nav-section"><summary><span class="nav-icon" aria-hidden="true">⚙</span><span class="nav-label">Administration</span><span class="nav-chevron">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/accounts.php"><span class="nav-icon" aria-hidden="true">AC</span><span class="nav-label">Accounts</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/properties.php"><span class="nav-icon" aria-hidden="true">PR</span><span class="nav-label">Properties</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/services.php"><span class="nav-icon" aria-hidden="true">SV</span><span class="nav-label">Services & prices</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/areas.php"><span class="nav-icon" aria-hidden="true">AR</span><span class="nav-label">Service areas</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/capacity.php"><span class="nav-icon" aria-hidden="true">CP</span><span class="nav-label">Capacity</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/users.php"><span class="nav-icon" aria-hidden="true">US</span><span class="nav-label">Users</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/settings.php"><span class="nav-icon" aria-hidden="true">ST</span><span class="nav-label">Settings</span></a>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/audit.php"><span class="nav-icon" aria-hidden="true">LG</span><span class="nav-label">Audit log</span></a>
      </details>
      <?php endif?>
      <details class="nav-section"><summary><span class="nav-icon" aria-hidden="true">▤</span><span class="nav-label">Reports</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/admin/reports.php"><span class="nav-icon" aria-hidden="true">RP</span><span class="nav-label">Operational reports</span></a>
      </details>
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <span class="profile-avatar" aria-hidden="true"><?=e(strtoupper(substr($user['full_name'],0,1)))?></span>
        <span class="sidebar-user-meta"><strong><?=e($user['full_name'])?></strong><small><?=e($roleLabel)?></small></span>
      </div>
      <nav class="sidebar-footer-nav" aria-label="Account links">
        <a href="<?=e(BASE_URL)?>/contact.php" title="Help and support"><span class="nav-icon" aria-hidden="true">SP</span><span>Help and support</span></a>
        <a href="<?=e(BASE_URL)?>/auth/change-password.php" title="Change password"><span class="nav-icon" aria-hidden="true">PW</span><span>Change password</span></a>
        <a href="<?=e(BASE_URL)?>/auth/logout.php" title="Sign out"><span class="nav-icon" aria-hidden="true">↪</span><span>Sign out</span></a>
      </nav>
    </div>
  </aside>
  <main class="app-main">
    <header class="dashboard-topbar">
      <div class="dashboard-heading">
        <div>
          <p class="dashboard-kicker">Kifaru operations</p>
          <h1>Good <?=e((int)date('G')<12?'morning':((int)date('G')<18?'afternoon':'evening'))?>, <?=e(explode(' ',$user['full_name'])[0])?></h1>
          <p><?=e(format_date($todayString,'l, j F Y'))?> · <?=e($roleLabel)?> overview</p>
        </div>
      </div>
      <div class="dashboard-tools">
        <div class="dashboard-search" data-global-search data-search-endpoint="<?=e(BASE_URL)?>/admin/search.php">
          <label class="sr-only" for="dashboard-search-input">Search customers, requests, invoices, payments, vehicles or staff</label>
          <span class="search-icon" aria-hidden="true">⌕</span>
          <input id="dashboard-search-input" type="search" placeholder="Search anything..." autocomplete="off" aria-controls="dashboard-search-results" aria-expanded="false">
          <kbd>Ctrl K</kbd>
          <div class="search-results" id="dashboard-search-results" data-search-results hidden aria-live="polite">
            <p class="search-empty">Search customers, requests, invoices, payments, vehicles or staff.</p>
          </div>
        </div>
        <details class="toolbar-menu notification-menu">
          <summary aria-label="Notifications"><span aria-hidden="true">♧</span><span class="toolbar-label">Updates</span><?php if($notificationCount):?><span class="toolbar-count"><?=$notificationCount?></span><?php endif?></summary>
          <div class="toolbar-popover"><strong>Notifications</strong><?php if(!$notifications):?><p class="muted">You’re all caught up.</p><?php else:?><ul><?php foreach($notifications as$n):?><li><span><?=e($n['message'])?></span><small><?=e(format_date($n['created_at'],'j M, H:i'))?></small><?php if($n['link']):?><a href="<?=e(BASE_URL)?>/<?=e(ltrim($n['link'],'/'))?>">Open update</a><?php endif?></li><?php endforeach?></ul><?php endif?></div>
        </details>
      </div>
    </header>

    <?php if($rangeError):?><p class="alert error" role="alert"><?=e($rangeError)?></p><?php endif?>
    <section class="dashboard-welcome">
      <div><span class="eyebrow">Dashboard overview</span><h2>Today at a glance</h2><p>Live totals and actions for the teams and services you manage.</p></div>
      <span class="live-status"><span aria-hidden="true"></span>Updated live</span>
    </section>

    <section class="dashboard-grid dashboard-metrics" aria-label="Operations and finance metrics">
      <?php foreach($cards as$card):?>
        <a class="metric-card metric-link" href="<?=e($card['url'])?>">
          <span class="metric-icon" aria-hidden="true"><?=e($card['icon'])?></span>
          <span class="metric-label"><?=e($card['label'])?></span>
          <strong><?=e($card['value'])?></strong>
          <span class="metric-detail"><?=e($card['detail'])?></span>
          <span class="metric-open">View details <span aria-hidden="true">→</span></span>
        </a>
      <?php endforeach?>
    </section>

    <section class="dashboard-section">
      <div class="section-toolbar">
        <div><h2>Performance</h2><p>Collection and finance activity for <?=e($periodLabel)?>.</p></div>
        <form class="dashboard-range-form" method="get">
          <label><span class="sr-only">Date range</span><select name="period" data-period-select>
            <option value="today" <?=$period==='today'?'selected':''?>>Today</option>
            <option value="week" <?=$period==='week'?'selected':''?>>This week</option>
            <option value="month" <?=$period==='month'?'selected':''?>>This month</option>
            <option value="year" <?=$period==='year'?'selected':''?>>This year</option>
            <option value="custom" <?=$period==='custom'?'selected':''?>>Custom range</option>
          </select></label>
          <div class="custom-range-fields" data-custom-range <?=$period==='custom'?'':'hidden'?>>
            <label><span class="sr-only">Start date</span><input type="date" name="start" value="<?=e($period==='custom'?($_GET['start']??$today->modify('first day of this month')->format('Y-m-d')):'')?>" max="<?=e($todayString)?>"></label>
            <label><span class="sr-only">End date</span><input type="date" name="end" value="<?=e($period==='custom'?($_GET['end']??$todayString):'')?>" max="<?=e($todayString)?>"></label>
          </div>
          <button class="button secondary" type="submit">Apply</button>
        </form>
      </div>
      <div class="dashboard-panels chart-panels">
        <?php if($operations):?>
        <article class="app-card chart-card">
          <div class="app-card-heading"><div><h3>Collection activity</h3><p>Requests created · <?=e($periodLabel)?></p></div><span class="chart-total"><?=number_format(array_sum(array_column($collectionSeries,'value')))?></span></div>
          <?=$renderChart($collectionSeries,'count')?>
          <?php if(array_sum(array_column($collectionSeries,'value'))===0):?><p class="chart-empty">No collection requests were created in this range.</p><?php endif?>
        </article>
        <?php endif?>
        <?php if($finance):?>
        <article class="app-card chart-card">
          <div class="app-card-heading"><div><h3>Revenue overview</h3><p>Confirmed payments · <?=e($periodLabel)?></p></div><span class="chart-total"><?=e(format_money((string)array_sum(array_column($revenueSeries,'value'))))?></span></div>
          <?=$renderChart($revenueSeries,'money')?>
          <?php if((float)array_sum(array_column($revenueSeries,'value'))===0.0):?><p class="chart-empty">No confirmed payments were recorded in this range.</p><?php endif?>
        </article>
        <?php endif?>
      </div>
    </section>

    <section class="dashboard-section">
      <div class="section-toolbar"><div><h2>Operations requiring attention</h2><p>Current work that may need follow-up.</p></div><span class="section-count"><?=count($attention)?> alerts</span></div>
      <?php if(!$attention):?><div class="empty-state">No priority issues right now. Your queues are clear.</div><?php else:?><div class="attention-grid"><?php foreach($attention as$item):?><article class="attention-card attention-<?=e($item['tone'])?>"><span class="attention-indicator" aria-hidden="true"></span><div><h3><?=e($item['title'])?></h3><p><?=e($item['detail'])?></p></div><a class="button secondary" href="<?=e($item['url'])?>"><?=e($item['action'])?></a></article><?php endforeach?></div><?php endif?>
    </section>

    <section class="dashboard-section">
      <div class="section-toolbar"><div><h2>Quick actions</h2><p>Jump directly into common tasks.</p></div><a href="<?=e(BASE_URL)?>/admin/reports.php">View reports →</a></div>
      <div class="quick-actions">
        <?php if($operations):?>
        <a href="<?=e(BASE_URL)?>/admin/requests.php?status=<?=e(urlencode('Pending review'))?>"><span aria-hidden="true">RQ</span><strong>Review requests</strong><small>Quotes and confirmations</small></a>
        <a href="<?=e(BASE_URL)?>/admin/schedule.php"><span aria-hidden="true">SC</span><strong>Schedule a job</strong><small>Assign teams and vehicles</small></a>
        <a href="<?=e(BASE_URL)?>/admin/teams.php"><span aria-hidden="true">TM</span><strong>Manage teams</strong><small>Check field coverage</small></a>
        <?php endif?>
        <?php if($finance):?>
        <a href="<?=e(BASE_URL)?>/admin/invoices.php"><span aria-hidden="true">IN</span><strong>Create invoice</strong><small>Issue an account charge</small></a>
        <a href="<?=e(BASE_URL)?>/admin/payments.php"><span aria-hidden="true">PM</span><strong>Record payment</strong><small>Reconcile a transaction</small></a>
        <?php endif?>
        <?php if($role==='super_admin'):?><a href="<?=e(BASE_URL)?>/admin/users.php"><span aria-hidden="true">US</span><strong>Manage users</strong><small>Customers and staff access</small></a><?php endif?>
      </div>
    </section>

    <section class="dashboard-panels activity-panels">
      <article class="app-card">
        <div class="app-card-heading"><div><h2>Recent activity</h2><p>Latest recorded changes</p></div><?php if($role==='super_admin'):?><a href="<?=e(BASE_URL)?>/admin/audit.php">Audit log →</a><?php endif?></div>
        <?php if(!$activity):?><div class="empty-state">No recent activity has been recorded.</div><?php else:?><ul class="activity-list"><?php foreach($activity as$entry):$link=$activityUrl($entry);?><li><span class="activity-dot" aria-hidden="true"></span><div><strong><?=e(ucfirst(str_replace('_',' ',$entry['action'])))?></strong><small><?=e($entry['full_name']??'System')?> · <?=e(format_date($entry['created_at'],'j M, H:i'))?></small></div><?php if($link):?><a href="<?=e($link)?>" aria-label="Open related record">Open</a><?php endif?></li><?php endforeach?></ul><?php endif?>
      </article>
      <article class="app-card">
        <div class="app-card-heading"><div><h2>Recent updates</h2><p>Notifications for your account</p></div><span class="section-count"><?=$notificationCount?> unread</span></div>
        <?php if(!$notifications):?><div class="empty-state">You’re all caught up.</div><?php else:?><ul class="activity-list"><?php foreach($notifications as$n):?><li><span class="activity-dot" aria-hidden="true"></span><div><strong><?=e($n['message'])?></strong><small><?=e(format_date($n['created_at'],'j M, H:i'))?></small></div><?php if($n['link']):?><a href="<?=e(BASE_URL)?>/<?=e(ltrim($n['link'],'/'))?>">Open</a><?php endif?></li><?php endforeach?></ul><?php endif?>
      </article>
    </section>
  </main>
</div>
</body>
</html>
