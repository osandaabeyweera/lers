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

-- user 1 is the root Administrator, so created_by is NULL
INSERT INTO users (user_id, role_id, full_name, email, password_hash, must_reset_password, created_by) VALUES
  (1, 1, 'Lab Administrator', 'admin@lers.test',      '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, NULL),
  (2, 2, 'Lab Technician',    'tech@lers.test',       '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, 1),
  (3, 3, 'Demo Researcher',   'researcher@lers.test', '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, 1),
  (4, 4, 'Demo Student',      'student@lers.test',    '$2y$12$1rpp3nJMiksYtH31cToHy.2M2Pvvz/wfy5rP2f3H.5.sBAdCzWzNS', FALSE, 1);

INSERT INTO equipment (asset_tag, name, category, location, description, requires_approval, status) VALUES
  ('SP-01',  'UV-Vis Spectrophotometer', 'Spectroscopy', 'Lab A – Room 101', 'Shimadzu UV-1800, 190–1100 nm', FALSE, 'AVAILABLE'),
  ('MC-01',  'Compound Microscope',      'Microscopy',   'Lab A – Room 102', '40x–1000x, digital camera',      FALSE, 'AVAILABLE'),
  ('CF-01',  'High-Speed Centrifuge',    'Separation',   'Lab B – Room 201', 'Up to 20,000 rpm',               TRUE,  'AVAILABLE'),
  ('OS-01',  'Digital Oscilloscope',     'Electronics',  'Lab C – Room 305', '4-channel, 200 MHz',             FALSE, 'MAINTENANCE'),
  -- high-demand item: Student bookings need Administrator approval (hybrid approval, BR-05 as amended by CR-03)
  ('FM-01',  'Fluorescence Microscope',  'Imaging',      'Lab C – Room 012', 'High-demand: Student bookings need Administrator approval', TRUE, 'AVAILABLE');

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

INSERT INTO reservations (user_id, equipment_id, start_time, end_time, purpose, status, created_at) VALUES
  (4, 5, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '11:00:00'),
      'Imaging of stained tissue for a practical report', 'PENDING_APPROVAL', NOW() - INTERVAL 20 HOUR),
  (5, 5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '09:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '11:00:00'),
      'Final-year project – fluorescence imaging', 'PENDING_APPROVAL', NOW() - INTERVAL 30 HOUR),
  (3, 5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '11:00:00'),
      'Live-cell imaging (Researcher priority)', 'CONFIRMED', NOW() - INTERVAL 6 HOUR),
  (6, 3, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '14:00:00'), TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '15:00:00'),
      'Protein separation runs', 'PENDING_APPROVAL', NOW() - INTERVAL 4 HOUR);
