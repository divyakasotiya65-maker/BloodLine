-- BloodLine: hospital blocking and more request statuses.
--
-- EXPORT A BACKUP OF THE DATABASE BEFORE RUNNING THIS.
--
-- Run after app/security_payments_migration.sql and BEFORE uploading the new code.
-- No row is deleted, and it is safe to run more than once.
--
-- Hospitals no longer wait for verification: they can log in as soon as they sign up.
-- Hospitals that an administrator had rejected are therefore marked as blocked, once, so
-- that they do not gain access. An administrator can unblock them in Admin > Hospitals.

-- hospitals.is_blocked and hospitals.blocked_at
SET @is_blocked_missing = (
    SELECT COUNT(*) = 0
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hospitals'
      AND COLUMN_NAME = 'is_blocked'
);
SET @is_blocked_sql = IF(
    @is_blocked_missing,
    'ALTER TABLE hospitals ADD COLUMN is_blocked TINYINT(1) NOT NULL DEFAULT 0 AFTER verified_at, ADD COLUMN blocked_at DATETIME DEFAULT NULL AFTER is_blocked, ADD INDEX idx_hospitals_is_blocked (is_blocked)',
    'SELECT 1'
);
PREPARE is_blocked_stmt FROM @is_blocked_sql;
EXECUTE is_blocked_stmt;
DEALLOCATE PREPARE is_blocked_stmt;

-- Only when the column was just added: rejected hospitals stay without access.
SET @block_rejected_sql = IF(
    @is_blocked_missing,
    'UPDATE hospitals SET is_blocked = 1, blocked_at = NOW() WHERE verification_status = ''Rejected''',
    'SELECT 1'
);
PREPARE block_rejected_stmt FROM @block_rejected_sql;
EXECUTE block_rejected_stmt;
DEALLOCATE PREPARE block_rejected_stmt;

-- blood_requests.status gains "In Progress" (a donor was found) and "Cancelled".
SET @status_needs_values = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND COLUMN_NAME = 'status'
      AND COLUMN_TYPE NOT LIKE '%Cancelled%'
);
SET @status_values_sql = IF(
    @status_needs_values > 0,
    'ALTER TABLE blood_requests MODIFY COLUMN status ENUM(''Open'', ''In Progress'', ''Fulfilled'', ''Cancelled'') NOT NULL DEFAULT ''Open''',
    'SELECT 1'
);
PREPARE status_values_stmt FROM @status_values_sql;
EXECUTE status_values_stmt;
DEALLOCATE PREPARE status_values_stmt;

-- blood_requests.status_updated_at
SET @status_updated_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND COLUMN_NAME = 'status_updated_at'
);
SET @status_updated_sql = IF(
    @status_updated_exists = 0,
    'ALTER TABLE blood_requests ADD COLUMN status_updated_at DATETIME DEFAULT NULL',
    'SELECT 1'
);
PREPARE status_updated_stmt FROM @status_updated_sql;
EXECUTE status_updated_stmt;
DEALLOCATE PREPARE status_updated_stmt;
