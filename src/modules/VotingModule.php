<?php
// src/modules/VotingModule.php

require_once __DIR__ . '/../helpers/Result.php';
require_once __DIR__ . '/AuditModule.php';

class VotingModule {
    private PDO $pdo;
    private string $ip;

    public function __construct(PDO $pdo, string $ip) {
        $this->pdo = $pdo;
        $this->ip = $ip;
    }

    public function hasVoted(int $voterId, int $electionId): bool {
        $stmt = $this->pdo->prepare('SELECT id FROM vote_records WHERE voter_id = ? AND election_id = ?');
        $stmt->execute([$voterId, $electionId]);
        return (bool) $stmt->fetch();
    }

    public function isElectionActive(int $electionId): bool {
        $stmt = $this->pdo->prepare('SELECT id FROM elections WHERE id = ? AND status = "active"');
        $stmt->execute([$electionId]);
        return (bool) $stmt->fetch();
    }

    public function candidateBelongsToElection(int $candidateId, int $electionId): bool {
        $stmt = $this->pdo->prepare('SELECT id FROM candidates WHERE id = ? AND election_id = ?');
        $stmt->execute([$candidateId, $electionId]);
        return (bool) $stmt->fetch();
    }

    public function castVote(int $voterId, int $electionId, int $candidateId): Result {
        // Pre-checks
        if ($this->hasVoted($voterId, $electionId)) {
            return Result::fail('You have already voted in this election.');
        }
        if (!$this->isElectionActive($electionId)) {
            return Result::fail('This election is not currently active.');
        }
        if (!$this->candidateBelongsToElection($candidateId, $electionId)) {
            return Result::fail('Invalid candidate selection.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO votes (election_id, candidate_id) VALUES (?, ?)'
            )->execute([$electionId, $candidateId]);

            $this->pdo->prepare(
                'INSERT INTO vote_records (voter_id, election_id) VALUES (?, ?)'
            )->execute([$voterId, $electionId]);

            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            AuditModule::log($this->pdo, 'vote_failure', $this->ip, null, null, ['election_id' => $electionId]);
            return Result::fail('Your vote could not be recorded. Please try again.');
        }

        try {
            AuditModule::log($this->pdo, 'vote_submission', $this->ip, null, null, ['election_id' => $electionId]);
        } catch (Exception $e) {
            // Log failed but vote succeeded. Real-world scenario might require careful handling.
        }
        
        return Result::ok('Your vote has been recorded successfully.');
    }
}
