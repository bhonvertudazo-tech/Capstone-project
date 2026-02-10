-- Barangay Management System Database Schema
-- Created: January 2026

-- Users Table (Authentication and Roles)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resident_id INT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    role ENUM('admin', 'staff', 'resident') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Residents Table
CREATE TABLE residents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    suffix VARCHAR(10),
    birth_date DATE,
    age INT,
    gender ENUM('male', 'female', 'other'),
    civil_status ENUM('single', 'married', 'widowed', 'separated'),
    contact_number VARCHAR(20),
    email VARCHAR(100),
    address TEXT NOT NULL,
    household_id INT,
    voter_status ENUM('registered', 'unregistered') DEFAULT 'unregistered',
    senior_citizen BOOLEAN DEFAULT FALSE,
    pwd BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

ALTER TABLE users
    ADD CONSTRAINT fk_users_residents
    FOREIGN KEY (resident_id) REFERENCES residents(id);

-- Households Table
CREATE TABLE households (
    id INT PRIMARY KEY AUTO_INCREMENT,
    household_number VARCHAR(20) UNIQUE NOT NULL,
    address TEXT NOT NULL,
    purok VARCHAR(50) NULL,
    household_head_id INT,
    total_members INT DEFAULT 1,
    electricity BOOLEAN DEFAULT TRUE,
    water_supply BOOLEAN DEFAULT TRUE,
    internet BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (household_head_id) REFERENCES residents(id)
);

-- Barangay Officials Table
CREATE TABLE officials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resident_id INT NOT NULL,
    position ENUM('captain', 'kagawad', 'secretary', 'treasurer', 'tanod') NOT NULL,
    term_start DATE NOT NULL,
    term_end DATE NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

-- Document Requests Table
CREATE TABLE document_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resident_id INT NOT NULL,
    document_type ENUM('clearance', 'residency', 'indigency', 'business_permit') NOT NULL,
    purpose TEXT,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'processing', 'approved', 'released', 'rejected') DEFAULT 'pending',
    processed_by INT,
    processed_date TIMESTAMP NULL,
    release_date TIMESTAMP NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);

-- Blotter/Incident Records Table
CREATE TABLE blotter_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    incident_date DATETIME NOT NULL,
    incident_location TEXT NOT NULL,
    incident_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    reporting_person VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20),
    status ENUM('open', 'investigating', 'resolved', 'closed') DEFAULT 'open',
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES users(id)
);

-- Blotter Involved Persons Table
CREATE TABLE blotter_involved_persons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    blotter_id INT NOT NULL,
    resident_id INT,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('complainant', 'respondent', 'witness', 'victim') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (blotter_id) REFERENCES blotter_records(id),
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

-- Announcements Table
CREATE TABLE announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('announcement', 'event', 'emergency', 'notice') DEFAULT 'announcement',
    target_audience ENUM('all', 'residents_only', 'officials_only') DEFAULT 'all',
    start_date DATE,
    end_date DATE,
    posted_by INT NOT NULL,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id)
);

-- System Settings Table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- Activity Logs Table
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    request_ip VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES 
('barangay_name', 'Barangay System', 'Name of the barangay'),
('barangay_address', 'Barangay Hall, Philippines', 'Address of the barangay hall'),
('contact_number', '123-456-7890', 'Official contact number'),
('email_address', 'info@barangay.gov.ph', 'Official email address');
