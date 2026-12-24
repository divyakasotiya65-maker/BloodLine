CREATE TABLE IF NOT EXISTS hospitals (
    id INT NOT NULL AUTO_INCREMENT,
    hospital_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(10) NOT NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    verification_status ENUM('Pending', 'Verified', 'Rejected') NOT NULL DEFAULT 'Pending',
    verified_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hospitals_email (email),
    KEY idx_hospitals_verification_status (verification_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @hospital_id_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND COLUMN_NAME = 'hospital_id'
);
SET @hospital_id_column_sql = IF(
    @hospital_id_column_exists = 0,
    'ALTER TABLE blood_requests ADD COLUMN hospital_id INT DEFAULT NULL AFTER id',
    'SELECT 1'
);
PREPARE hospital_id_column_stmt FROM @hospital_id_column_sql;
EXECUTE hospital_id_column_stmt;
DEALLOCATE PREPARE hospital_id_column_stmt;

SET @hospital_id_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blood_requests'
      AND INDEX_NAME = 'idx_blood_requests_hospital_id'
);
SET @hospital_id_index_sql = IF(
    @hospital_id_index_exists = 0,
    'ALTER TABLE blood_requests ADD INDEX idx_blood_requests_hospital_id (hospital_id)',
    'SELECT 1'
);
PREPARE hospital_id_index_stmt FROM @hospital_id_index_sql;
EXECUTE hospital_id_index_stmt;
DEALLOCATE PREPARE hospital_id_index_stmt;
