-- BloodLine: request ownership, attempt limits, PIN approvals, payments, and any older
-- table or column that the site used to create by itself.
-- Run after app/hospital_management_migration.sql. It only adds tables and columns:
-- no existing row is changed or deleted, and it is safe to run more than once.

CREATE TABLE IF NOT EXISTS password_resets (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token_hash (token_hash),
    INDEX idx_donor_id (donor_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS donor_donations (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    donation_date DATE NOT NULL,
    blood_bank VARCHAR(150) DEFAULT NULL,
    city VARCHAR(80) DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_donor_donations_donor (donor_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    phone VARCHAR(15) DEFAULT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('New', 'Reviewed') NOT NULL DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    bucket CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_rate_limits_bucket (bucket, created_at),
    INDEX idx_rate_limits_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pin_setup_requests (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    contact_email VARCHAR(120) NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    reviewed_by INT DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pin_setup_donor (donor_id),
    INDEX idx_pin_setup_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    public_token CHAR(32) NOT NULL,
    donor_id INT DEFAULT NULL,
    payer_name VARCHAR(100) NOT NULL,
    payer_email VARCHAR(120) NOT NULL,
    payer_phone VARCHAR(10) DEFAULT NULL,
    amount_paise INT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    mode ENUM('test', 'live') NOT NULL DEFAULT 'test',
    status ENUM('Created', 'Paid', 'Failed') NOT NULL DEFAULT 'Created',
    razorpay_order_id VARCHAR(64) DEFAULT NULL,
    razorpay_payment_id VARCHAR(64) DEFAULT NULL,
    method VARCHAR(30) DEFAULT NULL,
    failure_reason VARCHAR(255) DEFAULT NULL,
    signature_verified_at DATETIME DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_token (public_token),
    UNIQUE KEY uq_payments_order (razorpay_order_id),
    UNIQUE KEY uq_payments_payment (razorpay_payment_id),
    INDEX idx_payments_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- blood_requests.required_date is missing from databases created before it was introduced.
SET @required_date_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND COLUMN_NAME = 'required_date'
);
SET @required_date_column_sql = IF(
    @required_date_column_exists = 0,
    'ALTER TABLE blood_requests ADD COLUMN required_date DATE DEFAULT NULL',
    'SELECT 1'
);
PREPARE required_date_column_stmt FROM @required_date_column_sql;
EXECUTE required_date_column_stmt;
DEALLOCATE PREPARE required_date_column_stmt;

-- blood_requests.donor_id records which donor posted a request. Requests posted before this
-- migration have no owner, so only an administrator can close them.
SET @donor_id_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND COLUMN_NAME = 'donor_id'
);
SET @donor_id_column_sql = IF(
    @donor_id_column_exists = 0,
    'ALTER TABLE blood_requests ADD COLUMN donor_id INT DEFAULT NULL',
    'SELECT 1'
);
PREPARE donor_id_column_stmt FROM @donor_id_column_sql;
EXECUTE donor_id_column_stmt;
DEALLOCATE PREPARE donor_id_column_stmt;

SET @donor_id_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND INDEX_NAME = 'idx_blood_requests_donor_id'
);
SET @donor_id_index_sql = IF(
    @donor_id_index_exists = 0,
    'ALTER TABLE blood_requests ADD INDEX idx_blood_requests_donor_id (donor_id)',
    'SELECT 1'
);
PREPARE donor_id_index_stmt FROM @donor_id_index_sql;
EXECUTE donor_id_index_stmt;
DEALLOCATE PREPARE donor_id_index_stmt;
