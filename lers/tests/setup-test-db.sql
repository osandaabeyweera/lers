-- =====================================================================
-- One-time setup for the integration tests (Chapter 06).
-- Run ONCE as root (MySQL Workbench: open this file, then Execute all).
--
-- It creates an empty database `lers_test` and lets the app's limited user
-- (lers_app) create and drop tables in it. The tests build its tables from
-- schema.sql + seed.sql and reset the rows before every test. lers_app still has only
-- SELECT/INSERT/UPDATE/DELETE on the real `lers` database.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS lers_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON lers_test.* TO 'lers_app'@'localhost';
