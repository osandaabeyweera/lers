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

// BR-03: how long a slot picked on the calendar is held. The countdown in lers.css also uses 5 minutes (300s).
const HOLD_MINUTES = 5;

// BR-07: check-in opens 10 minutes before the start and closes 15 minutes after it
const CHECKIN_EARLY_MINUTES = 10;
const CHECKIN_GRACE_MINUTES = 15;

const EQUIPMENT_CATEGORIES = ['Analytical', 'Electronics', 'Imaging', 'Microscopy', 'Separation', 'Spectroscopy'];

date_default_timezone_set(APP_TIMEZONE);
