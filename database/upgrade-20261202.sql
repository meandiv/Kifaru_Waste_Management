USE kifaru;

SET @totp_column_exists=(
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='totp_secret'
);
SET @totp_drop_sql=IF(@totp_column_exists>0,
  'ALTER TABLE users DROP COLUMN totp_secret',
  'SET @totp_drop_noop=1');
PREPARE totp_drop_stmt FROM @totp_drop_sql;
EXECUTE totp_drop_stmt;
DEALLOCATE PREPARE totp_drop_stmt;
