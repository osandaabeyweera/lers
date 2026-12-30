-- =====================================================================
-- LERS – updates an EXISTING `lers` database for CR-02 and keeps its data.
-- (A new installation doesn't need this: schema.sql already has everything.)
--
-- 1. Make a backup first (MySQL Workbench: Server → Data Export → lers).
-- 2. Run this file ONCE as root (File → Open SQL Script → ⚡ Execute all).
--
-- Technicians who already exist get every category as their scope, so they can do what
-- they could before. Accounts that have signed in already don't get default access later.
-- =====================================================================
USE lers;

-- MySQL Workbench's "safe update mode" would stop the UPDATE statements below. Off for this connection only.
SET @old_safe_updates = @@SQL_SAFE_UPDATES;
SET SQL_SAFE_UPDATES = 0;

CREATE TABLE faculties (
  faculty_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL UNIQUE
);
INSERT INTO faculties (name) VALUES ('Science'), ('Engineering'), ('Medicine'), ('Computing');

CREATE TABLE equipment_categories (
  category_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50) NOT NULL UNIQUE
);
INSERT INTO equipment_categories (name) VALUES
  ('Analytical'), ('Electronics'), ('Imaging'), ('Microscopy'), ('Separation'), ('Spectroscopy');
INSERT IGNORE INTO equipment_categories (name) SELECT DISTINCT category FROM equipment;

-- users: academic profile (FR-41) and when default access was given (FR-43)
ALTER TABLE users
  ADD COLUMN faculty_id          TINYINT UNSIGNED NULL AFTER last_login_at,
  ADD COLUMN year_of_study       TINYINT UNSIGNED NULL AFTER faculty_id,
  ADD COLUMN specialization      VARCHAR(100) NULL AFTER year_of_study,
  ADD COLUMN defaults_applied_at DATETIME NULL AFTER specialization,
  ADD CONSTRAINT fk_users_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(faculty_id);
UPDATE users SET defaults_applied_at = last_login_at WHERE last_login_at IS NOT NULL;

-- equipment: the category becomes a reference to equipment_categories
ALTER TABLE equipment ADD COLUMN category_id TINYINT UNSIGNED NULL AFTER category;
UPDATE equipment e JOIN equipment_categories c ON c.name = e.category
   SET e.category_id = c.category_id, e.updated_at = e.updated_at;
ALTER TABLE equipment
  DROP COLUMN category,
  MODIFY COLUMN category_id TINYINT UNSIGNED NOT NULL,
  ADD CONSTRAINT fk_e_category FOREIGN KEY (category_id) REFERENCES equipment_categories(category_id);

CREATE TABLE technician_categories (
  user_id     INT UNSIGNED NOT NULL,
  category_id TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, category_id),
  CONSTRAINT fk_tc_user     FOREIGN KEY (user_id)     REFERENCES users(user_id),
  CONSTRAINT fk_tc_category FOREIGN KEY (category_id) REFERENCES equipment_categories(category_id)
);
INSERT INTO technician_categories (user_id, category_id)
  SELECT u.user_id, c.category_id
    FROM users u JOIN roles r ON r.role_id = u.role_id CROSS JOIN equipment_categories c
   WHERE r.role_name = 'TECHNICIAN';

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

-- qualifications: how each one was granted; the system has no user id
ALTER TABLE qualifications
  MODIFY COLUMN granted_by INT UNSIGNED NULL,
  ADD COLUMN source     ENUM('MANUAL','DEFAULT_RULE','REQUEST') NOT NULL DEFAULT 'MANUAL' AFTER granted_at,
  ADD COLUMN request_id INT UNSIGNED NULL AFTER source,
  ADD CONSTRAINT fk_q_request FOREIGN KEY (request_id) REFERENCES qualification_requests(request_id);

SET SQL_SAFE_UPDATES = @old_safe_updates;
