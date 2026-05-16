<?php
// src/modules/VoterModule.php

require_once __DIR__ . '/../helpers/Result.php';
require_once __DIR__ . '/AuditModule.php';
require_once __DIR__ . '/../config/app.php';

class VoterModule {
    private PDO $pdo;
    private string $ip;

    public function __construct(PDO $pdo, string $ip) {
        $this->pdo = $pdo;
        $this->ip = $ip;
    }

    public function register(array $data): Result {
        // Validation would be done by Validator helper in full implementation
        $fullName = $data['full_name'] ?? '';
        $nationalId = $data['national_id'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($fullName) || empty($nationalId) || empty($email) || empty($password)) {
            return Result::fail('All fields are required.');
        }

        // Check duplicates
        $stmt = $this->pdo->prepare('SELECT id FROM voters WHERE email = ? OR national_id = ?');
        $stmt->execute([$email, $nationalId]);
        if ($stmt->fetch()) {
            return Result::fail('Email or National ID already registered.');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO voters (full_name, national_id, email, password_hash) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$fullName, $nationalId, $email, $hash]);
            $voterId = $this->pdo->lastInsertId();
            
            $this->pdo->commit();
            
            AuditModule::log($this->pdo, 'voter_registration', $this->ip, $voterId, 'voter');
            return Result::ok('Registration successful. Your account is pending admin approval.');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return Result::fail('Registration failed due to a server error.');
        }
    }

    public function login(string $email, string $password): Result {
        $stmt = $this->pdo->prepare('SELECT * FROM voters WHERE email = ?');
        $stmt->execute([$email]);
        $voter = $stmt->fetch();

        if (!$voter) {
            AuditModule::log($this->pdo, 'voter_login_failure', $this->ip);
            return Result::fail("Invalid credentials.");
        }
        
        if ($voter['status'] === 'pending') {
            return Result::fail("Your account is pending admin approval.");
        }
        if ($voter['status'] === 'rejected' || $voter['status'] === 'deactivated') {
            return Result::fail("Your account has been deactivated.");
        }

        if ($voter['locked_until'] && strtotime($voter['locked_until']) > time()) {
            return Result::fail("Account locked due to too many failed attempts.");
        }

        if (!password_verify($password, $voter['password_hash'])) {
            $attempts = $voter['failed_attempts'] + 1;
            if ($attempts >= 5) {
                $lockUntil = date('Y-m-d H:i:s', time() + 900); // 15 mins
                $this->pdo->prepare('UPDATE voters SET failed_attempts = ?, locked_until = ? WHERE id = ?')->execute([$attempts, $lockUntil, $voter['id']]);
            } else {
                $this->pdo->prepare('UPDATE voters SET failed_attempts = ? WHERE id = ?')->execute([$attempts, $voter['id']]);
            }
            AuditModule::log($this->pdo, 'voter_login_failure', $this->ip, $voter['id'], 'voter');
            return Result::fail("Invalid credentials.");
        }

        // Success
        $token = bin2hex(random_bytes(32));
        $this->pdo->prepare('DELETE FROM sessions WHERE user_id = ? AND user_type = "voter"')->execute([$voter['id']]);
        $this->pdo->prepare('INSERT INTO sessions (session_token, user_id, user_type, ip_address, last_active) VALUES (?, ?, "voter", ?, NOW())')
            ->execute([$token, $voter['id'], $this->ip]);

        setcookie('session_token', $token, ['expires' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
        $this->pdo->prepare('UPDATE voters SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$voter['id']]);
        
        AuditModule::log($this->pdo, 'voter_login_success', $this->ip, $voter['id'], 'voter');
        return Result::ok();
    }

    public function logout(string $token): void {
        $this->pdo->prepare('DELETE FROM sessions WHERE session_token = ?')->execute([$token]);
        AuditModule::log($this->pdo, 'user_logout', $this->ip);
    }
}
