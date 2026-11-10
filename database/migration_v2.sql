USE mediguard;

-- Per-user security settings (safe to run again)
CREATE TABLE IF NOT EXISTS user_settings (
    user_id INT PRIMARY KEY,
    session_minutes TINYINT UNSIGNED NOT NULL DEFAULT 10,
    max_failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 3,
    force_password_change TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO user_settings (user_id) SELECT id FROM users;

-- Profile, contact, Gmail, and profile picture columns
ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(120) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS contact_number VARCHAR(20) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;

-- One-time codes for email verification and password reset
CREATE TABLE IF NOT EXISTS otp_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    purpose VARCHAR(20) NOT NULL,
    target_email VARCHAR(120) NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used TINYINT(1) NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
