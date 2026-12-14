CREATE USER IF NOT EXISTS 'mediguard_app'@'localhost' IDENTIFIED BY 'mediguard2026';
GRANT SELECT, INSERT, UPDATE, DELETE ON mediguard_v2.* TO 'mediguard_app'@'localhost';
FLUSH PRIVILEGES;