<?php
// cron/db_backup.php

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/modules/AuditModule.php';

try {
    $pdo = Database::getConnection();
    
    // For demonstration, use basic variables. In prod, fetch from real env.
    $host = '127.0.0.1';
    $user = 'root';
    $pass = ''; // Insert pass if applicable
    $db = 'secure_voting_system';
    
    $filename = BACKUPS_ROOT . '/backup_' . gmdate('Ymd_His') . '.sql';
    
    // Note: providing password directly in cli can be insecure. 
    $command = sprintf("mysqldump -h %s -u %s %s > %s",
        escapeshellarg($host),
        escapeshellarg($user),
        escapeshellarg($db),
        escapeshellarg($filename)
    );
    
    exec($command, $output, $resultCode);
    
    if ($resultCode === 0) {
        AuditModule::log($pdo, 'backup_complete', '127.0.0.1', null, null, ['file_size' => filesize($filename)]);
        echo "Backup successful.\n";
        exit(0);
    } else {
        AuditModule::log($pdo, 'backup_failure', '127.0.0.1', null, null, ['error' => 'mysqldump returned ' . $resultCode]);
        echo "Backup failed.\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "Error during backup: " . $e->getMessage() . "\n";
    exit(1);
}
