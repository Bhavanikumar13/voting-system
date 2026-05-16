<?php

// src/config/app.php
define('APP_NAME', 'Secure Online Voting System');
define('APP_ENV', 'development'); // 'production' or 'development'

// Security configs
define('BCRYPT_COST', 10);
define('VOTER_SESSION_TIMEOUT', 900); // 15 minutes
define('ADMIN_SESSION_TIMEOUT', 1800); // 30 minutes
define('OTP_EXPIRY_MINUTES', 15);

// File paths
define('UPLOADS_ROOT', __DIR__ . '/../../uploads');
define('LOGS_ROOT', __DIR__ . '/../../logs');
define('BACKUPS_ROOT', __DIR__ . '/../../backups');

// Check and create directories if they do not exist
foreach ([UPLOADS_ROOT . '/symbols', LOGS_ROOT, BACKUPS_ROOT] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
