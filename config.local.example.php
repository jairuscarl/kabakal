<?php
/**
 * Copy this file to config.local.php and fill in your SMTP login.
 * config.local.php is ignored by git, so the password stays on this computer / server.
 */
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USER', 'your-shop-address@gmail.com');
define('SMTP_PASS', 'your 16 character app password');
define('MAIL_FROM', 'your-shop-address@gmail.com');
define('MAIL_FROM_NAME', 'Kabakal Fitness');
