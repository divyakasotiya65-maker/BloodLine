-- BloodLine: convert older latin1 tables to utf8mb4 (utf8mb4_unicode_ci), so names and
-- messages can be saved in Gujarati, Hindi, and other scripts.
--
-- EXPORT A BACKUP OF THE DATABASE BEFORE RUNNING THIS.
--
-- Run after app/security_payments_migration.sql. Rows are kept: only the way text is stored
-- changes. Tables that are already converted, or do not exist, are skipped, so it is safe to
-- run more than once. MySQL widens TEXT columns to MEDIUMTEXT so that no text can be cut off.

-- admins
SET @convert_needed = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'admins'
      AND COLLATION_NAME <> 'utf8mb4_unicode_ci'
);
SET @convert_sql = IF(
    @convert_needed > 0,
    'ALTER TABLE admins CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE convert_stmt FROM @convert_sql;
EXECUTE convert_stmt;
DEALLOCATE PREPARE convert_stmt;

-- donors
SET @convert_needed = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'donors'
      AND COLLATION_NAME <> 'utf8mb4_unicode_ci'
);
SET @convert_sql = IF(
    @convert_needed > 0,
    'ALTER TABLE donors CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE convert_stmt FROM @convert_sql;
EXECUTE convert_stmt;
DEALLOCATE PREPARE convert_stmt;

-- blood_requests
SET @convert_needed = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND COLLATION_NAME <> 'utf8mb4_unicode_ci'
);
SET @convert_sql = IF(
    @convert_needed > 0,
    'ALTER TABLE blood_requests CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE convert_stmt FROM @convert_sql;
EXECUTE convert_stmt;
DEALLOCATE PREPARE convert_stmt;

-- password_resets
SET @convert_needed = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'password_resets'
      AND COLLATION_NAME <> 'utf8mb4_unicode_ci'
);
SET @convert_sql = IF(
    @convert_needed > 0,
    'ALTER TABLE password_resets CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE convert_stmt FROM @convert_sql;
EXECUTE convert_stmt;
DEALLOCATE PREPARE convert_stmt;

-- donor_donations
SET @convert_needed = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'donor_donations'
      AND COLLATION_NAME <> 'utf8mb4_unicode_ci'
);
SET @convert_sql = IF(
    @convert_needed > 0,
    'ALTER TABLE donor_donations CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE convert_stmt FROM @convert_sql;
EXECUTE convert_stmt;
DEALLOCATE PREPARE convert_stmt;

-- contact_messages
SET @convert_needed = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'contact_messages'
      AND COLLATION_NAME <> 'utf8mb4_unicode_ci'
);
SET @convert_sql = IF(
    @convert_needed > 0,
    'ALTER TABLE contact_messages CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE convert_stmt FROM @convert_sql;
EXECUTE convert_stmt;
DEALLOCATE PREPARE convert_stmt;
