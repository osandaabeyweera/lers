-- =====================================================================
-- LERS – updates an EXISTING `lers` database for CR-05 and keeps its data.
-- (A new installation doesn't need this: schema.sql already has everything.)
--
-- 1. Finish update-cr02.sql first, if this database is older than CR-02.
-- 2. Make a backup (MySQL Workbench: Server → Data Export → lers).
-- 3. Run this file ONCE as root (File → Open SQL Script → ⚡ Execute all).
--
-- Usage from before this update has no condition or Technician, and the time equipment was
-- out of use before today is not known. The reports show both as "not recorded".
-- =====================================================================
USE lers;

-- usage_sessions: the condition at collection ("out") and at return ("in"), and who recorded it (FR-31, FR-32, FR-51)
ALTER TABLE usage_sessions
  ADD COLUMN condition_out ENUM('GOOD','MINOR_ISSUE','DAMAGED','NOT_WORKING') NULL AFTER check_out_at,
  ADD COLUMN note_out      VARCHAR(255) NULL AFTER condition_out,
  ADD COLUMN collected_by  INT UNSIGNED NULL AFTER note_out,
  ADD COLUMN condition_in  ENUM('GOOD','MINOR_ISSUE','DAMAGED','NOT_WORKING') NULL AFTER collected_by,
  ADD COLUMN note_in       VARCHAR(255) NULL AFTER condition_in,
  ADD COLUMN returned_by   INT UNSIGNED NULL AFTER note_in,
  ADD CONSTRAINT fk_s_collected_by FOREIGN KEY (collected_by) REFERENCES users(user_id),
  ADD CONSTRAINT fk_s_returned_by  FOREIGN KEY (returned_by)  REFERENCES users(user_id);

-- what a usage record said before and after a correction (FR-54)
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

-- when each item was Available, in Maintenance or Retired (FR-55)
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
-- it starts now, with the status each item has at this moment
INSERT INTO equipment_status_history (equipment_id, status, started_at)
  SELECT equipment_id, status, NOW() FROM equipment;
