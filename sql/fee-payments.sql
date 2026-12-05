-- Import into the existing Kapeeka portal database to enable mobile money fee payments.
CREATE TABLE IF NOT EXISTS fee_payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference CHAR(36) NOT NULL,
    reg_number VARCHAR(30) NOT NULL,
    provider ENUM('MTN', 'AIRTEL') NOT NULL,
    phone VARCHAR(15) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('PENDING', 'SUCCESSFUL', 'FAILED') NOT NULL DEFAULT 'PENDING',
    provider_transaction_id VARCHAR(100) DEFAULT NULL,
    status_message VARCHAR(255) DEFAULT NULL,
    last_checked_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_fee_payments_reference (reference),
    INDEX idx_fee_payments_student_status (reg_number, status),
    INDEX idx_fee_payments_created_at (created_at),
    CONSTRAINT fk_fee_payments_student FOREIGN KEY (reg_number)
        REFERENCES students(reg_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
