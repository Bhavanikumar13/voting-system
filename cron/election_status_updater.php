<?php
// cron/election_status_updater.php

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/modules/ElectionModule.php';

try {
    $pdo = Database::getConnection();
    $electionModule = new ElectionModule($pdo, '127.0.0.1');
    $electionModule->runStatusUpdater();
    echo "Election status updated successfully.\n";
    exit(0);
} catch (Exception $e) {
    echo "Error updating election status: " . $e->getMessage() . "\n";
    exit(1);
}
