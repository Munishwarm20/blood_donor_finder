-- Select the existing blood_donor_db before importing this file in phpMyAdmin.
-- Run once against the original LifeDrop schema after backing up the database.
-- Existing donor, request, contact-request and admin records are retained.
ALTER TABLE blood_requests
    ADD COLUMN patient_age SMALLINT UNSIGNED NULL AFTER patient_name,
    ADD COLUMN units_required TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER blood_group,
    ADD COLUMN purpose ENUM('surgery', 'accident', 'anaemia', 'cancer_treatment', 'pregnancy_related_care', 'other') NOT NULL DEFAULT 'other' AFTER units_required,
    ADD COLUMN other_purpose VARCHAR(500) NULL AFTER purpose,
    ADD COLUMN hospital_address VARCHAR(255) NOT NULL DEFAULT '' AFTER hospital_name,
    ADD COLUMN required_date DATE NULL AFTER city,
    ADD COLUMN priority ENUM('normal', 'emergency') NOT NULL DEFAULT 'normal' AFTER required_date,
    ADD COLUMN contact_number VARCHAR(190) NOT NULL DEFAULT '' AFTER priority,
    ADD COLUMN additional_information TEXT NULL AFTER contact_number,
    MODIFY COLUMN status ENUM('pending', 'under_review', 'verified', 'donor_found', 'completed', 'rejected', 'in_progress', 'cancelled') NOT NULL DEFAULT 'pending',
    ADD KEY idx_requests_group_purpose_city (blood_group, purpose, city),
    ADD KEY idx_requests_priority_date (priority, required_date);

UPDATE blood_requests
SET units_required = GREATEST(COALESCE(units, 1), 1),
    contact_number = COALESCE(contact_info, ''),
    additional_information = additional_info;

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
