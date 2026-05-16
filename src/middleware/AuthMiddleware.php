<?php
// src/middleware/AuthMiddleware.php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../modules/AuditModule.php';

class AuthMiddleware {
    /**
     * Validates the current session and enforces role and timeout.
     *
     * @param string $requiredRole  'voter' | 'admin'
     * @param PDO    $pdo
     */
    public static function require(string $requiredRole, PDO $pdo): void {
        $token = $_COOKIE['session_token'] ?? null;
        if (!$token) {
            self::redirect($requiredRole);
        }

        $stmt = $pdo->prepare(
            'SELECT user_id, user_type, last_active FROM sessions WHERE session_token = ?'
        );
        $stmt->execute([$token]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            self::destroyCookie();
            self::redirect($requiredRole);
        }

        $timeout = ($session['user_type'] === 'admin') ? ADMIN_SESSION_TIMEOUT : VOTER_SESSION_TIMEOUT;
        if ((time() - strtotime($session['last_active'])) > $timeout) {
            self::destroySession($token, $pdo);
            self::redirect($requiredRole);
        }

        if ($session['user_type'] !== $requiredRole) {
            http_response_code(403);
            exit('Access denied.');
        }

        // Refresh last_active
        $pdo->prepare('UPDATE sessions SET last_active = NOW() WHERE session_token = ?')
            ->execute([$token]);

        // Expose to calling page
        $_SESSION['user_id']   = $session['user_id'];
        $_SESSION['user_type'] = $session['user_type'];
    }

    public static function destroySession(string $token, PDO $pdo): void {
        $stmt = $pdo->prepare('DELETE FROM sessions WHERE session_token = ?');
        $stmt->execute([$token]);
        self::destroyCookie();
    }

    private static function destroyCookie(): void {
        setcookie('session_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    private static function redirect(string $role): never {
        $loginUrl = ($role === 'admin') ? '/admin/login.php' : '/login.php';
        header("Location: $loginUrl");
        exit;
    }
}
