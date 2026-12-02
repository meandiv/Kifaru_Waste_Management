<?php
require __DIR__.'/../config/config.php';
require __DIR__.'/../config/db.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $expired = $pdo->prepare(
        "UPDATE quotes SET status='expired'
         WHERE status='published' AND valid_until<CURRENT_TIMESTAMP"
    );
    $expired->execute();
    $pdo->prepare(
        "UPDATE collection_requests r
         JOIN quotes q ON q.request_id=r.id AND q.status='expired'
         SET r.status='Expired'
         WHERE r.status='Awaiting customer'
           AND NOT EXISTS (SELECT 1 FROM quotes q2 WHERE q2.request_id=r.id AND q2.status='published')"
    )->execute();
    $pdo->prepare(
        "UPDATE invoices SET status='Overdue'
         WHERE balance>0 AND due_date<CURRENT_DATE AND status IN ('Issued','Partially paid')"
    )->execute();
    $pdo->prepare('DELETE FROM login_attempts WHERE created_at<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 30 DAY)')->execute();
    for ($offset = 1; $offset <= 30; $offset++) {
        $date = (new DateTime("+$offset days"))->format('Y-m-d');
        $weekday = (int) (new DateTime($date))->format('N') - 1;
        $slots = $pdo->prepare(
            'INSERT INTO capacity_slots(area_id,window_id,slot_date,max_jobs)
             SELECT area_id,window_id,?,max_jobs FROM capacity_rules WHERE weekday=?
             ON DUPLICATE KEY UPDATE max_jobs=VALUES(max_jobs)'
        );
        $slots->execute([$date, $weekday]);
    }
    audit_log('daily_maintenance_completed', 'system', null, null, ['expired_quotes' => $expired->rowCount()]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
