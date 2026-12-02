USE kifaru;

UPDATE users
SET status='inactive',password_hash='!disabled-default-admin!'
WHERE role='super_admin' AND phone='+254700000000'
  AND status='active';

ALTER TABLE collection_jobs ADD COLUMN IF NOT EXISTS parent_job_id BIGINT UNSIGNED NULL AFTER request_id;
SET @parent_fk_exists=(SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='collection_jobs' AND CONSTRAINT_NAME='fk_collection_jobs_parent');
SET @parent_fk_sql=IF(@parent_fk_exists=0,
  'ALTER TABLE collection_jobs ADD CONSTRAINT fk_collection_jobs_parent FOREIGN KEY (parent_job_id) REFERENCES collection_jobs(id)',
  'SELECT 1');
PREPARE parent_fk_stmt FROM @parent_fk_sql;
EXECUTE parent_fk_stmt;
DEALLOCATE PREPARE parent_fk_stmt;
ALTER TABLE users ADD COLUMN IF NOT EXISTS preferred_contact_time VARCHAR(80) NULL AFTER email;
ALTER TABLE users ADD COLUMN IF NOT EXISTS privacy_consent_at DATETIME NULL AFTER preferred_contact_time;
ALTER TABLE accounts ADD COLUMN IF NOT EXISTS credit_balance DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER notes;

UPDATE service_areas
SET is_active=0
WHERE name='Nairobi' AND county_id IN (SELECT id FROM counties WHERE name='Nairobi');

CREATE TABLE IF NOT EXISTS service_area_estates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  area_id BIGINT UNSIGNED NOT NULL,
  estate_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_service_area_estate (area_id,estate_id),
  FOREIGN KEY (area_id) REFERENCES service_areas(id),
  FOREIGN KEY (estate_id) REFERENCES estates(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS capacity_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  area_id BIGINT UNSIGNED NOT NULL,
  window_id BIGINT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL,
  max_jobs INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_capacity_rule (area_id,window_id,weekday),
  FOREIGN KEY (area_id) REFERENCES service_areas(id),
  FOREIGN KEY (window_id) REFERENCES time_windows(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NULL,
  UNIQUE KEY uq_team_member_start (team_id,user_id,starts_on),
  FOREIGN KEY (team_id) REFERENCES collection_teams(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS public_enquiries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(190) NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('New','In progress','Resolved') NOT NULL DEFAULT 'New',
  assigned_to BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_public_enquiries_status (status,created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO capacity_slots (area_id,window_id,slot_date,max_jobs)
SELECT cr.area_id,cr.window_id,DATE_ADD(CURDATE(), INTERVAL days.day_offset DAY),cr.max_jobs
FROM capacity_rules cr
CROSS JOIN (SELECT 1 day_offset UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13) days
WHERE cr.weekday=WEEKDAY(DATE_ADD(CURDATE(), INTERVAL days.day_offset DAY));
