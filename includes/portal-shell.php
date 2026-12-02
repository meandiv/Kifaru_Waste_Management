<?php
$portal = basename(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
if (!in_array($portal, ['admin', 'customer', 'staff'], true)) {
    throw new RuntimeException('The shared portal shell can only be used by portal pages.');
}

$user = current_user();
$role = (string) ($user['role'] ?? '');
$currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = rtrim(BASE_URL, '/');
$portalUrl = static function (string $path) use ($baseUrl): string {
    return $baseUrl . '/' . ltrim($path, '/');
};
$homePath = $portal . '/index.php';
$homeUrl = $portalUrl($homePath);
$isOperations = in_array($role, ['super_admin', 'operations'], true);
$isFinance = in_array($role, ['super_admin', 'finance'], true);
$roleLabels = [
    'super_admin' => 'Administrator',
    'operations' => 'Operations',
    'finance' => 'Finance',
    'customer' => 'Customer',
    'field_staff' => 'Field staff',
];
$roleLabel = $roleLabels[$role] ?? 'Portal user';
$portalLabels = [
    'admin' => 'Admin portal',
    'customer' => 'Customer portal',
    'staff' => 'Field team',
];
$portalLabel = $portalLabels[$portal];
$pageAliases = [
    'admin' => [
        'requests.php' => ['request.php'],
        'schedule.php' => ['job.php'],
        'invoices.php' => ['invoice.php'],
        'tickets.php' => ['ticket.php'],
    ],
    'customer' => [
        'requests.php' => ['job.php'],
        'invoices.php' => ['invoice.php'],
        'payments.php' => ['receipt.php'],
        'tickets.php' => ['ticket.php'],
    ],
    'staff' => [
        'index.php' => ['job.php'],
    ],
];
$isCurrentPage = static function (string $url) use ($currentPage, $pageAliases, $portal): bool {
    $targetPage = basename((string) parse_url($url, PHP_URL_PATH));
    return $targetPage === $currentPage
        || in_array($currentPage, $pageAliases[$portal][$targetPage] ?? [], true);
};
$renderSidebarLink = static function (array $item, string $extraClass = 'nav-link') use ($isCurrentPage): string {
    $current = $isCurrentPage($item['url']) ? ' aria-current="page"' : '';
    return '<a class="' . e($extraClass) . '"' . $current . ' href="' . e($item['url']) . '">'
        . '<span class="nav-icon" aria-hidden="true">' . e($item['icon']) . '</span>'
        . '<span class="nav-label">' . e($item['label']) . '</span></a>';
};
$renderSection = static function (string $label, string $icon, array $items) use ($isCurrentPage, $renderSidebarLink): string {
    if (!$items) {
        return '';
    }
    $open = false;
    foreach ($items as $item) {
        if ($isCurrentPage($item['url'])) {
            $open = true;
            break;
        }
    }
    $html = '<details class="nav-section"' . ($open ? ' open' : '') . '><summary>'
        . '<span class="nav-icon" aria-hidden="true">' . e($icon) . '</span>'
        . '<span class="nav-label">' . e($label) . '</span>'
        . '<span class="nav-chevron" aria-hidden="true">⌄</span></summary>';
    foreach ($items as $item) {
        $html .= $renderSidebarLink($item);
    }
    return $html . '</details>';
};

$primaryLinks = [];
$sidebarGroups = [];
$homeLabel = 'Dashboard';
$navLabel = 'Administrator navigation';

if ($portal === 'admin') {
    $homeLabel = 'Dashboard';
    $primaryLinks[] = ['label' => $homeLabel, 'url' => $portalUrl('admin/index.php')];
    if ($isOperations) {
        $primaryLinks[] = ['label' => 'Requests', 'url' => $portalUrl('admin/requests.php')];
        $primaryLinks[] = ['label' => 'Schedule', 'url' => $portalUrl('admin/schedule.php')];
    }
    if ($isFinance) {
        $primaryLinks[] = ['label' => 'Payments', 'url' => $portalUrl('admin/payments.php')];
    }

    if ($isOperations) {
        $sidebarGroups[] = [
            'Operations',
            '↻',
            [
                ['label' => 'Teams', 'url' => $portalUrl('admin/teams.php'), 'icon' => 'TM'],
                ['label' => 'Vehicles', 'url' => $portalUrl('admin/vehicles.php'), 'icon' => 'VH'],
            ],
        ];
        $supportItems = [
            ['label' => 'Support tickets', 'url' => $portalUrl('admin/tickets.php'), 'icon' => 'SP'],
            ['label' => 'Call list', 'url' => $portalUrl('admin/call-list.php'), 'icon' => '☎'],
            ['label' => 'Public enquiries', 'url' => $portalUrl('admin/enquiries.php'), 'icon' => 'RQ'],
        ];
        $sidebarGroups[] = ['Customer support', '?', $supportItems];
    } elseif ($role === 'finance') {
        $sidebarGroups[] = [
            'Billing support',
            '?',
            [['label' => 'Billing tickets', 'url' => $portalUrl('admin/tickets.php'), 'icon' => 'SP']],
        ];
    }

    if ($isFinance) {
        $financeItems = [
            ['label' => 'Invoices', 'url' => $portalUrl('admin/invoices.php'), 'icon' => 'IN'],
            ['label' => 'Credit notes & refunds', 'url' => $portalUrl('admin/credits.php'), 'icon' => 'CR'],
        ];
        $sidebarGroups[] = ['Finance', '$', $financeItems];
    }

    if ($role === 'super_admin') {
        $managementItems = [
            ['label' => 'Accounts', 'url' => $portalUrl('admin/accounts.php'), 'icon' => 'AC'],
            ['label' => 'Properties', 'url' => $portalUrl('admin/properties.php'), 'icon' => 'PR'],
            ['label' => 'Services & prices', 'url' => $portalUrl('admin/services.php'), 'icon' => 'SV'],
            ['label' => 'Service areas', 'url' => $portalUrl('admin/areas.php'), 'icon' => 'AR'],
            ['label' => 'Capacity', 'url' => $portalUrl('admin/capacity.php'), 'icon' => 'CP'],
            ['label' => 'Users', 'url' => $portalUrl('admin/users.php'), 'icon' => 'US'],
            ['label' => 'Settings', 'url' => $portalUrl('admin/settings.php'), 'icon' => 'ST'],
            ['label' => 'Audit log', 'url' => $portalUrl('admin/audit.php'), 'icon' => 'LG'],
        ];
        $sidebarGroups[] = ['Administration', '⚙', $managementItems];
    } elseif ($role === 'operations') {
        $sidebarGroups[] = [
            'Administration',
            '⚙',
            [
                ['label' => 'Accounts', 'url' => $portalUrl('admin/accounts.php'), 'icon' => 'AC'],
                ['label' => 'Invoices', 'url' => $portalUrl('admin/invoices.php'), 'icon' => 'IN'],
                ['label' => 'Properties', 'url' => $portalUrl('admin/properties.php'), 'icon' => 'PR'],
                ['label' => 'Capacity', 'url' => $portalUrl('admin/capacity.php'), 'icon' => 'CP'],
                ['label' => 'Users', 'url' => $portalUrl('admin/users.php'), 'icon' => 'US'],
            ],
        ];
    } elseif ($role === 'finance') {
        $sidebarGroups[] = [
            'Accounts',
            '⌂',
            [['label' => 'Properties', 'url' => $portalUrl('admin/properties.php'), 'icon' => 'PR']],
        ];
    }

    $reportItems = [['label' => 'Operational reports', 'url' => $portalUrl('admin/reports.php'), 'icon' => 'RP']];
    if ($role === 'finance') {
        $reportItems[0]['label'] = 'Financial reports';
    }
    $sidebarGroups[] = ['Reports', '▤', $reportItems];
} elseif ($portal === 'customer') {
    $homeLabel = 'Overview';
    $navLabel = 'Customer navigation';
    $primaryLinks = [
        ['label' => $homeLabel, 'url' => $portalUrl('customer/index.php')],
        ['label' => 'Requests', 'url' => $portalUrl('customer/requests.php')],
        ['label' => 'Payments', 'url' => $portalUrl('customer/payments.php')],
        ['label' => 'Request collection', 'url' => $portalUrl('customer/request-new.php')],
    ];
    $sidebarGroups[] = [
        'My account',
        '⌂',
        [
            ['label' => 'Properties', 'url' => $portalUrl('customer/properties.php'), 'icon' => 'PR'],
            ['label' => 'Invoices', 'url' => $portalUrl('customer/invoices.php'), 'icon' => 'IN'],
        ],
    ];
    $sidebarGroups[] = [
        'Support',
        '?',
        [
            ['label' => 'Support tickets', 'url' => $portalUrl('customer/tickets.php'), 'icon' => 'SP'],
            ['label' => 'My profile', 'url' => $portalUrl('customer/profile.php'), 'icon' => 'ME'],
            ['label' => 'Contact Kifaru', 'url' => $portalUrl('contact.php'), 'icon' => '☎'],
        ],
    ];
} else {
    $homeLabel = 'My jobs';
    $navLabel = 'Field staff navigation';
    $primaryLinks = [
        ['label' => $homeLabel, 'url' => $portalUrl('staff/index.php')],
        ['label' => 'Report a problem', 'url' => $portalUrl('staff/report-issue.php')],
    ];
    $sidebarGroups[] = [
        'My account',
        'ME',
        [['label' => 'Change password', 'url' => $portalUrl('auth/change-password.php'), 'icon' => 'PW']],
    ];
}

$homeItem = ['label' => $homeLabel, 'url' => $homeUrl, 'icon' => '▦'];
$helpUrl = $portal === 'customer' ? $portalUrl('customer/tickets.php') : $portalUrl('contact.php');
$fullName = (string) ($user['full_name'] ?? 'Portal user');
$initial = strtoupper(substr($fullName, 0, 1));
?>
<div class="app-shell dashboard-layout" data-dashboard-layout>
  <button class="app-sidebar-backdrop" type="button" aria-label="Close navigation" data-sidebar-backdrop></button>
  <header class="dashboard-global-nav">
    <div class="dashboard-nav-brand">
      <button class="mobile-sidebar-toggle" type="button" data-sidebar-mobile-toggle aria-controls="dashboard-sidebar" aria-expanded="false"><span aria-hidden="true">☰</span><span class="sr-only">Open navigation</span></button>
      <a class="brand" href="<?=e($homeUrl)?>">
        <img class="brand-logo" src="<?=e($baseUrl)?>/assets/kifaru-logo.svg" alt="Kifaru Waste Solutions Firm">
        <span class="brand-context"><?=e($portalLabel)?></span>
      </a>
      <button class="sidebar-collapse-toggle" type="button" data-sidebar-collapse aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar"><span aria-hidden="true" data-sidebar-collapse-icon>‹</span></button>
    </div>
    <nav class="dashboard-primary-nav" aria-label="Primary navigation">
      <?php foreach ($primaryLinks as $link): ?>
        <a class="dashboard-primary-link"<?=$isCurrentPage($link['url']) ? ' aria-current="page"' : ''?> href="<?=e($link['url'])?>"><?=e($link['label'])?></a>
      <?php endforeach; ?>
    </nav>
  </header>
  <aside class="app-sidebar" id="dashboard-sidebar">
    <button class="sidebar-mobile-close" type="button" data-sidebar-mobile-close aria-label="Close navigation" title="Close navigation"><span aria-hidden="true">×</span></button>
    <nav class="app-nav" aria-label="<?=e($navLabel)?>">
      <?=$renderSidebarLink($homeItem, 'nav-link sidebar-home-link')?>
      <?php foreach ($primaryLinks as $link): ?>
        <?php if ($link['url'] !== $homeUrl): ?>
          <?=$renderSidebarLink(['label' => $link['label'], 'url' => $link['url'], 'icon' => $link['label'] === 'Requests' ? 'RQ' : ($link['label'] === 'Schedule' ? 'SC' : ($link['label'] === 'Payments' ? 'PM' : ($link['label'] === 'Request collection' ? '+' : 'SP')))], 'nav-link sidebar-primary-link')?>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php foreach ($sidebarGroups as $group): ?>
        <?=$renderSection($group[0], $group[1], $group[2])?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <span class="profile-avatar" aria-hidden="true"><?=e($initial)?></span>
        <span class="sidebar-user-meta"><strong><?=e($fullName)?></strong><small><?=e($roleLabel)?></small></span>
      </div>
      <nav class="sidebar-footer-nav" aria-label="Account links">
        <a href="<?=e($helpUrl)?>" title="Help and support"><span class="nav-icon" aria-hidden="true">SP</span><span>Help and support</span></a>
        <a href="<?=e($portalUrl('auth/change-password.php'))?>" title="Change password"><span class="nav-icon" aria-hidden="true">PW</span><span>Change password</span></a>
        <a href="<?=e($portalUrl('auth/logout.php'))?>" title="Sign out"><span class="nav-icon" aria-hidden="true">↪</span><span>Sign out</span></a>
      </nav>
    </div>
  </aside>
  <script src="<?=e($baseUrl)?>/assets/dashboard.js"></script>
