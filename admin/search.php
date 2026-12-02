<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';
require_role(['super_admin','operations','finance']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$term = trim((string) ($_GET['q'] ?? ''));
$term = substr($term, 0, 100);
if (strlen($term) < 2) {
    echo json_encode(['groups' => []]);
    exit;
}

$term = trim(str_replace(['%', '_'], '', $term));
if (strlen($term) < 2) {
    echo json_encode(['groups' => []]);
    exit;
}
$pattern = $term . '%';
$digits = preg_replace('/\D/', '', $term) ?? '';
$phonePattern = $pattern;
if (str_starts_with($digits, '0') && strlen($digits) > 1) {
    $phonePattern = '+254' . substr($digits, 1) . '%';
} elseif (str_starts_with($digits, '254')) {
    $phonePattern = '+' . $digits . '%';
} elseif (preg_match('/^[17]\d+$/', $digits)) {
    $phonePattern = '+254' . $digits . '%';
}

$role = (string) current_user()['role'];
$operations = in_array($role, ['super_admin', 'operations'], true);
$finance = in_array($role, ['super_admin', 'finance'], true);
$groups = [];
$search = static function (string $sql, array $params): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
};
$addGroup = static function (string $label, array $items) use (&$groups): void {
    if ($items) {
        $groups[] = ['label' => $label, 'items' => $items];
    }
};

if ($operations) {
    $rows = $search(
        "SELECT u.id,u.full_name,u.phone,MAX(a.account_number) account_number,MAX(a.name) account_name,MAX(p.name) property_name
         FROM users u
         LEFT JOIN account_users au ON au.user_id=u.id
         LEFT JOIN accounts a ON a.id=au.account_id
         LEFT JOIN account_properties ap ON ap.account_id=a.id
         LEFT JOIN properties p ON p.id=ap.property_id
         LEFT JOIN estates e ON e.id=p.estate_id
         WHERE u.role='customer' AND u.status='active' AND u.deleted_at IS NULL
           AND (u.full_name LIKE ? OR u.phone LIKE ? OR a.name LIKE ? OR a.account_number LIKE ? OR p.name LIKE ? OR e.name LIKE ?)
         GROUP BY u.id,u.full_name,u.phone
         ORDER BY u.full_name LIMIT 6",
        [$pattern, $phonePattern, $pattern, $pattern, $pattern, $pattern]
    );
    $addGroup('Customers', array_map(static function (array $row): array {
        $details = array_filter([$row['phone'], $row['account_number'], $row['property_name']]);
        return [
            'title' => $row['full_name'],
            'detail' => implode(' · ', $details),
            'url' => BASE_URL . '/admin/users.php#customer-' . (int) $row['id'],
        ];
    }, $rows));

    $rows = $search(
        "SELECT r.id,r.request_number,r.status,a.name account_name,p.name property_name
         FROM collection_requests r
         JOIN accounts a ON a.id=r.account_id
         JOIN properties p ON p.id=r.property_id
         LEFT JOIN estates e ON e.id=p.estate_id
         WHERE r.request_number LIKE ? OR a.name LIKE ? OR a.account_number LIKE ? OR p.name LIKE ? OR e.name LIKE ?
         ORDER BY r.created_at DESC LIMIT 6",
        [$pattern, $pattern, $pattern, $pattern, $pattern]
    );
    $addGroup('Collection requests', array_map(static function (array $row): array {
        return [
            'title' => $row['request_number'],
            'detail' => $row['account_name'] . ' · ' . $row['property_name'] . ' · ' . $row['status'],
            'url' => BASE_URL . '/admin/request.php?id=' . (int) $row['id'],
        ];
    }, $rows));

    $rows = $search(
        "SELECT id,registration,type,status FROM vehicles
         WHERE registration LIKE ? OR type LIKE ? ORDER BY registration LIMIT 6",
        [$pattern, $pattern]
    );
    $addGroup('Vehicles', array_map(static function (array $row): array {
        return [
            'title' => $row['registration'],
            'detail' => $row['type'] . ' · ' . $row['status'],
            'url' => BASE_URL . '/admin/vehicles.php#vehicle-' . (int) $row['id'],
        ];
    }, $rows));

    $rows = $search(
        "SELECT id,full_name,phone,role FROM users
         WHERE role IN ('super_admin','operations','finance','field_staff')
           AND status='active' AND deleted_at IS NULL AND (full_name LIKE ? OR phone LIKE ?)
         ORDER BY full_name LIMIT 6",
        [$pattern, $phonePattern]
    );
    $addGroup('Staff', array_map(static function (array $row): array {
        return [
            'title' => $row['full_name'],
            'detail' => $row['role'] . ' · ' . $row['phone'],
            'url' => BASE_URL . '/admin/users.php#staff-' . (int) $row['id'],
        ];
    }, $rows));
}

if ($finance) {
    $rows = $search(
        "SELECT i.id,i.invoice_number,i.status,a.name account_name,a.account_number
         FROM invoices i JOIN accounts a ON a.id=i.account_id
         WHERE i.invoice_number LIKE ? OR a.name LIKE ? OR a.account_number LIKE ?
         ORDER BY i.created_at DESC LIMIT 6",
        [$pattern, $pattern, $pattern]
    );
    $addGroup('Invoices', array_map(static function (array $row): array {
        return [
            'title' => $row['invoice_number'],
            'detail' => $row['account_number'] . ' · ' . $row['account_name'] . ' · ' . $row['status'],
            'url' => BASE_URL . '/admin/invoice.php?id=' . (int) $row['id'],
        ];
    }, $rows));

    $rows = $search(
        "SELECT p.id,p.reference,p.amount,p.status,a.name account_name,a.account_number
         FROM payments p JOIN accounts a ON a.id=p.account_id
         WHERE p.reference LIKE ? OR a.name LIKE ? OR a.account_number LIKE ?
         ORDER BY p.created_at DESC LIMIT 6",
        [$pattern, $pattern, $pattern]
    );
    $addGroup('Payments', array_map(static function (array $row): array {
        return [
            'title' => $row['reference'],
            'detail' => $row['account_number'] . ' · ' . $row['account_name'] . ' · ' . format_money($row['amount']) . ' · ' . $row['status'],
            'url' => BASE_URL . '/admin/payments.php#payment-' . (int) $row['id'],
        ];
    }, $rows));
}

echo json_encode(['groups' => $groups], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
