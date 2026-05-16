<?php
// src/modules/ResultsModule.php

class ResultsModule {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getResults(int $electionId): array {
        $stmt = $this->pdo->prepare("
            SELECT c.id AS candidate_id, c.name, c.party, COUNT(v.id) AS vote_count 
            FROM candidates c 
            LEFT JOIN votes v ON c.id = v.candidate_id 
            WHERE c.election_id = ? 
            GROUP BY c.id 
            ORDER BY vote_count DESC
        ");
        $stmt->execute([$electionId]);
        $results = $stmt->fetchAll();

        $totalVotes = array_sum(array_column($results, 'vote_count'));
        foreach ($results as &$r) {
            $r['percentage'] = $totalVotes > 0 ? round(($r['vote_count'] / $totalVotes) * 100, 1) : 0;
        }
        return $results;
    }

    public function getWinner(int $electionId): array|null {
        $results = $this->getResults($electionId);
        if (empty($results) || $results[0]['vote_count'] == 0) return [];
        
        $highest = $results[0]['vote_count'];
        $winners = [];
        foreach ($results as $r) {
            if ($r['vote_count'] == $highest) $winners[] = $r;
        }
        return $winners;
    }

    public function getDashboardStats(int $electionId): array {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM votes WHERE election_id = ?");
        $stmt->execute([$electionId]);
        $votesCast = (int) $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM voters WHERE status = 'approved'");
        $stmt->execute();
        $eligibleVoters = (int) $stmt->fetchColumn();

        $turnoutPct = $eligibleVoters > 0 ? round(($votesCast / $eligibleVoters) * 100, 1) : 0;
        return [
            'votes_cast' => $votesCast,
            'eligible_voters' => $eligibleVoters,
            'turnout_pct' => $turnoutPct
        ];
    }
}
