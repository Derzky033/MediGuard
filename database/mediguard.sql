DROP DATABASE IF EXISTS mediguard;
CREATE DATABASE mediguard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mediguard;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','doctor','nurse','records','patient') NOT NULL,
    patient_id INT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_at DATETIME NULL,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_no VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    blood_type VARCHAR(4) NOT NULL DEFAULT '?',
    contact VARCHAR(60) NULL,
    address VARCHAR(160) NULL,
    doctor_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    diagnosis VARCHAR(255) NOT NULL,
    treatment TEXT NULL,
    attending_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (attending_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_id INT NOT NULL,
    medication VARCHAR(120) NOT NULL,
    dosage VARCHAR(80) NULL,
    prescribed_by INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (record_id) REFERENCES medical_records(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE record_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_id INT NOT NULL,
    note TEXT NOT NULL,
    nurse_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (record_id) REFERENCES medical_records(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE record_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_id INT NOT NULL,
    changed_by INT NULL,
    field_name VARCHAR(40) NOT NULL,
    old_value TEXT NULL,
    new_value TEXT NULL,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (record_id) REFERENCES medical_records(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(40) NOT NULL,
    action VARCHAR(255) NOT NULL,
    severity ENUM('info','warning','high') NOT NULL DEFAULT 'info',
    ip VARCHAR(45) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX(severity),
    INDEX(created_at)
) ENGINE=InnoDB;

INSERT INTO users (username, full_name, password_hash, role, patient_id, is_active) VALUES
('Derick', 'Morales, Derick', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'admin', NULL, 1),
('jeanne', 'Magallanes, Je-annekim', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'doctor', NULL, 1),
('Reneboy', 'Salinel, Reneboy', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'doctor', NULL, 1),
('Recto', 'Recto, Jeo Paul', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'nurse', NULL, 1),
('Vince', 'Rosqueta, Vince', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'records', NULL, 1),
('Ponayo', 'Ponayo, Lemuel', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'patient', 1, 1),
('Samar', 'Samar, Micheal', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'patient', 2, 1),
('Derick1', 'Derick', '$2b$12$nO0bFz6BmPywgfMbl1BFve.iGgXdGxaHZ3bl5LBTfZPmh754itpeS', 'nurse', NULL, 0);

INSERT INTO patients (patient_no, full_name, dob, blood_type, contact, address, doctor_id) VALUES
('P-2026-0001', 'Juan Dela Cruz', '1991-04-12', 'O+', '0917-000-0001', 'Quezon City', 2),
('P-2026-0002', 'Maria Reyes', '1984-09-30', 'A-', '0917-000-0002', 'Manila', 3),
('P-2026-0003', 'Jose Rizal Jr.', '1975-06-19', 'B+', '0917-000-0003', 'Calamba', 2),
('P-2026-0004', 'Andrea Bonifacio', '2001-11-08', 'AB+', '0917-000-0004', 'Tondo', 3);

INSERT INTO medical_records (patient_id, diagnosis, treatment, attending_id) VALUES
(1, 'Type 2 diabetes', 'Diet plan, quarterly HbA1c', 2),
(2, 'Mild asthma', 'Inhaler technique review', 3),
(3, 'Hypertension stage 1', 'Weekly blood pressure checks', 2);

INSERT INTO prescriptions (record_id, medication, dosage, prescribed_by) VALUES
(1, 'Metformin', '500 mg twice daily', 2),
(2, 'Salbutamol inhaler', '2 puffs as needed', 3),
(3, 'Amlodipine', '5 mg daily', 2);

INSERT INTO audit_logs (username, action, severity) VALUES
('system', 'Database installed', 'info');