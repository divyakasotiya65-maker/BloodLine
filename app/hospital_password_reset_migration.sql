-- BloodLine: "Forgot password" for hospitals.
--
-- EXPORT A BACKUP OF THE DATABASE BEFORE RUNNING THIS.
--
-- Run after app/hospital_management_migration.sql and BEFORE uploading the new code.
-- It only adds one table. No row is changed or deleted, and it is safe to run more than once.
--
-- The codes and links are stored only in hashed form. They expire after 15 minutes.

CREATE TABLE IF NOT EXISTS hospital_password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hospital_password_resets_token_hash (token_hash),
    INDEX idx_hospital_password_resets_hospital_id (hospital_id),
    CONSTRAINT fk_hospital_password_resets_hospital FOREIGN KEY (hospital_id) REFERENCES hospitals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
