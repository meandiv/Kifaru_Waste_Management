<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';
require_role(['field_staff']);

$user = current_user();
$uid = (int) $user['id'];
$nonce = csp_nonce();
$memberJoin = 'JOIN team_members tm ON tm.team_id=ja.team_id AND tm.user_id=? AND tm.starts_on<=CURRENT_DATE AND (tm.ends_on IS NULL OR tm.ends_on>=CURRENT_DATE)';
$activeStatuses = "'Assigned','En route','Arrived','Collected'";
$countStmt = db()->prepare("SELECT COUNT(DISTINCT j.id) FROM job_assignments ja JOIN collection_jobs j ON j.id=ja.job_id $memberJoin WHERE ja.ended_at IS NULL AND j.status IN ($activeStatuses)");
$countStmt->execute([$uid]);
$activeJobs = (int) $countStmt->fetchColumn();
$todayStmt = db()->prepare("SELECT COUNT(DISTINCT j.id) FROM job_assignments ja JOIN collection_jobs j ON j.id=ja.job_id $memberJoin WHERE ja.ended_at IS NULL AND DATE(j.scheduled_at)=CURRENT_DATE AND j.status IN ($activeStatuses)");
$todayStmt->execute([$uid]);
$todayJobs = (int) $todayStmt->fetchColumn();
$completedStmt = db()->prepare("SELECT COUNT(DISTINCT j.id) FROM job_assignments ja JOIN collection_jobs j ON j.id=ja.job_id $memberJoin WHERE j.status='Completed' AND j.completed_at>=DATE_SUB(CURRENT_DATE,INTERVAL WEEKDAY(CURRENT_DATE) DAY) AND j.completed_at<DATE_ADD(CURRENT_DATE,INTERVAL 1 DAY)");
$completedStmt->execute([$uid]);
$completedJobs = (int) $completedStmt->fetchColumn();
$stmt = db()->prepare("SELECT j.id,j.job_number,j.status,j.scheduled_at,r.request_number,p.name property_name,p.landmark,p.access_instructions,t.name team_name,v.registration
 FROM job_assignments ja JOIN collection_jobs j ON j.id=ja.job_id
 JOIN collection_requests r ON r.id=j.request_id JOIN properties p ON p.id=r.property_id
 JOIN collection_teams t ON t.id=ja.team_id LEFT JOIN vehicles v ON v.id=ja.vehicle_id
 $memberJoin WHERE ja.ended_at IS NULL AND j.status IN ($activeStatuses)
 ORDER BY j.scheduled_at,j.id");
$stmt->execute([$uid]);
$jobs = $stmt->fetchAll();
$cards = [
    ['label' => 'My active jobs', 'value' => $activeJobs, 'detail' => 'Assigned to your current team', 'url' => '#assigned-jobs', 'icon' => 'JB'],
    ['label' => 'Scheduled today', 'value' => $todayJobs, 'detail' => format_date(date('Y-m-d'), 'l, j M'), 'url' => '#assigned-jobs', 'icon' => 'TD'],
    ['label' => 'Completed this week', 'value' => $completedJobs, 'detail' => 'Since the start of this week', 'url' => '#assigned-jobs', 'icon' => 'OK'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Field team dashboard | <?=e(APP_NAME)?></title>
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
      <a class="brand" href="<?=e(BASE_URL)?>/staff/index.php">
        <img class="brand-logo" src="<?=e(BASE_URL)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm">
        <span class="brand-context">Field team</span>
      </a>
      <button class="sidebar-collapse-toggle" type="button" data-sidebar-collapse aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar"><span aria-hidden="true" data-sidebar-collapse-icon>‹</span></button>
    </div>
    <nav class="dashboard-primary-nav" aria-label="Primary navigation">
      <a class="dashboard-primary-link" aria-current="page" href="<?=e(BASE_URL)?>/staff/index.php">My jobs</a>
      <a class="dashboard-primary-link" href="<?=e(BASE_URL)?>/staff/report-issue.php">Report a problem</a>
    </nav>
  </header>
  <aside class="app-sidebar" id="dashboard-sidebar">
    <button class="sidebar-mobile-close" type="button" data-sidebar-mobile-close aria-label="Close navigation" title="Close navigation"><span aria-hidden="true">×</span></button>
    <nav class="app-nav" aria-label="Field staff navigation">
      <a class="nav-link sidebar-home-link" aria-current="page" href="<?=e(BASE_URL)?>/staff/index.php"><span class="nav-icon" aria-hidden="true">▦</span><span class="nav-label">My jobs</span></a>
      <a class="nav-link sidebar-primary-link" href="<?=e(BASE_URL)?>/staff/report-issue.php"><span class="nav-icon" aria-hidden="true">!</span><span class="nav-label">Report a problem</span></a>
      <details class="nav-section" open><summary><span class="nav-icon" aria-hidden="true">ME</span><span class="nav-label">My account</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
        <a class="nav-link" href="<?=e(BASE_URL)?>/auth/change-password.php"><span class="nav-icon" aria-hidden="true">PW</span><span class="nav-label">Change password</span></a>
      </details>
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <span class="profile-avatar" aria-hidden="true"><?=e(strtoupper(substr($user['full_name'],0,1)))?></span>
        <span class="sidebar-user-meta"><strong><?=e($user['full_name'])?></strong><small>Field staff</small></span>
      </div>
      <nav class="sidebar-footer-nav" aria-label="Account links">
        <a href="<?=e(BASE_URL)?>/contact.php" title="Help and support"><span class="nav-icon" aria-hidden="true">SP</span><span>Help and support</span></a>
        <a href="<?=e(BASE_URL)?>/auth/logout.php" title="Sign out"><span class="nav-icon" aria-hidden="true">↪</span><span>Sign out</span></a>
      </nav>
    </div>
  </aside>
  <main class="app-main">
    <header class="dashboard-topbar staff-topbar">
      <div class="dashboard-heading">
        <div><p class="dashboard-kicker">Field team</p><h1>Good <?=e((int)date('G')<12?'morning':((int)date('G')<18?'afternoon':'evening'))?>, <?=e(explode(' ',$user['full_name'])[0])?></h1><p><?=e(format_date(date('Y-m-d'),'l, j F Y'))?> · Your assigned collection work</p></div>
      </div>
    </header>

    <section class="dashboard-welcome staff-welcome">
      <div><span class="eyebrow">Daily field operations</span><h2>Plan the route. Record every pickup.</h2><p>Open each job for property access notes, status updates and collection evidence.</p></div>
      <span class="live-status"><span aria-hidden="true"></span>Assignment status is current</span>
    </section>

    <section class="dashboard-grid dashboard-metrics" aria-label="My work summary">
      <?php foreach($cards as$card):?><a class="metric-card metric-link" href="<?=e($card['url'])?>"><span class="metric-icon" aria-hidden="true"><?=e($card['icon'])?></span><span class="metric-label"><?=e($card['label'])?></span><strong><?=e(number_format($card['value']))?></strong><span class="metric-detail"><?=e($card['detail'])?></span><span class="metric-open">View jobs <span aria-hidden="true">→</span></span></a><?php endforeach?>
    </section>

    <section class="dashboard-section" id="assigned-jobs">
      <div class="section-toolbar"><div><h2>My assigned jobs</h2><p>Only current assignments for your active team membership are shown.</p></div><span class="section-count"><?=count($jobs)?> active</span></div>
      <?php if(!$jobs):?><div class="empty-state"><strong>No active jobs are assigned to your team.</strong><p>New assignments will appear here. Contact operations if you expected a job today.</p><a class="button secondary" href="<?=e(BASE_URL)?>/staff/report-issue.php">Report an issue</a></div><?php else:?><div class="staff-job-grid"><?php foreach($jobs as$job):?><article class="staff-job-card"><div class="staff-job-top"><span class="status-pill"><?=e($job['status'])?></span><span><?=e($job['team_name'])?></span></div><h3><?=e($job['job_number'])?></h3><p class="staff-job-request">Request <?=e($job['request_number'])?></p><dl><div><dt>Property</dt><dd><?=e($job['property_name'])?></dd></div><div><dt>Landmark</dt><dd><?=e($job['landmark'])?></dd></div><div><dt>Scheduled</dt><dd><?=e(format_date($job['scheduled_at'],'j M Y · H:i'))?></dd></div><div><dt>Vehicle</dt><dd><?=e($job['registration']??'No vehicle assigned')?></dd></div></dl><?php if($job['access_instructions']):?><p class="staff-access-note"><strong>Access:</strong> <?=e($job['access_instructions'])?></p><?php endif?><a class="button" href="<?=e(BASE_URL)?>/staff/job.php?id=<?=(int)$job['id']?>">Open job details <span aria-hidden="true">→</span></a></article><?php endforeach?></div><?php endif?>
    </section>
  </main>
</div>
</body>
</html>
