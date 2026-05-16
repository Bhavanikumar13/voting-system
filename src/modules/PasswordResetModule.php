<?php
// src/modules/PasswordResetModule.php

require_once __DIR__ . '/../helpers/Result.php';
require_once __DIR__ . '/../helpers/Mailer.php';
require_once __DIR__ . '/AuditModule.php';

class PasswordResetModule {
    private PDO $pdo;
    private string $ip;

    public function __construct(PDO $pdo, string $ip) {
        $this->pdo = $pdo;
        $this->ip = $ip;
    }

    public function requestReset(string $email): void {
        $stmt = $this->pdo->prepare("SELECT id, 'voter' AS user_type FROM voters WHERE email = ? UNION SELECT id, 'admin' AS user_type FROM admins WHERE email = ?");
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch();

        if ($user) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hash = password_hash($otp, PASSWORD_BCRYPT, ['cost' => 10]);
            
            $stmt = $this->pdo->prepare("INSERT INTO password_resets (user_id, user_type, otp_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE))");
            $stmt->execute([$user['id'], $user['user_type'], $hash]);
            
            Mailer::send($email, "Password Reset OTP", "Your OTP is: $otp");
            AuditModule::log($this->pdo, 'password_reset_request', $this->ip, $user['id'], $user['user_type']);
        }
    }
}
