CREATE DATABASE IF NOT EXISTS blood_donor_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE blood_donor_db;

CREATE TABLE IF NOT EXISTS donors (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    gender ENUM('Female', 'Male', 'Non-binary', 'Prefer not to say') NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') NOT NULL,
    city VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_donors_email (email),
    UNIQUE KEY uq_donors_phone (phone),
    KEY idx_donors_search (blood_group, city, is_available),
    KEY idx_donors_name (full_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(60) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blood_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id BIGINT UNSIGNED NOT NULL,
    patient_name VARCHAR(120) NOT NULL,
    patient_age SMALLINT UNSIGNED NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') NOT NULL,
    units_required TINYINT UNSIGNED NOT NULL,
    purpose ENUM('surgery', 'accident', 'anaemia', 'cancer_treatment', 'pregnancy_related_care', 'other') NOT NULL,
    other_purpose VARCHAR(500) NULL,
    hospital_name VARCHAR(160) NOT NULL,
    hospital_address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    required_date DATE NOT NULL,
    priority ENUM('normal', 'emergency') NOT NULL DEFAULT 'normal',
    contact_number VARCHAR(25) NOT NULL,
    additional_information TEXT NULL,
    units TINYINT UNSIGNED NOT NULL DEFAULT 1,
    contact_info VARCHAR(190) NOT NULL DEFAULT '',
    additional_info TEXT NULL,
    status ENUM('pending', 'under_review', 'verified', 'donor_found', 'completed', 'rejected', 'in_progress', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_requests_status_created (status, created_at),
    KEY idx_requests_requester (requester_id, created_at),
    KEY idx_requests_group_purpose_city (blood_group, purpose, city),
    KEY idx_requests_priority_date (priority, required_date),
    CONSTRAINT fk_requests_requester FOREIGN KEY (requester_id) REFERENCES donors (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id BIGINT UNSIGNED NOT NULL,
    donor_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'declined') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contact_request_pair (requester_id, donor_id),
    KEY idx_contact_donor_status (donor_id, status, created_at),
    KEY idx_contact_requester (requester_id, created_at),
    CONSTRAINT fk_contact_requester FOREIGN KEY (requester_id) REFERENCES donors (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_contact_donor FOREIGN KEY (donor_id) REFERENCES donors (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS donor_medical_information (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    donor_id BIGINT UNSIGNED NOT NULL,
    medical_conditions TEXT NULL,
    current_medication TEXT NULL,
    previous_donation_date DATE NULL,
    health_declaration TEXT NULL,
    consent_at TIMESTAMP NOT NULL,
    deletion_requested_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_medical_donor (donor_id),
    KEY idx_medical_deletion_request (deletion_requested_at),
    CONSTRAINT fk_medical_donor FOREIGN KEY (donor_id) REFERENCES donors (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_type ENUM('donor', 'blood_request') NOT NULL,
    owner_id BIGINT UNSIGNED NOT NULL,
    donor_id BIGINT UNSIGNED NULL,
    blood_request_id BIGINT UNSIGNED NULL,
    document_type ENUM('medical_clearance', 'hospital_requirement_note', 'doctor_supporting_document') NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(80) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    verification_status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    verified_by BIGINT UNSIGNED NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_document_stored_filename (stored_filename),
    UNIQUE KEY uq_document_owner_type (owner_type, owner_id, document_type),
    KEY idx_documents_review (owner_type, verification_status, uploaded_at),
    KEY idx_documents_donor (donor_id, document_type),
    KEY idx_documents_request (blood_request_id, document_type),
    CONSTRAINT fk_documents_donor FOREIGN KEY (donor_id) REFERENCES donors (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_documents_request FOREIGN KEY (blood_request_id) REFERENCES blood_requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_documents_verified_by FOREIGN KEY (verified_by) REFERENCES admin (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS document_audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    document_id BIGINT UNSIGNED NULL,
    admin_id BIGINT UNSIGNED NULL,
    action ENUM('uploaded', 'verification_changed', 'deleted') NOT NULL,
    previous_status ENUM('pending', 'verified', 'rejected') NULL,
    new_status ENUM('pending', 'verified', 'rejected') NULL,
    notes VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_document_audit_document (document_id, created_at),
    KEY idx_document_audit_admin (admin_id, created_at),
    CONSTRAINT fk_document_audit_document FOREIGN KEY (document_id) REFERENCES documents (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_document_audit_admin FOREIGN KEY (admin_id) REFERENCES admin (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
