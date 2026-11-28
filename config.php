<?php
/**
 * config.php  -  THE ONLY FILE YOU EDIT WHEN GOING LIVE.
 *
 * Local (XAMPP):  DB_USER 'root', DB_PASS '' (empty), BASE_URL ''
 * Live hosting :  use the DB details from your hosting panel and set
 *                 BASE_URL to '' (site at domain root) or '/foldername'.
 */

// ---- Database ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'kabakal_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Site address ----
// Folder path of the site WITHOUT trailing slash. Use '' if the site is at the domain root.
define('BASE_URL', '');

// ---- Other settings ----
define('ROOT_PATH', __DIR__);                  // absolute folder path of the project
define('DEBUG', true);                         // set to false on the live site (hides error details)
define('MAX_IMAGE_SIZE', 3 * 1024 * 1024);     // 3 MB per image
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024);    // 50 MB per promo video
date_default_timezone_set('Asia/Manila');

// ---- Email (sends the 4-digit code when someone registers) ----
// Put the real SMTP login in config.local.php (it is in .gitignore, so the password never
// ends up in git). Copy config.local.example.php to config.local.php and fill it in.
// Gmail: SMTP_HOST 'smtp.gmail.com', port 587, SMTP_USER your Gmail address and
// SMTP_PASS a 16-character "App password" (Google Account > Security > App passwords).
// While SMTP_HOST is empty and DEBUG is true, the code is shown on the verify page instead
// of being emailed, so registering still works on a local XAMPP without mail set up.
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
defined('SMTP_HOST')      || define('SMTP_HOST', '');
defined('SMTP_PORT')      || define('SMTP_PORT', 587);
defined('SMTP_SECURE')    || define('SMTP_SECURE', 'tls');   // 'tls' (port 587) or 'ssl' (port 465)
defined('SMTP_USER')      || define('SMTP_USER', '');
defined('SMTP_PASS')      || define('SMTP_PASS', '');
defined('MAIL_FROM')      || define('MAIL_FROM', SMTP_USER);
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', 'Kabakal Fitness');
