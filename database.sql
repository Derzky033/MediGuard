-- MediGuard database schema (MySQL / MariaDB, XAMPP).
-- Option 1: open localhost/mediguard/setup.php to create the database, tables, and demo accounts.
-- Option 2: import this file in phpMyAdmin (Import tab) to create the tables only.
-- Safe to run more than once: existing tables are not changed.
CREATE DATABASE IF NOT EXISTS mediguard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mediguard;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','doctor','nurse','records_officer','patient') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_logins INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  birth_date DATE NOT NULL,
  sex ENUM('M','F','Other') NOT NULL,
  contact VARCHAR(50) NULL,
  address VARCHAR(200) NULL,
  created_by INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS medical_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  diagnosis TEXT NULL,
  treatment TEXT NULL,
  created_by INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(id),
  FOREIGN KEY (doctor_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS prescriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  record_id INT NOT NULL,
  medication VARCHAR(100) NOT NULL,
  dosage VARCHAR(100) NOT NULL,
  prescribed_by INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (record_id) REFERENCES medical_records(id),
  FOREIGN KEY (prescribed_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS nursing_notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  record_id INT NOT NULL,
  nurse_id INT NOT NULL,
  note TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (record_id) REFERENCES medical_records(id),
  FOREIGN KEY (nurse_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS record_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  record_id INT NOT NULL,
  changed_by INT NOT NULL,
  field_name VARCHAR(30) NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (record_id) REFERENCES medical_records(id),
  FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  username_attempt VARCHAR(50) NULL,
  action VARCHAR(50) NOT NULL,
  target VARCHAR(255) NULL,
  status ENUM('success','failure','denied') NOT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at)
) ENGINE=InnoDB;
