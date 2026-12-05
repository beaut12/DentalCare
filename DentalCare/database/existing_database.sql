CREATE DATABASE IF NOT EXISTS mendoza_dental CHARACTER SET utf8mb4;
USE mendoza_dental;

CREATE TABLE IF NOT EXISTS users(
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(30) DEFAULT 'Dentist',
    password VARCHAR(255) NOT NULL,
    status TINYINT DEFAULT 1
);

CREATE TABLE IF NOT EXISTS patients(
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    birthday DATE,
    sex VARCHAR(10),
    civil_status VARCHAR(20),
    occupation VARCHAR(80),
    address VARCHAR(200),
    contact VARCHAR(30),
    referred_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    archived TINYINT NOT NULL DEFAULT 0,
    archived_at DATETIME NULL
);

CREATE TABLE IF NOT EXISTS medical_history(
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    record_date DATE NOT NULL,
    answers TEXT,
    allergy_others VARCHAR(150),
    physician_reason VARCHAR(150),
    previous_extraction VARCHAR(150),
    notes TEXT,
    consent TINYINT DEFAULT 0,
    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS examinations(
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    exam_date DATE NOT NULL,
    chief_complaint VARCHAR(200),
    findings TEXT,
    diagnosis VARCHAR(200),
    tooth_chart TEXT,
    notes TEXT,
    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS treatments(
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    treatment_date DATE NOT NULL,
    tooth_no VARCHAR(30),
    services VARCHAR(500) NOT NULL,
    dentist VARCHAR(100),
    value_of_work DECIMAL(10,2) DEFAULT 0,
    amount_paid DECIMAL(10,2) DEFAULT 0,
    balance DECIMAL(10,2) DEFAULT 0,
    signed TINYINT DEFAULT 0,
    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payments(
    id INT AUTO_INCREMENT PRIMARY KEY,
    treatment_id INT NOT NULL,
    patient_id INT NOT NULL,
    payment_date DATE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method VARCHAR(30) DEFAULT 'Cash',
    notes VARCHAR(200),
    FOREIGN KEY(treatment_id) REFERENCES treatments(id) ON DELETE CASCADE,
    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS services(
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    default_fee DECIMAL(10,2) DEFAULT 0,
    active TINYINT DEFAULT 1,
    sort_order INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS treatment_services(
    id INT AUTO_INCREMENT PRIMARY KEY,
    treatment_id INT NOT NULL,
    service_id INT NOT NULL,
    fee DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY(treatment_id) REFERENCES treatments(id) ON DELETE CASCADE,
    FOREIGN KEY(service_id) REFERENCES services(id)
);


-- Audit trail for important create, update, and delete operations.
CREATE TABLE IF NOT EXISTS activity_logs(
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    user_name VARCHAR(120) NOT NULL,
    user_role VARCHAR(40) NOT NULL,
    action VARCHAR(20) NOT NULL,
    entity VARCHAR(80) NOT NULL,
    affected_rows INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'Success',
    message VARCHAR(240) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_created(created_at),
    INDEX idx_activity_user(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;