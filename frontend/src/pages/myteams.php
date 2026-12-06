<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['userID']) || !filter_var($_SESSION['userID'], FILTER_VALIDATE_INT)) {
    header('Location: loginPage.php');
    exit();
}


$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'app';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check your MySQL service and database credentials.');
}


const MAX_MEMBERS = 5;
const NAME_MIN = 3;
const NAME_MAX = 32;
const DESC_MAX = 255;
const CODE_PREFIX = 'UPS-';
const CODE_LEN = 8;
const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

$userID = (int) $_SESSION['userID'];

if (empty($_SESSION['teams_csrf'])) {
    $_SESSION['teams_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['teams_csrf'];

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function redirectTeams(?string $flash = null): never {
    if ($flash !== null) {
        $_SESSION['teams_flash'] = $flash;
    }
    header('Location: teamsPage.php');
    exit();
}

function makeInviteCode(PDO $pdo): string {
    $alphabetMax = strlen(CODE_ALPHABET) - 1;
    do {
        $suffix = '';
        for ($i = 0; $i < CODE_LEN; $i++) {
            $suffix .= CODE_ALPHABET[random_int(0, $alphabetMax)];
        }
        $code = CODE_PREFIX . $suffix;
        $check = $pdo->prepare('SELECT id FROM teams WHERE invite_code = ? LIMIT 1');
        $check->execute([$code]);
    } while ($check->fetch());
    return $code;
}


function normalizeInviteCode(string $raw): ?string {
    $raw = strtoupper(trim($raw));
    if (!preg_match('/^(?:UPS-?)?([A-Z0-9]{' . CODE_LEN . '})$/', $raw, $m)) {
        return null;
    }
    return CODE_PREFIX . $m[1];
}

function validateTeamFields(string $name, string $description): void {
    $len = mb_strlen($name);
    if ($len < NAME_MIN || $len > NAME_MAX) {
        throw new RuntimeException('Team name must be ' . NAME_MIN . '-' . NAME_MAX . ' characters.');
    }
    if (mb_strlen($description) > DESC_MAX) {
        throw new RuntimeException('Description must be at most ' . DESC_MAX . ' characters.');
    }
}

$message = '';
$messageType = 'success';

if (!empty($_SESSION['teams_flash'])) {
    $message = (string)$_SESSION['teams_flash'];
    unset($_SESSION['teams_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($csrfToken, $postedToken)) {
        http_response_code(403);
        exit('Invalid request token. Please reload the page and try again.');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        switch ($action) {
            case 'create':
                $teamName = trim((string)($_POST['team_name'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));
                validateTeamFields($teamName, $description);

                $pdo->beginTransaction();

                $existing = $pdo->prepare('SELECT team_id FROM team_members WHERE user_id = ? LIMIT 1 FOR UPDATE');
                $existing->execute([$userID]);
                if ($existing->fetch()) {
                    throw new RuntimeException('You are already in a team. Leave your current team before creating another one.');
                }

                $code = makeInviteCode($pdo);
                $insertTeam = $pdo->prepare(
                    'INSERT INTO teams (name, description, invite_code, captain_id) VALUES (?, ?, ?, ?)'
                );
                $insertTeam->execute([$teamName, $description !== '' ? $description : null, $code, $userID]);
                $teamID = (int)$pdo->lastInsertId();

                // The captain is a normal member row; captaincy lives in teams.captain_id.
                $insertMember = $pdo->prepare('INSERT INTO team_members (team_id, user_id) VALUES (?, ?)');
                $insertMember->execute([$teamID, $userID]);

                $pdo->commit();
                redirectTeams('Team created successfully.');

            case 'join':
                $code = normalizeInviteCode((string)($_POST['invite_code'] ?? ''));
                if ($code === null) {
                    throw new RuntimeException('Please enter a valid invite code.');
                }

                $pdo->beginTransaction();

                $existing = $pdo->prepare('SELECT team_id FROM team_members WHERE user_id = ? LIMIT 1 FOR UPDATE');
                $existing->execute([$userID]);
                if ($existing->fetch()) {
                    throw new RuntimeException('You are already in a team. You can only join one team at a time.');
                }

                $teamStmt = $pdo->prepare('SELECT id FROM teams WHERE invite_code = ? LIMIT 1 FOR UPDATE');
                $teamStmt->execute([$code]);
                $joinTeam = $teamStmt->fetch();

                if (!$joinTeam) {
                    throw new RuntimeException('Invite code was not found. Check the code with your team captain.');
                }

                $countStmt = $pdo->prepare('SELECT COUNT(*) FROM team_members WHERE team_id = ?');
                $countStmt->execute([(int)$joinTeam['id']]);
                if ((int)$countStmt->fetchColumn() >= MAX_MEMBERS) {
                    throw new RuntimeException('This team already has the maximum of ' . MAX_MEMBERS . ' members.');
                }

                $joinStmt = $pdo->prepare('INSERT INTO team_members (team_id, user_id) VALUES (?, ?)');
                $joinStmt->execute([(int)$joinTeam['id'], $userID]);

                $pdo->commit();
                redirectTeams('You joined the team.');

            case 'edit':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $teamName = trim((string)($_POST['team_name'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));
                validateTeamFields($teamName, $description);

                // Verify captain first (rowCount() is 0 on a no-op UPDATE, so don't rely on it).
                $own = $pdo->prepare('SELECT id FROM teams WHERE id = ? AND captain_id = ? LIMIT 1');
                $own->execute([$teamID, $userID]);
                if (!$own->fetch()) {
                    throw new RuntimeException('Only the team captain can edit team information.');
                }

                $stmt = $pdo->prepare('UPDATE teams SET name = ?, description = ? WHERE id = ? AND captain_id = ?');
                $stmt->execute([$teamName, $description !== '' ? $description : null, $teamID, $userID]);
                redirectTeams('Team information updated.');

            case 'regenerate':
                $teamID = (int)($_POST['team_id'] ?? 0);

                $own = $pdo->prepare('SELECT id FROM teams WHERE id = ? AND captain_id = ? LIMIT 1');
                $own->execute([$teamID, $userID]);
                if (!$own->fetch()) {
                    throw new RuntimeException('Only the team captain can regenerate the invite code.');
                }

                $stmt = $pdo->prepare('UPDATE teams SET invite_code = ? WHERE id = ? AND captain_id = ?');
                $stmt->execute([makeInviteCode($pdo), $teamID, $userID]);
                redirectTeams('Invite code regenerated. The old code no longer works.');

            case 'kick':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $memberID = (int)($_POST['member_id'] ?? 0);

                $stmt = $pdo->prepare(
                    'DELETE tm FROM team_members tm
                     JOIN teams t ON t.id = tm.team_id
                     WHERE t.id = ? AND t.captain_id = ?
                       AND tm.user_id = ? AND tm.user_id <> t.captain_id'
                );
                $stmt->execute([$teamID, $userID, $memberID]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('You cannot remove this member. Only the captain can kick team members.');
                }
                redirectTeams('Member removed from the team.');

            case 'leave':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $stmt = $pdo->prepare(
                    'DELETE tm FROM team_members tm
                     JOIN teams t ON t.id = tm.team_id
                     WHERE tm.team_id = ? AND tm.user_id = ? AND t.captain_id <> tm.user_id'
                );
                $stmt->execute([$teamID, $userID]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('The captain cannot leave the team. Disband it instead.');
                }
                redirectTeams('You left the team.');

            case 'disband':
                $teamID = (int)($_POST['team_id'] ?? 0);
                // team_members rows are removed automatically (ON DELETE CASCADE).
                $stmt = $pdo->prepare('DELETE FROM teams WHERE id = ? AND captain_id = ?');
                $stmt->execute([$teamID, $userID]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Only the captain can disband this team.');
                }
                redirectTeams('Team disbanded.');

            default:
                throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($e instanceof PDOException) {
            $dbMsg = $e->getMessage();
            if (($e->errorInfo[1] ?? 0) === 1062 && str_contains($dbMsg, 'teams.name')) {
                $message = 'That team name is already taken.';
            } elseif (($e->errorInfo[1] ?? 0) === 1062 && str_contains($dbMsg, 'team_members')) {
                $message = 'You are already in a team.';
            } else {
                $message = 'The request could not be completed. Please try again.';
            }
        } else {
            $message = $e->getMessage();
        }
        $messageType = 'danger';
    }
}


$teamStmt = $pdo->prepare(
    'SELECT t.*,
            (t.captain_id = tm.user_id) AS is_captain,
            cu.username AS captain_name,
            (SELECT COUNT(*) FROM team_members x WHERE x.team_id = t.id) AS member_count
     FROM team_members tm
     JOIN teams t ON t.id = tm.team_id
     JOIN users cu ON cu.id = t.captain_id
     WHERE tm.user_id = ?
     LIMIT 1'
);
$teamStmt->execute([$userID]);
$team = $teamStmt->fetch();
$isCaptain = $team ? (bool)$team['is_captain'] : false;

$members = [];
$teamStats = ['rank' => null, 'score' => 0, 'category' => '-', 'solves' => 0];
$eventHistory = [];

if ($team) {
    $memberStmt = $pdo->prepare(
        'SELECT u.id, u.username, tm.joined_at,
                (t.captain_id = u.id) AS is_captain,
                (SELECT COUNT(*) FROM solves s
                 WHERE s.user_id = u.id) AS solves,
                (SELECT COALESCE(SUM(ch.points), 0)
                 FROM solves s JOIN challenges ch ON ch.id = s.challenge_id
                 WHERE s.user_id = u.id) AS points
         FROM team_members tm
         JOIN teams t ON t.id = tm.team_id
         JOIN users u ON u.id = tm.user_id
         WHERE tm.team_id = ?
         ORDER BY (t.captain_id = u.id) DESC, u.username ASC'
    );
    $memberStmt->execute([(int)$team['id']]);
    $members = $memberStmt->fetchAll();

    $statsStmt = $pdo->prepare(
        'SELECT COUNT(*) AS solves, COALESCE(SUM(ch.points), 0) AS score
         FROM (
             SELECT DISTINCT s.challenge_id
             FROM team_members tm
             JOIN solves s ON s.user_id = tm.user_id
             WHERE tm.team_id = ?
         ) solved
         JOIN challenges ch ON ch.id = solved.challenge_id'
    );
    $statsStmt->execute([(int)$team['id']]);
    $stats = $statsStmt->fetch();
    $teamStats['solves'] = (int)($stats['solves'] ?? 0);
    $teamStats['score'] = (int)($stats['score'] ?? 0);

    $categoryStmt = $pdo->prepare(
        'SELECT ch.category, COUNT(*) AS total
         FROM team_members tm
         JOIN solves s ON s.user_id = tm.user_id
         JOIN challenges ch ON ch.id = s.challenge_id
         WHERE tm.team_id = ?
         GROUP BY ch.category ORDER BY total DESC LIMIT 1'
    );
    $categoryStmt->execute([(int)$team['id']]);
    $teamStats['category'] = ucfirst((string)($categoryStmt->fetchColumn() ?: '-'));

    $rankingStmt = $pdo->query(
        'SELECT t.id, COALESCE(SUM(ch.points), 0) AS score
         FROM teams t
         LEFT JOIN (
             SELECT DISTINCT tm.team_id, s.challenge_id
             FROM team_members tm
             JOIN solves s ON s.user_id = tm.user_id
         ) team_solves ON team_solves.team_id = t.id
         LEFT JOIN challenges ch ON ch.id = team_solves.challenge_id
         GROUP BY t.id ORDER BY score DESC, t.id ASC'
    );
    $rank = 0;
    foreach ($rankingStmt->fetchAll() as $row) {
        $rank++;
        if ((int)$row['id'] === (int)$team['id']) {
            $teamStats['rank'] = $rank;
            break;
        }
    }

    $historyStmt = $pdo->prepare(
        'SELECT e.id, e.name, e.starts_at,
                COALESCE(SUM(ch.points), 0) AS score,
                COUNT(*) AS solves
         FROM events e
         JOIN challenges ch ON ch.event_id = e.id
         JOIN (
             SELECT DISTINCT s.challenge_id
             FROM solves s
             JOIN team_members tm ON tm.user_id = s.user_id
             WHERE tm.team_id = ?
         ) team_solves ON team_solves.challenge_id = ch.id
         GROUP BY e.id, e.name, e.starts_at
         ORDER BY e.starts_at DESC'
    );
    $historyStmt->execute([(int)$team['id']]);
    $eventHistory = $historyStmt->fetchAll();
}

$hInitial = strtoupper(mb_substr((string)($team['name'] ?? 'T'), 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Teams - Upsolve the Flag</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="teams-page d-flex flex-column min-vh-100">
<?php $activePage = 'teams'; require __DIR__ . '/../components/navBar.php'; ?>

<main class="container tm-wrap flex-grow-1 py-4">
    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= h($messageType) ?> alert-dismissible fade show" role="alert">
            <?= h($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!$team): ?>
        <section class="tm-card tm-empty">
            <div class="tm-empty-icon"><i class="bi bi-people"></i></div>
            <h1 class="tm-heading fs-4 mb-3">My Teams</h1>
            <p class="tm-muted mb-4">You haven't joined any team yet. Create your own team or join one with an invite code to compete together in events.</p>
            <div class="d-flex justify-content-center flex-wrap gap-2">
                <button class="btn tm-btn-primary px-4" data-bs-toggle="modal" data-bs-target="#createTeamModal">
                    <i class="bi bi-plus-lg me-1"></i> Create Team
                </button>
                <button class="btn tm-btn-dark px-4" data-bs-toggle="modal" data-bs-target="#joinTeamModal">
                    Join Team
                </button>
            </div>
        </section>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h1 class="tm-heading mb-1">My Teams</h1>
                <p class="tm-subtitle mb-0">Manage your team, members and invite code.</p>
            </div>
            <button class="btn tm-btn-dark" type="button" disabled title="You can only be in one team">
                Join Team
            </button>
        </div>

        <section class="tm-card tm-team-banner mb-4">
            <div class="tm-avatar"><?= h($hInitial) ?></div>
            <div class="flex-grow-1">
                <h2 class="text-white fs-5 fw-bold mb-1"><?= h($team['name']) ?></h2>
                <div class="tm-muted small">
                    Team captain: <?= h($team['captain_name']) ?> · <?= (int)$team['member_count'] ?> of <?= MAX_MEMBERS ?> members
                    · Created <?= h(date('M Y', strtotime((string)$team['created_at']))) ?>
                </div>
                <?php if (!empty($team['description'])): ?>
                    <p class="tm-muted small mb-0 mt-1"><?= nl2br(h($team['description'])) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($isCaptain): ?>
                <!-- Like the backend API, only the captain sees/shares the invite code -->
                <div class="tm-code-wrap">
                    <small class="tm-muted d-block mb-1">Invite code</small>
                    <div class="tm-code">
                        <span id="inviteCode"><?= h($team['invite_code']) ?></span>
                        <button type="button" class="btn btn-sm text-info p-0 ms-2" id="copyInvite" aria-label="Copy invite code"><i class="bi bi-copy"></i></button>
                    </div>
                </div>
                <button class="btn tm-btn-primary" data-bs-toggle="modal" data-bs-target="#editTeamModal">Edit Team</button>
            <?php endif; ?>
        </section>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Team Rank</small><strong><?= $teamStats['rank'] !== null ? '#' . (int)$teamStats['rank'] : '-' ?></strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Total Score</small><strong><?= number_format($teamStats['score']) ?></strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Members</small><strong><?= (int)$team['member_count'] ?> / <?= MAX_MEMBERS ?></strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Most Solved Category</small><strong><?= h($teamStats['category']) ?></strong></div></div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <section class="tm-card tm-section">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="tm-section-title mb-0">Members</h2>
                        <span class="tm-muted small"><?= (int)$team['member_count'] ?> / <?= MAX_MEMBERS ?></span>
                    </div>
                    <div class="tm-member tm-muted small fw-semibold">
                        <span>Member</span><span class="tm-member-solves">Solves</span><span class="tm-member-points">Points</span><span>Action</span>
                    </div>
                    <?php foreach ($members as $member): ?>
                        <div class="tm-member">
                            <div>
                                <div class="tm-member-name"><?= h($member['username']) ?></div>
                                <div class="tm-member-meta">
                                    <?= $member['is_captain'] ? 'Captain' : 'Member' ?>
                                </div>
                            </div>
                            <span class="tm-member-solves"><?= (int)$member['solves'] ?></span>
                            <span class="tm-member-points tm-points"><?= number_format((int)$member['points']) ?></span>
                            <div>
                                <?php if ($isCaptain && !$member['is_captain']): ?>
                                    <form method="post" onsubmit="return confirm('Remove this member from the team?')">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="action" value="kick">
                                        <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                                        <input type="hidden" name="member_id" value="<?= (int)$member['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Kick</button>
                                    </form>
                                <?php else: ?>
                                    <span class="tm-muted small">—</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
            </div>

            <div class="col-12 col-lg-5">
                <section class="tm-card tm-section mb-4">
                    <h2 class="tm-section-title">Event History</h2>
                    <?php if (!$eventHistory): ?>
                        <p class="tm-muted small mb-0">No event activity yet.</p>
                    <?php else: foreach ($eventHistory as $event): ?>
                        <div class="tm-event">
                            <div>
                                <div class="text-white fw-semibold small"><?= h($event['name']) ?></div>
                                <div class="tm-muted small"><?= $event['starts_at'] ? h(date('d M Y', strtotime((string)$event['starts_at']))) : 'Date unavailable' ?></div>
                            </div>
                            <div class="text-end">
                                <div class="text-info fw-bold"><?= number_format((int)$event['score']) ?> pts</div>
                                <div class="tm-muted small"><?= (int)$event['solves'] ?> solves</div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </section>

                <section class="tm-card tm-section tm-settings">
                    <h2 class="tm-section-title mb-2">Team Settings</h2>
                    <?php if ($isCaptain): ?>
                        <button type="button" class="w-100" data-bs-toggle="modal" data-bs-target="#editTeamModal">
                            <span class="fw-semibold">Edit Team Info</span><small>Change team name and description</small>
                        </button>
                        <form method="post" onsubmit="return confirm('Regenerate invite code? The old code will stop working.')">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="action" value="regenerate">
                            <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                            <button class="w-100" type="submit"><span class="fw-semibold">Regenerate Invite Code</span><small>The old code will stop working</small></button>
                        </form>
                        <form method="post" onsubmit="return confirm('Disband this team permanently? This cannot be undone.')">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="action" value="disband">
                            <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                            <button class="w-100 danger" type="submit"><span class="fw-semibold">Disband Team</span><small>Captain only. This cannot be undone</small></button>
                        </form>
                    <?php else: ?>
                        <form method="post" onsubmit="return confirm('Leave this team? You will lose access to its score.')">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="action" value="leave">
                            <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                            <button class="w-100 danger" type="submit"><span class="fw-semibold">Leave Team</span><small>You will lose access to this team's score</small></button>
                        </form>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    <?php endif; ?>
</main>

<footer class="teams-footer py-2 mt-auto border-top border-secondary border-opacity-25">
    <div class="container"><p class="text-secondary small mb-0">&copy; 2026 Upsolve the Flag. All rights reserved.</p></div>
</footer>

<!-- Create Team Modal -->
<div class="modal fade tm-modal" id="createTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header border-secondary border-opacity-25">
                    <div><h2 class="modal-title fs-5 fw-bold">Create Team</h2><p class="tm-muted small mb-0">You will become the captain of this team.</p></div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3"><label for="team_name" class="form-label">Team name</label><input class="form-control" id="team_name" name="team_name" minlength="<?= NAME_MIN ?>" maxlength="<?= NAME_MAX ?>" required placeholder="e.g. RootAccess"></div>
                    <div><label for="description" class="form-label">Description (optional)</label><textarea class="form-control" id="description" name="description" maxlength="<?= DESC_MAX ?>" rows="3" placeholder="Tell others about your team"></textarea></div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary px-4">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Join Team Modal -->
<div class="modal fade tm-modal" id="joinTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header border-secondary border-opacity-25">
                    <div><h2 class="modal-title fs-5 fw-bold">Join Team</h2><p class="tm-muted small mb-0">Ask your team captain for the invite code.</p></div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="join">
                    <label for="invite_code" class="form-label">Invite Code</label>
                    <input class="form-control text-uppercase" id="invite_code" name="invite_code" maxlength="12" required placeholder="UPS-XXXXXXXX" autocomplete="off">
                    <div class="tm-muted small mt-3 p-3 rounded tm-info-note">A team can have up to <?= MAX_MEMBERS ?> members. You can only be in one team at a time.</div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary px-4">Join Team</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($team && $isCaptain): ?>
<!-- Edit Team Modal -->
<div class="modal fade tm-modal" id="editTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header border-secondary border-opacity-25">
                    <h2 class="modal-title fs-5 fw-bold">Edit Team</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                    <div class="mb-3"><label for="edit_team_name" class="form-label">Team name</label><input class="form-control" id="edit_team_name" name="team_name" minlength="<?= NAME_MIN ?>" maxlength="<?= NAME_MAX ?>" required value="<?= h($team['name']) ?>"></div>
                    <div><label for="edit_description" class="form-label">Description</label><textarea class="form-control" id="edit_description" name="description" maxlength="<?= DESC_MAX ?>" rows="3"><?= h($team['description']) ?></textarea></div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const copyButton = document.getElementById('copyInvite');
    const inviteCode = document.getElementById('inviteCode');
    if (copyButton && inviteCode) {
        copyButton.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(inviteCode.textContent.trim());
                const icon = copyButton.querySelector('i');
                if (icon) {
                    icon.className = 'bi bi-check-lg';
                    setTimeout(() => { icon.className = 'bi bi-copy'; }, 1500);
                }
            } catch (err) {
                // Clipboard API needs https or localhost; fall back to selecting the text.
                const range = document.createRange();
                range.selectNodeContents(inviteCode);
                const sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(range);
            }
        });
    }
})();
</script>
</body>
</html>