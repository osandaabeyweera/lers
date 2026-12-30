-- =====================================================================
-- LERS – Laboratory Equipment Reservation System
-- Database schema (MySQL 8.0). Follows the Chapter 01 ERD (Figure B.8)
-- plus the failed_logins / locked_until columns added in Chapter 03 and
-- CR-02 (docs/requirements-changes.md): profiles, default access, requests,
-- technician scope and ownership. CR-05: conditions, corrections, status history.
--
-- Run in MySQL Workbench: File → Open SQL Script → this file → ⚡ (Execute all)
-- WARNING: it drops and recreates the `lers` database, so all data is lost.
-- =====================================================================

DROP DATABASE IF EXISTS lers;
CREATE DATABASE lers CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lers;

-- ---------------------------------------------------------------------
-- roles: lookup table (ADMIN, TECHNICIAN, RESEARCHER, STUDENT)
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  role_id   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(20) NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------
-- faculties, equipment_categories: lookup tables (CR-02)
-- ---------------------------------------------------------------------
CREATE TABLE faculties (
  faculty_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE equipment_categories (
  category_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50) NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------
-- users: everyone who can log in
-- ---------------------------------------------------------------------
CREATE TABLE users (
  user_id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id             TINYINT UNSIGNED NOT NULL,
  full_name           VARCHAR(100) NOT NULL,
  email               VARCHAR(150) NOT NULL UNIQUE,
  password_hash       VARCHAR(255) NOT NULL,            -- bcrypt, never the real password (NFR-01)
  must_reset_password BOOLEAN NOT NULL DEFAULT TRUE,
  is_active           BOOLEAN NOT NULL DEFAULT TRUE,    -- false = deactivated (BR-10: no hard delete)
  failed_logins       TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- Chapter 03
  locked_until        DATETIME NULL,                        -- Chapter 03
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by          INT UNSIGNED NULL,
  last_login_at       DATETIME NULL,
  faculty_id          TINYINT UNSIGNED NULL,            -- academic profile of Researchers and Students (FR-41)
  year_of_study       TINYINT UNSIGNED NULL,            -- Students only
  specialization      VARCHAR(100) NULL,
  defaults_applied_at DATETIME NULL,                    -- default access is given once (BR-15)
  CONSTRAINT fk_users_role       FOREIGN KEY (role_id)    REFERENCES roles(role_id),
  CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(user_id),
  CONSTRAINT fk_users_faculty    FOREIGN KEY (faculty_id) REFERENCES faculties(faculty_id)
);

-- ---------------------------------------------------------------------
-- equipment: CRUD 1 (managed by the Administrator)
-- ---------------------------------------------------------------------
CREATE TABLE equipment (
  equipment_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_tag         VARCHAR(30)  NOT NULL UNIQUE,
  name              VARCHAR(100) NOT NULL,
  category_id       TINYINT UNSIGNED NOT NULL,
  location          VARCHAR(100) NOT NULL,
  description       TEXT NULL,
  requires_approval BOOLEAN NOT NULL DEFAULT FALSE,
  status            ENUM('AVAILABLE','MAINTENANCE','RETIRED') NOT NULL DEFAULT 'AVAILABLE',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_e_category FOREIGN KEY (category_id) REFERENCES equipment_categories(category_id)
);

-- ---------------------------------------------------------------------
-- Technician scope and ownership (FR-47, FR-48). These rows say how things are now,
-- so they are deleted when the Administrator changes them.
-- ---------------------------------------------------------------------
CREATE TABLE technician_categories (
  user_id     INT UNSIGNED NOT NULL,
  category_id TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, category_id),
  CONSTRAINT fk_tc_user     FOREIGN KEY (user_id)     REFERENCES users(user_id),
  CONSTRAINT fk_tc_category FOREIGN KEY (category_id) REFERENCES equipment_categories(category_id)
);

