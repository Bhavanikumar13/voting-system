<?php

// src/config/database.php
class Database {
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO {
        if (self::$pdo === null) {
            $host = '127.0.0.1';
            $db   = 'secure_voting_system';
            $user = 'root'; // Note: In production, use voting_app user
            $pass = '2441523773'; // Set appropriate password
            $charset = 'utf8mb4';

            $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Important for security
            ];

            try {
                self::$pdo = new PDO($dsn, $user, $pass, $options);
            } catch (\PDOException $e) {
                // In production, log this instead of echoing
                error_log("Database connection failed: " . $e->getMessage(), 3, __DIR__ . '/../../logs/error.log');
                throw new \PDOException($e->getMessage(), (int)$e->getCode());
            }
        }
        return self::$pdo;
    }
}
