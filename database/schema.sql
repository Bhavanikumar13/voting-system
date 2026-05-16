CREATE TABLE voters (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100)  NOT NULL,
    national_id   VARCHAR(50)   NOT NULL,
    email         VARCHAR(254)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    status        ENUM('pending','approved','rejected','deactivated') NOT NULL DEFAULT 'pending',
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until  DATETIME      NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_voters_national_id (national_id),
    UNIQUE KEY uq_voters_email (email),
    INDEX idx_voters_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admins (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(100)  NOT NULL,
    email           VARCHAR(254)  NOT NULL,
    password_hash   VARCHAR(255)  NOT NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until    DATETIME      NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admins_username (username),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE elections (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    start_at    DATETIME     NOT NULL,
    end_at      DATETIME     NOT NULL,
    status      ENUM('scheduled','active','closed') NOT NULL DEFAULT 'scheduled',
    created_by  INT UNSIGNED NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_elections_name (name),
    INDEX idx_elections_status (status),
    INDEX idx_elections_start_at (start_at),
    INDEX idx_elections_end_at (end_at),
    CONSTRAINT fk_elections_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE candidates (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    election_id  INT UNSIGNED  NOT NULL,
    name         VARCHAR(100)  NOT NULL,
    party        VARCHAR(100)  NOT NULL,
    symbol_path  VARCHAR(500)  NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_candidates_election_name (election_id, name),
    INDEX idx_candidates_election (election_id),
    CONSTRAINT fk_candidates_election FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE votes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    election_id  INT UNSIGNED NOT NULL,
    candidate_id INT UNSIGNED NOT NULL,
    submitted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_votes_election (election_id),
    INDEX idx_votes_candidate (candidate_id),
    CONSTRAINT fk_votes_election   FOREIGN KEY (election_id)  REFERENCES elections(id)  ON DELETE RESTRICT,
    CONSTRAINT fk_votes_candidate  FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vote_records (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    voter_id    INT UNSIGNED NOT NULL,
    election_id INT UNSIGNED NOT NULL,
    voted_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vote_records_voter_election (voter_id, election_id),
    INDEX idx_vote_records_election (election_id),
    CONSTRAINT fk_vote_records_voter    FOREIGN KEY (voter_id)    REFERENCES voters(id)    ON DELETE RESTRICT,
    CONSTRAINT fk_vote_records_election FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE password_resets (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    user_type    ENUM('voter','admin') NOT NULL,
    otp_hash     VARCHAR(255) NOT NULL,
    expires_at   DATETIME     NOT NULL,
    attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used         TINYINT(1)   NOT NULL DEFAULT 0,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pr_user (user_id, user_type),
    INDEX idx_pr_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sessions (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_token VARCHAR(128) NOT NULL,
    user_id      INT UNSIGNED NOT NULL,
    user_type    ENUM('voter','admin') NOT NULL,
    ip_address   VARCHAR(45)  NOT NULL,
    last_active  DATETIME     NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sessions_token (session_token),
    INDEX idx_sessions_user (user_id, user_type),
    INDEX idx_sessions_last_active (last_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_logs (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50)  NOT NULL,
    user_id    INT UNSIGNED NULL,
    user_type  ENUM('voter','admin') NULL,
    ip_address VARCHAR(45)  NOT NULL,
    details    JSON         NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_event (event_type),
    INDEX idx_audit_user (user_id, user_type),
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