CREATE TABLE equipment_owners (
  equipment_id INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  assigned_by  INT UNSIGNED NOT NULL,
  assigned_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (equipment_id, user_id),
  CONSTRAINT fk_eo_equipment   FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
  CONSTRAINT fk_eo_user        FOREIGN KEY (user_id)      REFERENCES users(user_id),
  CONSTRAINT fk_eo_assigned_by FOREIGN KEY (assigned_by)  REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- default access rules: equipment granted at the first sign-in (FR-42).
-- An empty condition (NULL) matches everyone.
-- ---------------------------------------------------------------------
CREATE TABLE default_access_rules (
  rule_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  faculty_id     TINYINT UNSIGNED NOT NULL,
  role_id        TINYINT UNSIGNED NULL,
  year_of_study  TINYINT UNSIGNED NULL,
  specialization VARCHAR(100) NULL,
  is_active      BOOLEAN NOT NULL DEFAULT TRUE,
  created_by     INT UNSIGNED NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dar_faculty    FOREIGN KEY (faculty_id) REFERENCES faculties(faculty_id),
  CONSTRAINT fk_dar_role       FOREIGN KEY (role_id)    REFERENCES roles(role_id),
  CONSTRAINT fk_dar_created_by FOREIGN KEY (created_by) REFERENCES users(user_id)
);

CREATE TABLE default_access_rule_equipment (
  rule_id      INT UNSIGNED NOT NULL,
  equipment_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (rule_id, equipment_id),
  CONSTRAINT fk_dare_rule      FOREIGN KEY (rule_id)      REFERENCES default_access_rules(rule_id),
  CONSTRAINT fk_dare_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id)
);

