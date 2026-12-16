-- MemSight Database Schema
-- Web-Based Explainable Memory Malware Detection and Forensic Analysis System

CREATE DATABASE IF NOT EXISTS memsight CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE memsight;

-- Investigators (authenticated analysts)
CREATE TABLE IF NOT EXISTS investigators (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    organization VARCHAR(160) DEFAULT NULL,
    role ENUM('investigator','admin') NOT NULL DEFAULT 'investigator',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB;

-- Uploaded files + integrity (SHA-256)
CREATE TABLE IF NOT EXISTS uploads (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    investigator_id INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    sha256_hash CHAR(64) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    sample_count INT UNSIGNED DEFAULT 0,
    integrity_status ENUM('new','matched','modified') NOT NULL DEFAULT 'new',
    previous_hash CHAR(64) DEFAULT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_uploads_hash (sha256_hash),
    INDEX idx_uploads_name (original_name),
    CONSTRAINT fk_uploads_investigator FOREIGN KEY (investigator_id)
        REFERENCES investigators(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Analysis sessions (one CSV upload run)
CREATE TABLE IF NOT EXISTS analyses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    investigator_id INT UNSIGNED NOT NULL,
    upload_id INT UNSIGNED NOT NULL,
    status ENUM('pending','processing','completed','failed') NOT NULL DEFAULT 'pending',
    total_samples INT UNSIGNED DEFAULT 0,
    malware_count INT UNSIGNED DEFAULT 0,
    benign_count INT UNSIGNED DEFAULT 0,
    high_priority_count INT UNSIGNED DEFAULT 0,
    error_message TEXT DEFAULT NULL,
    started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_analyses_investigator FOREIGN KEY (investigator_id)
        REFERENCES investigators(id) ON DELETE CASCADE,
    CONSTRAINT fk_analyses_upload FOREIGN KEY (upload_id)
        REFERENCES uploads(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Per-sample prediction results
CREATE TABLE IF NOT EXISTS predictions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT UNSIGNED NOT NULL,
    sample_index INT UNSIGNED NOT NULL,
    predicted_class VARCHAR(40) NOT NULL,
    malware_type VARCHAR(60) DEFAULT NULL,
    confidence DECIMAL(6,4) NOT NULL,
    investigation_priority ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Low',
    top_features_json JSON DEFAULT NULL,
    shap_json JSON DEFAULT NULL,
    impact_summary TEXT DEFAULT NULL,
    recommendations_json JSON DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pred_analysis (analysis_id),
    CONSTRAINT fk_predictions_analysis FOREIGN KEY (analysis_id)
        REFERENCES analyses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Generated PDF reports
CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT UNSIGNED NOT NULL UNIQUE,
    investigator_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_analysis FOREIGN KEY (analysis_id)
        REFERENCES analyses(id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_investigator FOREIGN KEY (investigator_id)
        REFERENCES investigators(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Basic analysis / security audit log (SR-10)
CREATE TABLE IF NOT EXISTS analysis_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    investigator_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(80) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_logs_investigator (investigator_id)
) ENGINE=InnoDB;

-- File integrity history (first-seen hash per original filename)
CREATE TABLE IF NOT EXISTS file_integrity (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    original_name VARCHAR(255) NOT NULL,
    first_sha256 CHAR(64) NOT NULL,
    first_upload_id INT UNSIGNED NOT NULL,
    first_investigator_id INT UNSIGNED NOT NULL,
    first_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_file_name (original_name)
) ENGINE=InnoDB;

-- Default demo investigator (password: MemSight@2026)
INSERT INTO investigators (full_name, email, username, password_hash, organization, role)
VALUES (
    'Demo Investigator',
    'investigator@memsight.local',
    'investigator',
    '$2y$10$WEqqXAiRPTlvyfm78ldN0OZpejm4oNkPcLFiqugJsQiERoeGW4XFC',
    'MemSight Security Lab',
    'investigator'
)
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);
