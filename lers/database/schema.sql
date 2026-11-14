-- =====================================================================
-- LERS – Laboratory Equipment Reservation System
-- Database schema (MySQL 8.0). Follows the Chapter 01 ERD (Figure B.8)
-- plus the failed_logins / locked_until columns added in Chapter 03.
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
  CONSTRAINT fk_users_role       FOREIGN KEY (role_id)    REFERENCES roles(role_id),
  CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- equipment: CRUD 1 (managed by the Administrator)
-- ---------------------------------------------------------------------
CREATE TABLE equipment (
  equipment_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_tag         VARCHAR(30)  NOT NULL UNIQUE,
  name              VARCHAR(100) NOT NULL,
  category          VARCHAR(50)  NOT NULL,
  location          VARCHAR(100) NOT NULL,
  description       TEXT NULL,
  requires_approval BOOLEAN NOT NULL DEFAULT FALSE,
  status            ENUM('AVAILABLE','MAINTENANCE','RETIRED') NOT NULL DEFAULT 'AVAILABLE',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- qualifications: which Lab User may book which equipment
-- ---------------------------------------------------------------------
CREATE TABLE qualifications (
  qualification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  equipment_id     INT UNSIGNED NOT NULL,
  granted_by       INT UNSIGNED NOT NULL,
  granted_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_by       INT UNSIGNED NULL,
  revoked_at       DATETIME NULL,
  -- 1 while active, NULL once revoked: the UNIQUE key below then allows only
  -- one ACTIVE qualification per user + equipment, but keeps revoked history.
  active_key       TINYINT GENERATED ALWAYS AS (IF(revoked_at IS NULL, 1, NULL)) STORED,
  CONSTRAINT fk_q_user       FOREIGN KEY (user_id)      REFERENCES users(user_id),
  CONSTRAINT fk_q_equipment  FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
  CONSTRAINT fk_q_granted_by FOREIGN KEY (granted_by)   REFERENCES users(user_id),
  CONSTRAINT fk_q_revoked_by FOREIGN KEY (revoked_by)   REFERENCES users(user_id),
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
-- usage_sessions: actual check-in / check-out (used from Chapter 07)
-- ---------------------------------------------------------------------
CREATE TABLE usage_sessions (
  session_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL UNIQUE,
  check_in_at    DATETIME NOT NULL,
  check_out_at   DATETIME NULL,
  CONSTRAINT fk_s_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id)
);