-- ---------------------------------------------------------------------
-- qualification_requests: a Lab User asks for equipment (FR-44 – FR-46).
-- open_key allows only one PENDING request per user + equipment (BR-14).
-- ---------------------------------------------------------------------
CREATE TABLE qualification_requests (
  request_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  equipment_id     INT UNSIGNED NOT NULL,
  reason           VARCHAR(255) NULL,
  status           ENUM('PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  decided_by       INT UNSIGNED NULL,
  decided_at       DATETIME NULL,
  rejection_reason VARCHAR(255) NULL,
  cancel_reason    VARCHAR(255) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  open_key         TINYINT GENERATED ALWAYS AS (IF(status = 'PENDING', 1, NULL)) STORED,
  CONSTRAINT fk_qr_user       FOREIGN KEY (user_id)      REFERENCES users(user_id),
  CONSTRAINT fk_qr_equipment  FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
  CONSTRAINT fk_qr_decided_by FOREIGN KEY (decided_by)   REFERENCES users(user_id),
  UNIQUE KEY uq_open_request (user_id, equipment_id, open_key)
);

-- ---------------------------------------------------------------------
-- qualifications: which Lab User may book which equipment
-- ---------------------------------------------------------------------
CREATE TABLE qualifications (
  qualification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  equipment_id     INT UNSIGNED NOT NULL,
  granted_by       INT UNSIGNED NULL,                   -- NULL = the system, by a default access rule
  granted_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  source           ENUM('MANUAL','DEFAULT_RULE','REQUEST') NOT NULL DEFAULT 'MANUAL',
  request_id       INT UNSIGNED NULL,
  revoked_by       INT UNSIGNED NULL,
  revoked_at       DATETIME NULL,
  -- 1 while active, NULL once revoked: the UNIQUE key below then allows only
  -- one ACTIVE qualification per user + equipment, but keeps revoked history.
  active_key       TINYINT GENERATED ALWAYS AS (IF(revoked_at IS NULL, 1, NULL)) STORED,
  CONSTRAINT fk_q_user       FOREIGN KEY (user_id)      REFERENCES users(user_id),
  CONSTRAINT fk_q_equipment  FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
  CONSTRAINT fk_q_granted_by FOREIGN KEY (granted_by)   REFERENCES users(user_id),
  CONSTRAINT fk_q_revoked_by FOREIGN KEY (revoked_by)   REFERENCES users(user_id),
  CONSTRAINT fk_q_request    FOREIGN KEY (request_id)   REFERENCES qualification_requests(request_id),
  UNIQUE KEY uq_active_qualification (user_id, equipment_id, active_key)
);

-- ---------------------------------------------------------------------
-- reservations: CRUD 2 (made by Researchers and Students)
-- ---------------------------------------------------------------------
CREATE TABLE reservations (
  reservation_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  equipment_id     INT UNSIGNED NOT NULL,
  start_time       DATETIME NOT NULL,
  end_time         DATETIME NOT NULL,
  purpose          VARCHAR(255) NULL,
  status           ENUM('HELD','PENDING_APPROVAL','CONFIRMED','IN_USE','COMPLETED',
                        'NO_SHOW','REJECTED','EXPIRED','CANCELLED') NOT NULL DEFAULT 'HELD',
  hold_expires_at  DATETIME NULL,
  decided_by       INT UNSIGNED NULL,
  decided_at       DATETIME NULL,
  rejection_reason VARCHAR(255) NULL,
  cancelled_by     INT UNSIGNED NULL,
  cancelled_at     DATETIME NULL,
  cancel_reason    VARCHAR(255) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_r_user         FOREIGN KEY (user_id)      REFERENCES users(user_id),
  CONSTRAINT fk_r_equipment    FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
  CONSTRAINT fk_r_decided_by   FOREIGN KEY (decided_by)   REFERENCES users(user_id),
  CONSTRAINT fk_r_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(user_id),
  CONSTRAINT chk_r_times CHECK (end_time > start_time),
  INDEX idx_r_overlap (equipment_id, start_time, end_time),
  INDEX idx_r_user    (user_id, start_time),
  INDEX idx_r_status  (status)
);

-- ---------------------------------------------------------------------
-- usage_sessions: actual collection (check_in_at) and return (check_out_at),
-- recorded by a Technician (CR-05). "out" = when it was collected, "in" = when it came back.
-- Conditions are listed from best to worst: reports compare them (BR-21).
-- NULL = not recorded (sessions from before CR-05).
-- ---------------------------------------------------------------------
CREATE TABLE usage_sessions (
  session_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL UNIQUE,
  check_in_at    DATETIME NOT NULL,
  check_out_at   DATETIME NULL,
  condition_out  ENUM('GOOD','MINOR_ISSUE','DAMAGED','NOT_WORKING') NULL,
  note_out       VARCHAR(255) NULL,
  collected_by   INT UNSIGNED NULL,
  condition_in   ENUM('GOOD','MINOR_ISSUE','DAMAGED','NOT_WORKING') NULL,
  note_in        VARCHAR(255) NULL,
  returned_by    INT UNSIGNED NULL,
  CONSTRAINT fk_s_reservation  FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id),
  CONSTRAINT fk_s_collected_by FOREIGN KEY (collected_by)   REFERENCES users(user_id),
  CONSTRAINT fk_s_returned_by  FOREIGN KEY (returned_by)    REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- usage_corrections: what a usage record said before and after a Technician
-- corrected it (FR-54, BR-20)
-- ---------------------------------------------------------------------
CREATE TABLE usage_corrections (
  correction_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id    INT UNSIGNED NOT NULL,
  old_status        VARCHAR(20) NOT NULL,
  new_status        VARCHAR(20) NOT NULL,
  old_check_in_at   DATETIME NULL,
  new_check_in_at   DATETIME NOT NULL,
  old_check_out_at  DATETIME NULL,
  new_check_out_at  DATETIME NULL,
  old_condition_out VARCHAR(20) NULL,
  new_condition_out VARCHAR(20) NOT NULL,
  old_condition_in  VARCHAR(20) NULL,
  new_condition_in  VARCHAR(20) NULL,
  old_note_out      VARCHAR(255) NULL,
  new_note_out      VARCHAR(255) NULL,
  old_note_in       VARCHAR(255) NULL,
  new_note_in       VARCHAR(255) NULL,
  reason            VARCHAR(255) NOT NULL,
  corrected_by      INT UNSIGNED NOT NULL,
  corrected_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_uc_reservation  FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id),
  CONSTRAINT fk_uc_corrected_by FOREIGN KEY (corrected_by)   REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- equipment_status_history: when each item was Available, in Maintenance or
-- Retired (FR-55). The row that applies now has no ended_at.
-- ---------------------------------------------------------------------
CREATE TABLE equipment_status_history (
  history_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  equipment_id INT UNSIGNED NOT NULL,
  status       ENUM('AVAILABLE','MAINTENANCE','RETIRED') NOT NULL,
  reason       ENUM('PLANNED','BROKEN') NULL,           -- for MAINTENANCE; NULL = not recorded
  note         VARCHAR(255) NULL,
  changed_by   INT UNSIGNED NULL,
  started_at   DATETIME NOT NULL,
  ended_at     DATETIME NULL,
  CONSTRAINT fk_esh_equipment  FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
  CONSTRAINT fk_esh_changed_by FOREIGN KEY (changed_by)   REFERENCES users(user_id),
  INDEX idx_esh_equipment (equipment_id, started_at)
);
