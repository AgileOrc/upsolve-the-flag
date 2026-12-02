USE app;

ALTER TABLE challenges
    ADD COLUMN description TEXT NULL,
    ADD COLUMN flag_hash CHAR(64) NOT NULL DEFAULT '',
    ADD COLUMN file_path VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    challenge_id INT UNSIGNED NOT NULL,
    is_correct TINYINT(1) NOT NULL,
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sub_rate (user_id, challenge_id, submitted_at),
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_ch FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;