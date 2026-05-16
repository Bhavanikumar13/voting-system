<?php
// src/modules/AdminModule.php

require_once __DIR__ . '/../helpers/Result.php';
require_once __DIR__ . '/AuditModule.php';
require_once __DIR__ . '/../helpers/Mailer.php';
require_once __DIR__ . '/../config/app.php';

class AdminModule {
    private PDO $pdo;
    private string $ip;

    public function __construct(PDO $pdo, string $ip) {
        $this->pdo = $pdo;
        $this->ip = $ip;
    }

    public function login(string $username, string $password): Result {
        $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if (!$admin) {
            AuditModule::log($this->pdo, 'admin_login_failure', $this->ip);
            return Result::fail("Invalid credentials.");
        }

        if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()) {
            return Result::fail("Account locked.");
        }

        if (!password_verify($password, $admin['password_hash'])) {
            $attempts = $admin['failed_attempts'] + 1;
            if ($attempts >= 5) {
                $lockUntil = date('Y-m-d H:i:s', time() + ADMIN_SESSION_TIMEOUT);
                $this->pdo->prepare('UPDATE admins SET failed_attempts = ?, locked_until = ? WHERE id = ?')
                    ->execute([$attempts, $lockUntil, $admin['id']]);
            } else {
                $this->pdo->prepare('UPDATE admins SET failed_attempts = ? WHERE id = ?')
                    ->execute([$attempts, $admin['id']]);
            }
            AuditModule::log($this->pdo, 'admin_login_failure', $this->ip, $admin['id'], 'admin');
            return Result::fail("Invalid credentials.");
        }

        // Success
        $token = bin2hex(random_bytes(32));
        $this->pdo->prepare('DELETE FROM sessions WHERE user_id = ? AND user_type = "admin"')->execute([$admin['id']]);
        $this->pdo->prepare(
            'INSERT INTO sessions (session_token, user_id, user_type, ip_address, last_active) VALUES (?, ?, "admin", ?, NOW())'
        )->execute([$token, $admin['id'], $this->ip]);

        setcookie('session_token', $token, [
            'expires' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict'
        ]);

        $this->pdo->prepare('UPDATE admins SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$admin['id']]);
        AuditModule::log($this->pdo, 'admin_login_success', $this->ip, $admin['id'], 'admin');
        return Result::ok();
    }

    public function approveVoter(int $voterId, int $adminId): Result {
        $stmt = $this->pdo->prepare("UPDATE voters SET status = 'approved' WHERE id = ?");
        $stmt->execute([$voterId]);
        AuditModule::log($this->pdo, 'admin_voter_approval', $this->ip, $adminId, 'admin', ['voter_id' => $voterId]);
        // Send email...
        return Result::ok();
    }

    public function searchVoters(string $query, int $page = 1): array {
        $stmt = $this->pdo->prepare("SELECT id, full_name, national_id, email, status FROM voters WHERE full_name LIKE ? OR national_id LIKE ? OR email LIKE ? LIMIT 50");
        $like = '%' . strtolower($query) . '%';
        $stmt->execute([$like, $like, $like]);
        return $stmt->fetchAll();
    }
}
