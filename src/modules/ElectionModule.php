<?php
// src/modules/ElectionModule.php

require_once __DIR__ . '/../helpers/Result.php';
require_once __DIR__ . '/AuditModule.php';

class ElectionModule {
    private PDO $pdo;
    private string $ip;

    public function __construct(PDO $pdo, string $ip) {
        $this->pdo = $pdo;
        $this->ip = $ip;
    }

    public function create(array $data, int $adminId): Result {
        $name = trim($data['name'] ?? '');
        $start = $data['start_at'] ?? '';
        $end = $data['end_at'] ?? '';

        if (empty($name) || empty($start) || empty($end)) {
            return Result::fail("All fields are required.");
        }
        if (strtotime($end) <= strtotime($start)) {
            return Result::fail("End time must be after start time.");
        }

        $stmt = $this->pdo->prepare('SELECT id FROM elections WHERE LOWER(name) = LOWER(?)');
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            return Result::fail("Election name already exists.");
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO elections (name, start_at, end_at, status, created_by) VALUES (?, ?, ?, 'scheduled', ?)"
        );
        $stmt->execute([$name, $start, $end, $adminId]);
        $id = $this->pdo->lastInsertId();

        AuditModule::log($this->pdo, 'election_creation', $this->ip, $adminId, 'admin', ['election_id' => $id]);
        return Result::ok($id, "Election created successfully.");
    }

    public function edit(int $id, array $data, int $adminId): Result {
        $stmt = $this->pdo->prepare("SELECT status FROM elections WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) return Result::fail("Election not found.");
        if ($row['status'] !== 'scheduled') return Result::fail("Only scheduled elections can be edited.");

        $name = trim($data['name'] ?? '');
        $start = $data['start_at'] ?? '';
        $end = $data['end_at'] ?? '';

        if (strtotime($end) <= strtotime($start)) {
            return Result::fail("End time must be after start time.");
        }

        $stmt = $this->pdo->prepare("UPDATE elections SET name = ?, start_at = ?, end_at = ? WHERE id = ?");
        $stmt->execute([$name, $start, $end, $id]);

        AuditModule::log($this->pdo, 'election_status_change', $this->ip, $adminId, 'admin', ['election_id' => $id, 'action' => 'edit']);
        return Result::ok(null, "Election updated.");
    }

    public function activate(int $id, int $adminId): Result {
        $stmt = $this->pdo->prepare("SELECT status FROM elections WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || $row['status'] !== 'scheduled') return Result::fail("Only scheduled elections can be activated.");

        $this->pdo->prepare("UPDATE elections SET status = 'active' WHERE id = ?")->execute([$id]);
        AuditModule::log($this->pdo, 'election_status_change', $this->ip, $adminId, 'admin', ['election_id' => $id, 'action' => 'activate']);
        return Result::ok();
    }

    public function close(int $id, int $adminId): Result {
        $stmt = $this->pdo->prepare("SELECT status FROM elections WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || $row['status'] !== 'active') return Result::fail("Only active elections can be closed.");

        $this->pdo->prepare("UPDATE elections SET status = 'closed' WHERE id = ?")->execute([$id]);
        AuditModule::log($this->pdo, 'election_status_change', $this->ip, $adminId, 'admin', ['election_id' => $id, 'action' => 'close']);
        return Result::ok();
    }

    public function runStatusUpdater(): void {
        $this->pdo->prepare(
            "UPDATE elections SET status = 'active' WHERE status = 'scheduled' AND start_at <= UTC_TIMESTAMP()"
        )->execute();

        $this->pdo->prepare(
            "UPDATE elections SET status = 'closed' WHERE status = 'active' AND end_at <= UTC_TIMESTAMP()"
        )->execute();
    }
}
