-- Create database and voter table for Online Voting System
CREATE DATABASE IF NOT EXISTS online_voting_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE online_voting_system;

CREATE TABLE IF NOT EXISTS voters (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS candidates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    party VARCHAR(100) NOT NULL,
    role ENUM('President', 'Parliament', 'Cabinet') NOT NULL DEFAULT 'President'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS votes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    voter_id INT UNSIGNED NOT NULL,
    candidate_id INT UNSIGNED NOT NULL,
    role ENUM('President', 'Parliament', 'Cabinet') NOT NULL DEFAULT 'President',
    voted_at DATETIME NOT NULL,
    FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    UNIQUE KEY unique_voter_role (voter_id, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO candidates (id, name, party, role) VALUES
    -- President candidates
    (1, 'Alice Johnson', 'Progressive Party', 'President'),
    (2, 'Michael Brown', 'Unity Party', 'President'),
    (3, 'Sara Williams', 'Future Party', 'President'),
    -- Parliament candidates
    (4, 'James Wilson', 'Progressive Party', 'Parliament'),
    (5, 'Emma Davis', 'Unity Party', 'Parliament'),
    (6, 'Robert Taylor', 'Future Party', 'Parliament'),
    (7, 'Lisa Anderson', 'Progressive Party', 'Parliament'),
    (8, 'David Martin', 'Unity Party', 'Parliament'),
    -- Cabinet candidates
    (9, 'Jennifer White', 'Progressive Party', 'Cabinet'),
    (10, 'Christopher Lee', 'Unity Party', 'Cabinet'),
    (11, 'Michelle Harris', 'Future Party', 'Cabinet'),
    (12, 'Daniel Garcia', 'Progressive Party', 'Cabinet');
