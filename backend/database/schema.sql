CREATE DATABASE IF NOT EXISTS app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE app;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(32) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    image VARCHAR(255) NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    writeup_url VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_participants (
    event_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id, user_id),
    CONSTRAINT fk_ep_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_ep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pr_user (user_id),
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_la_lookup (email, ip, attempted_at),
    INDEX idx_la_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS challenges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    category ENUM('web','pwn','crypto','rev','forensics','misc') NOT NULL,
    points INT UNSIGNED NOT NULL DEFAULT 0,
    description TEXT NULL,
    flag_hash CHAR(64) NOT NULL,
    file_path VARCHAR(255) NULL,
    INDEX idx_ch_event (event_id),
    CONSTRAINT fk_ch_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solves (
    user_id INT UNSIGNED NOT NULL,
    challenge_id INT UNSIGNED NOT NULL,
    solved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, challenge_id),
    INDEX idx_so_challenge (challenge_id),
    CONSTRAINT fk_so_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_so_challenge FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS writeups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    challenge_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    overview TEXT NOT NULL,
    solve_script MEDIUMTEXT NOT NULL,
    flag VARCHAR(256) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wu_user_challenge (user_id, challenge_id),
    INDEX idx_wu_challenge (challenge_id),
    CONSTRAINT fk_wu_challenge FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
    CONSTRAINT fk_wu_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS writeup_comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    writeup_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED NULL,
    body VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wc_writeup (writeup_id, created_at),
    INDEX idx_wc_rate (user_id, created_at),
    CONSTRAINT fk_wc_writeup FOREIGN KEY (writeup_id) REFERENCES writeups(id) ON DELETE CASCADE,
    CONSTRAINT fk_wc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wc_parent FOREIGN KEY (parent_id) REFERENCES writeup_comments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(32) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    invite_code VARCHAR(12) NOT NULL UNIQUE,
    captain_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_te_captain FOREIGN KEY (captain_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_members (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    team_id INT UNSIGNED NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tm_team (team_id),
    CONSTRAINT fk_tm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tm_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_settings (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    notify_events TINYINT(1) NOT NULL DEFAULT 1,
    notify_rank_summary TINYINT(1) NOT NULL DEFAULT 0,
    notify_writeups TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ns_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DUMMY DATA (local development / demo only)
-- =====================================================================

DELETE FROM users WHERE username LIKE 'seed\_%';
DELETE FROM events WHERE name IN ('COMPFEST 18', 'Hacktrace Independence Day Competition 2025', 'Hacktrace Independence Day Competition 2024');

INSERT INTO events (name, image, starts_at, ends_at, writeup_url) VALUES
    ('Hacktrace Independence Day Competition 2024', 'Hacktrace Independence Day Competition 2024.png', '2024-06-08 00:00:00', '2024-06-15 23:59:00', 'https://example.com/writeups/hidc-2024'),
    ('Hacktrace Independence Day Competition 2025', 'Hacktrace Independence Day Competition 2025.png', '2025-08-15 00:00:00', '2025-08-22 23:59:00', 'https://example.com/writeups/hidc-2025'),
    ('COMPFEST 18',                                 'COMPFEST 18.png',                                 '2026-08-29 00:00:00', '2026-09-05 23:59:00', 'https://example.com/writeups/compfest-18');

SET @e1 = (SELECT id FROM events WHERE name = 'Hacktrace Independence Day Competition 2024');
SET @e2 = (SELECT id FROM events WHERE name = 'Hacktrace Independence Day Competition 2025');
SET @e3 = (SELECT id FROM events WHERE name = 'COMPFEST 18');

INSERT INTO challenges (event_id, name, category, points, description, flag_hash) VALUES
    (@e1, 'Baby SQLi',      'web',       100, 'Login as admin.',            SHA2('flag{seed_1}', 256)),
    (@e1, 'Ret2Win',        'pwn',       250, 'Jump to win().',             SHA2('flag{seed_2}', 256)),
    (@e1, 'XOR Party',      'crypto',    150, 'Single-byte XOR.',           SHA2('flag{seed_3}', 256)),
    (@e2, 'Cookie Monster', 'web',       200, 'Forge the session cookie.',  SHA2('flag{seed_4}', 256)),
    (@e2, 'Strings Only',   'rev',       100, 'Read the binary.',           SHA2('flag{seed_5}', 256)),
    (@e2, 'PCAP Hunt',      'forensics', 300, 'Find the exfiltrated flag.', SHA2('flag{seed_6}', 256)),
    (@e3, 'SSRF Me',        'web',       300, 'Reach the internal admin.',  SHA2('flag{seed_7}', 256)),
    (@e3, 'Heap Notes',     'pwn',       500, 'Classic tcache poisoning.',  SHA2('flag{seed_8}', 256)),
    (@e3, 'RSA Small e',    'crypto',    200, 'e = 3.',                     SHA2('flag{seed_9}', 256)),
    (@e3, 'Sanity Check',   'misc',       50, 'Read the rules.',            SHA2('flag{seed_10}', 256));

-- attachment lives in backend/storage/<file_path>, served by GET /api/challenges/{id}/file
UPDATE challenges SET file_path = 'challenges/xor-party/cipher.txt' WHERE name = 'XOR Party' AND event_id = @e1;

INSERT INTO users (username, email, password_hash) VALUES
    ('seed_cyberphantom', 'seed_cyberphantom@example.test', '!'),
    ('seed_rootaccess',   'seed_rootaccess@example.test',   '!'),
    ('seed_nullpointer',  'seed_nullpointer@example.test',  '!'),
    ('seed_byteforce',    'seed_byteforce@example.test',    '!'),
    ('seed_zerotrace',    'seed_zerotrace@example.test',    '!'),
    ('seed_packetstorm',  'seed_packetstorm@example.test',  '!'),
    ('seed_demo',         'seed_demo@example.test',         '$2y$10$5sCzxhF3Pq.njqqhhDzBLuopbLIJs7PUPXJiHmnDLE1G8MtnCwxXK'),
    ('seed_hexhunter',    'seed_hexhunter@example.test',    '!'),
    ('seed_bitflipper',   'seed_bitflipper@example.test',   '!'),
    ('seed_stacksmash',   'seed_stacksmash@example.test',   '!'),
    ('seed_ropchain',     'seed_ropchain@example.test',     '!'),
    ('seed_kernelpanic',  'seed_kernelpanic@example.test',  '!'),
    ('seed_shellshock',   'seed_shellshock@example.test',   '!');

-- helper: solve(username, challenge name, timestamp)
INSERT INTO solves (user_id, challenge_id, solved_at)
SELECT u.id, c.id, v.solved_at
FROM (
    SELECT 'seed_cyberphantom' AS username, 'Baby SQLi'      AS challenge, '2024-06-08 10:00:00' AS solved_at UNION ALL
    SELECT 'seed_cyberphantom', 'Ret2Win',        '2024-06-10 14:00:00' UNION ALL
    SELECT 'seed_cyberphantom', 'Cookie Monster', '2025-08-16 09:00:00' UNION ALL
    SELECT 'seed_cyberphantom', 'SSRF Me',        '2026-08-30 11:00:00' UNION ALL
    SELECT 'seed_cyberphantom', 'Heap Notes',     '2026-09-02 20:00:00' UNION ALL
    SELECT 'seed_rootaccess',   'Baby SQLi',      '2024-06-09 08:00:00' UNION ALL
    SELECT 'seed_rootaccess',   'XOR Party',      '2024-06-12 16:00:00' UNION ALL
    SELECT 'seed_rootaccess',   'PCAP Hunt',      '2025-08-20 12:00:00' UNION ALL
    SELECT 'seed_rootaccess',   'Heap Notes',     '2026-08-31 18:00:00' UNION ALL
    SELECT 'seed_rootaccess',   'Sanity Check',   '2026-08-29 01:00:00' UNION ALL
    SELECT 'seed_nullpointer',  'Strings Only',   '2025-08-15 05:00:00' UNION ALL
    SELECT 'seed_nullpointer',  'Cookie Monster', '2025-08-18 22:00:00' UNION ALL
    SELECT 'seed_nullpointer',  'SSRF Me',        '2026-09-01 10:00:00' UNION ALL
    SELECT 'seed_nullpointer',  'RSA Small e',    '2026-09-03 15:00:00' UNION ALL
    SELECT 'seed_byteforce',    'Sanity Check',   '2026-08-29 00:30:00' UNION ALL
    SELECT 'seed_byteforce',    'RSA Small e',    '2026-08-30 12:00:00' UNION ALL
    SELECT 'seed_byteforce',    'SSRF Me',        '2026-09-04 09:00:00' UNION ALL
    SELECT 'seed_zerotrace',    'Ret2Win',        '2024-06-14 21:00:00' UNION ALL
    SELECT 'seed_zerotrace',    'PCAP Hunt',      '2025-08-21 07:00:00' UNION ALL
    SELECT 'seed_zerotrace',    'Strings Only',   '2025-08-22 23:00:00' UNION ALL
    SELECT 'seed_packetstorm',  'Sanity Check',   '2026-08-29 02:00:00' UNION ALL
    SELECT 'seed_packetstorm',  'XOR Party',      '2024-06-15 12:00:00' UNION ALL
    SELECT 'seed_demo',         'Baby SQLi',      '2024-06-11 09:00:00' UNION ALL
    SELECT 'seed_demo',         'Cookie Monster', '2025-08-19 13:00:00' UNION ALL
    SELECT 'seed_demo',         'XOR Party',      '2024-06-13 17:00:00' UNION ALL
    SELECT 'seed_demo',         'PCAP Hunt',      '2025-08-22 10:00:00' UNION ALL
    SELECT 'seed_hexhunter',    'Baby SQLi',      '2024-06-09 11:00:00' UNION ALL
    SELECT 'seed_hexhunter',    'Cookie Monster', '2025-08-17 14:00:00' UNION ALL
    SELECT 'seed_hexhunter',    'RSA Small e',    '2026-08-31 09:00:00' UNION ALL
    SELECT 'seed_bitflipper',   'Baby SQLi',      '2024-06-08 09:00:00' UNION ALL
    SELECT 'seed_bitflipper',   'Cookie Monster', '2025-08-18 08:00:00' UNION ALL
    SELECT 'seed_bitflipper',   'RSA Small e',    '2026-09-01 13:00:00' UNION ALL
    SELECT 'seed_stacksmash',   'XOR Party',      '2024-06-10 19:00:00' UNION ALL
    SELECT 'seed_stacksmash',   'Sanity Check',   '2026-08-29 00:10:00' UNION ALL
    SELECT 'seed_ropchain',     'Strings Only',   '2025-08-16 10:00:00' UNION ALL
    SELECT 'seed_ropchain',     'SSRF Me',        '2026-08-30 17:00:00' UNION ALL
    SELECT 'seed_kernelpanic',  'Heap Notes',     '2026-08-29 20:00:00' UNION ALL
    SELECT 'seed_kernelpanic',  'RSA Small e',    '2026-08-30 15:00:00' UNION ALL
    SELECT 'seed_shellshock',   'Sanity Check',   '2026-08-29 00:05:00' UNION ALL
    SELECT 'seed_shellshock',   'SSRF Me',        '2026-08-30 08:00:00' UNION ALL
    SELECT 'seed_shellshock',   'RSA Small e',    '2026-08-30 16:00:00'
) v
JOIN users u ON u.username = v.username
JOIN challenges c ON c.name = v.challenge;

INSERT INTO event_participants (event_id, user_id)
SELECT DISTINCT c.event_id, s.user_id
FROM solves s JOIN challenges c ON c.id = s.challenge_id
JOIN users u ON u.id = s.user_id
WHERE u.username LIKE 'seed\_%';

INSERT IGNORE INTO writeups (challenge_id, user_id, title, overview, solve_script, flag)
SELECT c.id, u.id,
       'Baby SQLi: bypass walkthrough',
       'Halaman login menyimpan sesuatu yang tidak terlihat. Langkah pertama adalah memahami bagaimana input diproses oleh server.',
       'payload: admin''-- -',
       'flag{seed_1}'
FROM challenges c JOIN users u ON u.username = 'seed_rootaccess'
WHERE c.name = 'Baby SQLi';

INSERT INTO writeup_comments (writeup_id, user_id, parent_id, body)
SELECT w.id, u.id, NULL, 'Penjelasannya jelas, terima kasih'
FROM writeups w JOIN users u ON u.username = 'seed_demo'
ORDER BY w.id LIMIT 1;

INSERT INTO teams (name, description, invite_code, captain_id)
SELECT 'RootAccess', 'Seed team for local development.', 'UPS-7K2X9QAB', u.id
FROM users u WHERE u.username = 'seed_rootaccess';

INSERT INTO team_members (user_id, team_id)
SELECT u.id, t.id
FROM users u JOIN teams t ON t.name = 'RootAccess'
WHERE u.username IN ('seed_rootaccess', 'seed_cyberphantom', 'seed_nullpointer', 'seed_byteforce');

-- more teams for the per-event team scoreboard
-- (seed_demo stays team-less so the demo account can try Create / Join Team)
INSERT INTO teams (name, description, invite_code, captain_id)
SELECT v.name, v.description, v.invite_code, u.id
FROM (
    SELECT 'PacketCrew'  AS name, 'Forensics and network nerds.'   AS description, 'UPS-PKT3CRW8' AS invite_code, 'seed_zerotrace'   AS captain UNION ALL
    SELECT 'ByteBandits',          'We steal points, not bytes.',                   'UPS-BYT7BNDT',                 'seed_bitflipper'  UNION ALL
    SELECT 'NullSec',              'New team, first event: COMPFEST 18.',           'UPS-NLLSEC26',                 'seed_kernelpanic'
) v
JOIN users u ON u.username = v.captain;

INSERT INTO team_members (user_id, team_id)
SELECT u.id, t.id
FROM (
    SELECT 'seed_zerotrace'   AS username, 'PacketCrew'  AS team UNION ALL
    SELECT 'seed_packetstorm',              'PacketCrew'          UNION ALL
    SELECT 'seed_hexhunter',                'PacketCrew'          UNION ALL
    SELECT 'seed_bitflipper',               'ByteBandits'         UNION ALL
    SELECT 'seed_stacksmash',               'ByteBandits'         UNION ALL
    SELECT 'seed_ropchain',                 'ByteBandits'         UNION ALL
    SELECT 'seed_kernelpanic',              'NullSec'             UNION ALL
    SELECT 'seed_shellshock',               'NullSec'
) v
JOIN users u ON u.username = v.username
JOIN teams t ON t.name = v.team;


