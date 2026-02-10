-- Comprehensive Residents Table Update
-- Run this in phpMyAdmin to add new columns to the existing residents table

-- A. Basic Personal Information (already exists, adding missing fields)
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS nationality VARCHAR(50) DEFAULT 'Filipino' AFTER gender;

-- B. Address Information (replace single address field with structured fields)
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS house_no VARCHAR(20) AFTER address,
ADD COLUMN IF NOT EXISTS street_name VARCHAR(100) AFTER house_no,
ADD COLUMN IF NOT EXISTS purok_zone VARCHAR(50) AFTER street_name,
ADD COLUMN IF NOT EXISTS barangay VARCHAR(100) DEFAULT 'Not Specified' AFTER purok_zone,
ADD COLUMN IF NOT EXISTS city_municipality VARCHAR(100) DEFAULT 'Not Specified' AFTER barangay,
ADD COLUMN IF NOT EXISTS province VARCHAR(100) DEFAULT 'Not Specified' AFTER city_municipality,
ADD COLUMN IF NOT EXISTS zip_code VARCHAR(10) AFTER province;

-- C. Contact Details (already have contact_number and email, adding telephone)
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS telephone_number VARCHAR(20) AFTER contact_number;

-- Optional Photo
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS photo_path VARCHAR(255) AFTER email;

-- D. Family & Household Information
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS household_head BOOLEAN DEFAULT FALSE AFTER household_id,
ADD COLUMN IF NOT EXISTS relationship_to_head VARCHAR(50) AFTER household_head,
ADD COLUMN IF NOT EXISTS household_members_count INT DEFAULT 1 AFTER relationship_to_head;

-- E. Demographic & Social Information
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS occupation VARCHAR(100) AFTER pwd,
ADD COLUMN IF NOT EXISTS employment_status ENUM('Employed', 'Unemployed', 'Student', 'Self-employed', 'Retired', 'Not applicable') AFTER occupation,
ADD COLUMN IF NOT EXISTS monthly_income_range VARCHAR(50) AFTER employment_status,
ADD COLUMN IF NOT EXISTS educational_attainment VARCHAR(100) AFTER monthly_income_range,
ADD COLUMN IF NOT EXISTS voter_precinct_number VARCHAR(20) AFTER voter_status;

-- F. Health & Special Status
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS disability_type VARCHAR(100) AFTER pwd,
ADD COLUMN IF NOT EXISTS pregnant BOOLEAN DEFAULT FALSE AFTER disability_type,
ADD COLUMN IF NOT EXISTS blood_type VARCHAR(10) AFTER pregnant;

-- G. Residency & Barangay Status
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS residency_status ENUM('Permanent', 'Temporary') DEFAULT 'Permanent' AFTER blood_type,
ADD COLUMN IF NOT EXISTS date_moved_in DATE AFTER residency_status,
ADD COLUMN IF NOT EXISTS length_of_stay VARCHAR(50) AFTER date_moved_in,
ADD COLUMN IF NOT EXISTS active_status ENUM('Active', 'Inactive') DEFAULT 'Active' AFTER length_of_stay,
ADD COLUMN IF NOT EXISTS reason_inactive VARCHAR(100) AFTER active_status;

-- H. Emergency Contact Information
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(100) AFTER reason_inactive,
ADD COLUMN IF NOT EXISTS emergency_relationship VARCHAR(50) AFTER emergency_contact_name,
ADD COLUMN IF NOT EXISTS emergency_contact_number VARCHAR(20) AFTER emergency_relationship,
ADD COLUMN IF NOT EXISTS emergency_address TEXT AFTER emergency_contact_number;

-- I. System & Administrative Fields
ALTER TABLE residents 
ADD COLUMN IF NOT EXISTS registered_by INT AFTER updated_at,
ADD COLUMN IF NOT EXISTS remarks TEXT AFTER registered_by;

-- Add foreign key for registered_by (references users table)
ALTER TABLE residents 
ADD CONSTRAINT fk_residents_registered_by 
FOREIGN KEY (registered_by) REFERENCES users(id);

-- Create households table if it doesn't exist
CREATE TABLE IF NOT EXISTS households (
    id INT PRIMARY KEY AUTO_INCREMENT,
    household_number VARCHAR(20) UNIQUE NOT NULL,
    house_no VARCHAR(20),
    street_name VARCHAR(100),
    purok_zone VARCHAR(50),
    barangay VARCHAR(100) DEFAULT 'Not Specified',
    city_municipality VARCHAR(100) DEFAULT 'Not Specified',
    province VARCHAR(100) DEFAULT 'Not Specified',
    zip_code VARCHAR(10),
    head_of_family VARCHAR(100),
    contact_number VARCHAR(20),
    total_members INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
