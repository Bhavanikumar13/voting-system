<?php
// src/modules/CandidateModule.php

require_once __DIR__ . '/../helpers/Result.php';
require_once __DIR__ . '/../helpers/ImageHandler.php';

class CandidateModule {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function register(array $data, int $electionId): Result {
        $name = trim($data['name'] ?? '');
        $party = trim($data['party'] ?? '');
        
        if (empty($name) || empty($party)) return Result::fail("Name and party are required.");

        $stmt = $this->pdo->prepare('SELECT id FROM candidates WHERE election_id = ? AND LOWER(name) = LOWER(?)');
        $stmt->execute([$electionId, $name]);
        if ($stmt->fetch()) return Result::fail("Candidate name already exists in this election.");

        $symbolPath = null;
        if (isset($_FILES['symbol']) && $_FILES['symbol']['error'] !== UPLOAD_ERR_NO_FILE) {
            $imgRes = ImageHandler::store($_FILES['symbol']);
            if (!$imgRes->isOk()) return $imgRes;
            $symbolPath = $imgRes->getData();
        }

        $stmt = $this->pdo->prepare("INSERT INTO candidates (election_id, name, party, symbol_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$electionId, $name, $party, $symbolPath]);
        return Result::ok($this->pdo->lastInsertId());
    }

    public function getForBallot(int $electionId): array {
        $stmt = $this->pdo->prepare("SELECT id, name, party, symbol_path FROM candidates WHERE election_id = ?");
        $stmt->execute([$electionId]);
        return $stmt->fetchAll();
    }
    
    // edit and remove methods to be added per spec...
}
