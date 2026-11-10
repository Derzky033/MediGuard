USE mediguard

CREATE TABLE IF NOT EXISTS user_settings(
    user_id INT PRIMARY KEY,
    session_minutes TINYINT UNSIGNED NOT NULL DEFAULT 10,
    max_fields_logins TINYINT UNSIGNED NOT NULL DEFAULT 3,
    force_password_change TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE

    
)   ENGINE=InnoDB;
    INSERT IGNORE INTO user_settings (user_id)
    SELECT id FROM users;

