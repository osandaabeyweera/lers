<?php
// =====================================================================
// LERS configuration. Business constants live here in one place (NFR-17).
// Secrets (the database password) live in config.local.php, which Git ignores.
// =====================================================================
declare(strict_types=1);

$localConfig = __DIR__ . '/config.local.php';
if (!is_file($localConfig)) {
    exit('Missing config/config.local.php. Copy config.example.php to config.local.php and fill in your database password.');
}
require $localConfig;

const APP_NAME             = 'LERS';
const APP_TIMEZONE         = 'Asia/Colombo';
const SESSION_IDLE_SECONDS = 30 * 60;   // FR-06: sign out after 30 minutes of inactivity
const LOGIN_MAX_ATTEMPTS   = 5;         // lock the account after 5 wrong passwords in a row…
const LOGIN_LOCK_MINUTES   = 15;        // …for 15 minutes (Chapter 03: failed_logins / locked_until)

// BR-01: 30-minute slots inside lab hours, same day
const LAB_OPEN     = '08:00';
const LAB_CLOSE    = '18:00';
const SLOT_MINUTES = 30;

// BR-03: how long a slot picked on the calendar is held.
const HOLD_MINUTES = 5;

// BR-07: a Technician can hand the equipment over from 10 minutes before the start until the end of the booking
const COLLECT_EARLY_MINUTES = 10;
// FR-53: from 15 minutes after the start, a Technician can mark a booking nobody collected as a no-show
const NO_SHOW_AFTER_MINUTES = 15;
// CR-05: equipment that is not back 15 minutes after the booking ended is overdue
const RETURN_GRACE_MINUTES = 15;

const STUDY_YEARS = [1, 2, 3, 4];   // FR-41: a Student's year of study

date_default_timezone_set(APP_TIMEZONE);
