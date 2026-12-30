-- =====================================================================
-- LERS – demo data for development and the interim demo.
-- Run AFTER schema.sql.
--
-- All four demo accounts use the password:  Lers@2026
-- (stored below only as a bcrypt hash, the same way real users are stored)
-- =====================================================================
USE lers;

INSERT INTO roles (role_id, role_name) VALUES
  (1, 'ADMIN'), (2, 'TECHNICIAN'), (3, 'RESEARCHER'), (4, 'STUDENT');

INSERT INTO faculties (faculty_id, name) VALUES
  (1, 'Science'), (2, 'Engineering'), (3, 'Medicine'), (4, 'Computing');

INSERT INTO equipment_categories (category_id, name) VALUES
  (1, 'Analytical'), (2, 'Electronics'), (3, 'Imaging'), (4, 'Microscopy'), (5, 'Separation'), (6, 'Spectroscopy');

-- user 1 is the root Administrator, so created_by is NULL
INSERT INTO users (user_id, role_id, full_name, email, password_hash, must_reset_password, created_by) VALUES
  (1, 1, 'Lab Administrator', 'admin@lers.test',      '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, NULL),
  (2, 2, 'Lab Technician',    'tech@lers.test',       '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, 1),
  (3, 3, 'Demo Researcher',   'researcher@lers.test', '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, 1),
  (4, 4, 'Demo Student',      'student@lers.test',    '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, 1);

INSERT INTO equipment (asset_tag, name, category_id, location, description, requires_approval, status) VALUES
  ('SP-01',  'UV-Vis Spectrophotometer', 6, 'Lab A – Room 101', 'Shimadzu UV-1800, 190–1100 nm', FALSE, 'AVAILABLE'),
  ('MC-01',  'Compound Microscope',      4, 'Lab A – Room 102', '40x–1000x, digital camera',      FALSE, 'AVAILABLE'),
  ('CF-01',  'High-Speed Centrifuge',    5, 'Lab B – Room 201', 'Up to 20,000 rpm',               TRUE,  'AVAILABLE'),
  ('OS-01',  'Digital Oscilloscope',     2, 'Lab C – Room 305', '4-channel, 200 MHz',             FALSE, 'MAINTENANCE'),
  -- high-demand item: Student bookings need Administrator approval (hybrid approval, BR-05 as amended by CR-03)
  ('FM-01',  'Fluorescence Microscope',  3, 'Lab C – Room 012', 'High-demand: Student bookings need Administrator approval', TRUE, 'AVAILABLE');

-- the status history starts with the status each item has now (FR-55)
INSERT INTO equipment_status_history (equipment_id, status, reason, started_at)
  SELECT equipment_id, status, IF(status = 'MAINTENANCE', 'PLANNED', NULL), created_at FROM equipment;

-- the Technician (user 2) has qualified both Lab Users on the first three items,
-- and both on FM-01 so the approval queue can be demonstrated
INSERT INTO qualifications (user_id, equipment_id, granted_by) VALUES
  (3, 1, 2), (3, 2, 2), (3, 3, 2), (3, 5, 2),
  (4, 1, 2), (4, 2, 2), (4, 5, 2);

-- ---------------------------------------------------------------------
-- Approval-queue demo (CR-03). Two more Students, and bookings a few days
-- from today so the queue always has something to show:
--   * Demo Student and M. Fernando: ordinary pending requests
--   * K. Silva asked for FM-01 09:00–11:00, then Demo Researcher confirmed
--     10:00–11:00 (Researchers have priority) → shown as a time conflict
-- ---------------------------------------------------------------------
INSERT INTO users (user_id, role_id, full_name, email, password_hash, must_reset_password, created_by) VALUES
  (5, 4, 'K. Silva',    'ksilva@lers.test',    '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, NULL),
  (6, 4, 'M. Fernando', 'mfernando@lers.test', '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, NULL);

INSERT INTO qualifications (user_id, equipment_id, granted_by) VALUES
  (5, 5, 2),   -- K. Silva    → FM-01
  (6, 3, 2);   -- M. Fernando → CF-01

-- ---------------------------------------------------------------------
-- CR-02 demo. The accounts above count as already signed in, so default access
-- applies only to new accounts. OS-01 has no owner, to show the warning (FR-49).
-- ---------------------------------------------------------------------
UPDATE users SET defaults_applied_at = NOW() WHERE role_id IN (3, 4);
UPDATE users SET faculty_id = 1, specialization = 'Analytical chemistry' WHERE user_id = 3;
UPDATE users SET faculty_id = 1, year_of_study = 2 WHERE user_id = 4;
UPDATE users SET faculty_id = 1, year_of_study = 3, specialization = 'Biochemistry' WHERE user_id = 5;
UPDATE users SET faculty_id = 2, year_of_study = 2 WHERE user_id = 6;

INSERT INTO technician_categories (user_id, category_id) VALUES (2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6);
INSERT INTO equipment_owners (equipment_id, user_id, assigned_by) VALUES (1, 2, 1), (2, 2, 1), (3, 2, 1), (5, 2, 1);

INSERT INTO default_access_rules (rule_id, faculty_id, role_id, year_of_study, specialization, created_by) VALUES
  (1, 1, 4, NULL, NULL, 1),              -- every Science Student
  (2, 1, 4, 3, 'Biochemistry', 1),       -- third-year Biochemistry Students
  (3, 2, NULL, NULL, NULL, 1);           -- everyone in Engineering
INSERT INTO default_access_rule_equipment (rule_id, equipment_id) VALUES (1, 1), (1, 2), (2, 3), (3, 4);

INSERT INTO qualification_requests (user_id, equipment_id, reason) VALUES
  (5, 3, 'Final-year project: protein separation');   -- K. Silva asks for CF-01

INSERT INTO reservations (user_id, equipment_id, start_time, end_time, purpose, status, created_at) VALUES
  (4, 5, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '11:00:00'),
      'Imaging of stained tissue for a practical report', 'PENDING_APPROVAL', NOW() - INTERVAL 20 HOUR),
  (5, 5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '09:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '11:00:00'),
      'Final-year project – fluorescence imaging', 'PENDING_APPROVAL', NOW() - INTERVAL 30 HOUR),
  (3, 5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '11:00:00'),
      'Live-cell imaging (Researcher priority)', 'CONFIRMED', NOW() - INTERVAL 6 HOUR),
  (6, 3, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '14:00:00'), TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '15:00:00'),
      'Protein separation runs', 'PENDING_APPROVAL', NOW() - INTERVAL 4 HOUR);
