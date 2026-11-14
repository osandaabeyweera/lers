<?php
// Copy this file to config.local.php and put your real values there.
// config.local.php is git-ignored, so the password never gets committed.

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'lers';
const DB_USER = 'lers_app';        // the limited user created for the app (not root)
const DB_PASS = 'change-me';

const APP_DEBUG = true;            // true = show error details in the browser (development only)
