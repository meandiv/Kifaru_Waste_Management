<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+03:00'");
    return $pdo;
}

function setting(string $key, string $default = ''): string {
    $stmt = db()->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : (string) $value;
}

function public_contact_details(): array {
    $phone = normalize_phone(setting('contact_phone'));
    $email = setting('contact_email');
    return [
        'phone' => $phone,
        'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
    ];
}

function audit_log(string $action, ?string $entityType = null, ?int $entityId = null, mixed $oldValue = null, mixed $newValue = null): void {
    $stmt = db()->prepare(
        'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, old_value, new_value, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        current_user()['id'] ?? null,
        $action,
        $entityType,
        $entityId,
        $oldValue === null ? null : json_encode($oldValue),
        $newValue === null ? null : json_encode($newValue),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

function next_reference(string $prefix, string $table, string $numberColumn): string {
    if (!preg_match('/^[a-z_]+$/i', $table) || !preg_match('/^[a-z_]+$/i', $numberColumn)) {
        throw new InvalidArgumentException('Invalid reference target.');
    }
    return sprintf('%s-%s-%s', $prefix, date('Y'), strtoupper(bin2hex(random_bytes(4))));
}

function create_notification(int $userId, string $event, string $message, ?string $link = null): void {
    $stmt = db()->prepare('INSERT INTO notifications (user_id,event,message,link) VALUES (?,?,?,?)');
    $stmt->execute([$userId, $event, $message, $link]);
}

function store_job_photo(array $upload, int $jobId, int $staffId, string $evidenceType): int {
    if (!in_array($evidenceType, ['before', 'after'], true)) throw new InvalidArgumentException('Invalid photo type.');
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 0;
    if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('Photo upload failed. Try the upload again.');
    if ((int) ($upload['size'] ?? 0) < 1 || (int) $upload['size'] > 5 * 1024 * 1024) throw new RuntimeException('Photos must be smaller than 5 MB.');
    $tmp = (string) ($upload['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) throw new RuntimeException('Invalid photo upload.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Only JPG, PNG and WebP photos are accepted.');
    $imageInfo = getimagesize($tmp);
    if (!$imageInfo || ($imageInfo['mime'] ?? '') !== $mime) throw new RuntimeException('The uploaded photo could not be verified.');
    $folder = rtrim(UPLOAD_PATH, '\\/');
    if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) throw new RuntimeException('The private upload folder could not be created.');
    $subfolder = date('Y') . DIRECTORY_SEPARATOR . date('m');
    $targetFolder = $folder . DIRECTORY_SEPARATOR . $subfolder;
    if (!is_dir($targetFolder) && !mkdir($targetFolder, 0750, true) && !is_dir($targetFolder)) throw new RuntimeException('The private upload folder could not be created.');
    $storedName = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    $target = $targetFolder . DIRECTORY_SEPARATOR . $storedName;
    if (!move_uploaded_file($tmp, $target)) throw new RuntimeException('Could not store the uploaded photo.');
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', $subfolder . DIRECTORY_SEPARATOR . $storedName);
    try {
        $stmt = db()->prepare('INSERT INTO uploaded_files(owner_type,owner_id,stored_path,original_name,mime_type,byte_size,file_hash,uploader_id) VALUES (\'job\',?,?,?,?,?,?,?)');
        $stmt->execute([$jobId, $relative, basename((string) ($upload['name'] ?? 'photo')), $mime, filesize($target), hash_file('sha256', $target), $staffId]);
        $fileId = (int) db()->lastInsertId();
        db()->prepare('INSERT INTO job_evidence(job_id,evidence_type,uploaded_file_id,staff_id) VALUES (?,?,?,?)')->execute([$jobId, $evidenceType, $fileId, $staffId]);
        return $fileId;
    } catch (Throwable $e) {
        if (is_file($target)) unlink($target);
        throw $e;
    }
}

function book_capacity_slot(int $areaId, int $windowId, string $date): int {
    $dt = DateTime::createFromFormat('!Y-m-d', $date, new DateTimeZone(TIMEZONE_NAME));
    if (!$dt || $dt->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
        throw new RuntimeException('Choose a valid future collection date.');
    }
    $weekday = (int) $dt->format('N') - 1;
    $pdo = db();
    $rule = $pdo->prepare('SELECT max_jobs FROM capacity_rules WHERE area_id=? AND window_id=? AND weekday=?');
    $rule->execute([$areaId, $windowId, $weekday]);
    $maxJobs = $rule->fetchColumn();
    if ($maxJobs === false || (int) $maxJobs < 1) throw new RuntimeException('No capacity has been configured for this date and time window.');
    $pdo->prepare(
        'INSERT INTO capacity_slots(area_id,window_id,slot_date,max_jobs) VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE max_jobs=VALUES(max_jobs)'
    )->execute([$areaId, $windowId, $date, (int) $maxJobs]);
    $stmt = $pdo->prepare('SELECT id FROM capacity_slots WHERE area_id=? AND window_id=? AND slot_date=? FOR UPDATE');
    $stmt->execute([$areaId, $windowId, $date]);
    $slotId = (int) $stmt->fetchColumn();
    $book = $pdo->prepare('UPDATE capacity_slots SET booked=booked+1 WHERE id=? AND booked<max_jobs');
    $book->execute([$slotId]);
    if ($book->rowCount() !== 1) throw new RuntimeException('That collection window is full. Please choose another time.');
    return $slotId;
}

function create_linked_retry_job(int $parentJobId, string $date, int $windowId, int $actorId, string $reason): int {
    $pdo = db();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT j.id,j.status,j.request_id,r.account_id,p.county_id,p.estate_id
             FROM collection_jobs j JOIN collection_requests r ON r.id=j.request_id
             JOIN properties p ON p.id=r.property_id WHERE j.id=? FOR UPDATE'
        );
        $stmt->execute([$parentJobId]);
        $parent = $stmt->fetch();
        if (!$parent || $parent['status'] !== 'Unable to collect') throw new RuntimeException('A linked retry can only be created from a job marked unable to collect.');
        $existingRetry = $pdo->prepare("SELECT id FROM collection_jobs WHERE parent_job_id=? AND status<>'Cancelled' LIMIT 1 FOR UPDATE");
        $existingRetry->execute([$parentJobId]);
        if ($existingRetry->fetchColumn()) throw new RuntimeException('A linked retry already exists. Continue it from its own job or cancel it before scheduling another.');
        if (strlen(trim($reason)) < 5) throw new RuntimeException('A reason is required to schedule a linked retry.');
        $area = $pdo->prepare(
            'SELECT sa.id FROM service_areas sa LEFT JOIN service_area_estates sae ON sae.area_id=sa.id
             WHERE sa.is_active=1 AND (sa.county_id=? OR sae.estate_id=?) ORDER BY (sae.estate_id=?) DESC LIMIT 1'
        );
        $area->execute([$parent['county_id'], $parent['estate_id'], $parent['estate_id']]);
        $areaId = (int) $area->fetchColumn();
        if (!$areaId) throw new RuntimeException('The property is no longer in an active service area.');
        $slotId = book_capacity_slot($areaId, $windowId, $date);
        $window = $pdo->prepare('SELECT starts_at FROM time_windows WHERE id=? AND is_active=1');
        $window->execute([$windowId]);
        $startsAt = $window->fetchColumn();
        if ($startsAt === false) throw new RuntimeException('Choose an active collection window.');
        if ($date === date('Y-m-d') && $startsAt <= date('H:i:s')) throw new RuntimeException('Choose a time window that has not already started.');
        $jobNumber = next_reference('JOB', 'collection_jobs', 'job_number');
        $pdo->prepare("INSERT INTO collection_jobs(job_number,request_id,parent_job_id,slot_id,status,scheduled_at) VALUES (?,?,?,?,'Scheduled',?)")
            ->execute([$jobNumber, $parent['request_id'], $parentJobId, $slotId, $date . ' ' . $startsAt]);
        $jobId = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO status_history(entity_type,entity_id,old_status,new_status,actor_id,note) VALUES ('collection_job',?,NULL,'Scheduled',?,?)")
            ->execute([$jobId, $actorId, 'Linked retry: ' . $reason]);
        $notify = $pdo->prepare('SELECT user_id FROM account_users WHERE account_id=?');
        $notify->execute([$parent['account_id']]);
        foreach ($notify->fetchAll(PDO::FETCH_COLUMN) as $userId) {
            create_notification((int) $userId, 'retry_job_scheduled', 'A replacement collection is scheduled after the earlier job could not be completed.', 'customer/requests.php');
        }
        audit_log('linked_retry_job_created', 'collection_job', $jobId, ['parent_job_id' => $parentJobId], ['date' => $date, 'window_id' => $windowId, 'reason' => $reason]);
        if ($ownsTransaction) $pdo->commit();
        return $jobId;
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function confirm_collection_request(int $requestId, int $actorId, string $note = ''): int {
    $pdo = db();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $requestStmt = $pdo->prepare(
            'SELECT r.*, p.county_id, p.estate_id, w.starts_at, a.name AS area_name
             FROM collection_requests r
             JOIN properties p ON p.id=r.property_id
             LEFT JOIN time_windows w ON w.id=r.window_id
             LEFT JOIN service_areas a ON a.county_id=p.county_id AND a.is_active=1
             WHERE r.id=? FOR UPDATE'
        );
        $requestStmt->execute([$requestId]);
        $request = $requestStmt->fetch();
        if (!$request) throw new RuntimeException('Request not found.');
        if ($request['status'] !== 'Awaiting customer') throw new RuntimeException('Only a request awaiting confirmation can be booked.');
        $verifiedStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM account_users au JOIN users u ON u.id=au.user_id
             WHERE au.account_id=? AND u.role=\'customer\' AND u.phone_verified_at IS NOT NULL AND u.status=\'active\''
        );
        $verifiedStmt->execute([$request['account_id']]);
        if ((int) $verifiedStmt->fetchColumn() < 1) throw new RuntimeException('The customer phone must be verified before confirmation.');
        if (empty($request['window_id'])) throw new RuntimeException('A time window is required before booking.');

        $areaStmt = $pdo->prepare(
            'SELECT sa.id FROM service_areas sa
             LEFT JOIN service_area_estates sae ON sae.area_id=sa.id
             WHERE sa.is_active=1 AND (sa.county_id=? OR sae.estate_id=?)
             ORDER BY (sae.estate_id=?) DESC LIMIT 1'
        );
        $areaStmt->execute([$request['county_id'], $request['estate_id'], $request['estate_id']]);
        $areaId = (int) $areaStmt->fetchColumn();
        if ($areaId < 1) throw new RuntimeException('The property is not in a configured service area.');

        $windowCheck = $pdo->prepare('SELECT starts_at FROM time_windows WHERE id=? AND is_active=1');
        $windowCheck->execute([$request['window_id']]);
        $startsAt = $windowCheck->fetchColumn();
        if ($startsAt === false) throw new RuntimeException('The selected collection window is no longer active.');
        if ($request['preferred_date'] === date('Y-m-d') && $startsAt <= date('H:i:s')) throw new RuntimeException('The selected collection time has already started.');
        $slotId = book_capacity_slot($areaId, (int) $request['window_id'], (string) $request['preferred_date']);

        $jobNumber = next_reference('JOB', 'collection_jobs', 'job_number');
        $scheduledAt = $request['preferred_date'] . ' ' . ($request['starts_at'] ?: '00:00:00');
        $jobStmt = $pdo->prepare('INSERT INTO collection_jobs (job_number,request_id,slot_id,status,scheduled_at) VALUES (?,?,?,\'Scheduled\',?)');
        $jobStmt->execute([$jobNumber, $requestId, $slotId, $scheduledAt]);
        $jobId = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE collection_requests SET status=\'Confirmed\' WHERE id=?')->execute([$requestId]);
        $pdo->prepare(
            'INSERT INTO status_history (entity_type,entity_id,old_status,new_status,actor_id,note)
             VALUES (\'collection_request\',?,\'Awaiting customer\',\'Confirmed\',?,?)'
        )->execute([$requestId, $actorId, $note]);
        $pdo->prepare(
            'INSERT INTO status_history (entity_type,entity_id,old_status,new_status,actor_id,note)
             VALUES (\'collection_job\',?,NULL,\'Scheduled\',?,?)'
        )->execute([$jobId, $actorId, $note]);
        $notify = $pdo->prepare('SELECT user_id FROM account_users WHERE account_id=?');
        $notify->execute([$request['account_id']]);
        foreach ($notify->fetchAll(PDO::FETCH_COLUMN) as $userId) {
            create_notification((int) $userId, 'request_confirmed', 'Your collection request is confirmed.', 'customer/requests.php');
        }
        audit_log('collection_request_confirmed', 'collection_request', $requestId, ['status' => 'Awaiting customer'], ['status' => 'Confirmed', 'job_id' => $jobId]);
        if ($ownsTransaction) $pdo->commit();
        return $jobId;
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
