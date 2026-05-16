<?php
// src/modules/AuditModule.php

class AuditModule {
    /**
     * Writes an audit log entry. Throws RuntimeException on failure,
     * which the caller MUST propagate to block the triggering operation.
     */
    public static function log(
        PDO    $pdo,
        string $eventType,
        string $ipAddress,
        ?int   $userId   = null,
        ?string $userType = null,
        array  $details  = []
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (event_type, user_id, user_type, ip_address, details, created_at)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())'
        );
        $ok = $stmt->execute([
            $eventType,
            $userId,
            $userType,
            $ipAddress,
            empty($details) ? null : json_encode($details),
        ]);
        if (!$ok) {
            throw new RuntimeException('Audit log write failed');
        }
    }
}
