<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['userID']) || !filter_var($_SESSION['userID'], FILTER_VALIDATE_INT)) {
    header('Location: loginPage.php');
    exit();
}

/*
 - Database connection.
 - Default local config: MySQL on localhost, database "app", user "root", empty password.
 - Override with DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS environment variables.
 */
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

$userID = (int) $_SESSION['userID'];

if (empty($_SESSION['teams_csrf'])) {
    $_SESSION['teams_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['teams_csrf'];

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectTeams(string $query = ''): never {
    $url = 'teamsPage.php' . ($query !== '' ? '?' . $query : '');
    header('Location: ' . $url);
    exit();
}

function makeInviteCode(PDO $pdo): string {
    do {
        $code = 'UPS-' . strtoupper(bin2hex(random_bytes(4)));
        $check = $pdo->prepare('SELECT id FROM teams WHERE invite_code = ? LIMIT 1');
        $check->execute([$code]);
    } while ($check->fetch());
    return $code;
}

$message = '';
$messageType = 'success';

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

                if ($teamName === '' || mb_strlen($teamName) > 50) {
                    throw new RuntimeException('Team name is required and must be at most 50 characters.');
                }
                if (mb_strlen($description) > 500) {
                    throw new RuntimeException('Description must be at most 500 characters.');
                }

                $pdo->beginTransaction();

                $existing = $pdo->prepare('SELECT team_id FROM team_members WHERE user_id = ? LIMIT 1 FOR UPDATE');
                $existing->execute([$userID]);
                if ($existing->fetch()) {
                    throw new RuntimeException('You are already in a team. Leave your current team before creating another one.');
                }

                $code = makeInviteCode($pdo);
                $insertTeam = $pdo->prepare(
                    'INSERT INTO teams (name, description, invite_code, captain_user_id) VALUES (?, ?, ?, ?)'
                );
                $insertTeam->execute([$teamName, $description !== '' ? $description : null, $code, $userID]);
                $teamID = (int)$pdo->lastInsertId();

                $insertMember = $pdo->prepare(
                    "INSERT INTO team_members (team_id, user_id, role) VALUES (?, ?, 'captain')"
                );
                $insertMember->execute([$teamID, $userID]);

                $pdo->commit();
                redirectTeams();
                break;

                case 'join':
                $code = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
                if (!preg_match('/^UPS-[A-F0-9]{8}$/', $code)) {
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
                $team = $teamStmt->fetch();

                if (!$team) {
                    throw new RuntimeException('Invite code was not found. Check the code with your team captain.');
                }

                $countStmt = $pdo->prepare('SELECT COUNT(*) FROM team_members WHERE team_id = ?');
                $countStmt->execute([(int)$team['id']]);
                if ((int)$countStmt->fetchColumn() >= 5) {
                    throw new RuntimeException('This team already has the maximum of 5 members.');
                }

                $joinStmt = $pdo->prepare(
                    "INSERT INTO team_members (team_id, user_id, role) VALUES (?, ?, 'member')"
                );
                $joinStmt->execute([(int)$team['id'], $userID]);

                $pdo->commit();
                redirectTeams();
                break;

            case 'edit':
                $teamName = trim((string)($_POST['team_name'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));

                if ($teamName === '' || mb_strlen($teamName) > 50) {
                    throw new RuntimeException('Team name is required and must be at most 50 characters.');
                }
                if (mb_strlen($description) > 500) {
                    throw new RuntimeException('Description must be at most 500 characters.');
                }

                $stmt = $pdo->prepare(
                    "UPDATE teams t
                     INNER JOIN team_members tm ON tm.team_id = t.id
                     SET t.name = ?, t.description = ?
                     WHERE t.id = ? AND tm.user_id = ? AND tm.role = 'captain'"
                );
                $stmt->execute([$teamName, $description !== '' ? $description : null, (int)($_POST['team_id'] ?? 0), $userID]);
                if ($stmt->rowCount() === 0) {
                    // A no-op update is valid only if the current user is the captain.
                    $check = $pdo->prepare(
                        "SELECT t.id FROM teams t JOIN team_members tm ON tm.team_id=t.id
                         WHERE t.id=? AND tm.user_id=? AND tm.role='captain'"
                    );
                    $check->execute([(int)($_POST['team_id'] ?? 0), $userID]);
                    if (!$check->fetch()) {
                        throw new RuntimeException('Only the team captain can edit team information.');
                    }
                }
                redirectTeams();
                break;

            case 'regenerate':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $newCode = makeInviteCode($pdo);
                $stmt = $pdo->prepare(
                    "UPDATE teams t JOIN team_members tm ON tm.team_id=t.id
                     SET t.invite_code=?
                     WHERE t.id=? AND tm.user_id=? AND tm.role='captain'"
                );
                $stmt->execute([$newCode, $teamID, $userID]);
                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('Only the team captain can regenerate the invite code.');
                }
                redirectTeams();
                break;

            case 'kick':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $memberID = (int)($_POST['member_id'] ?? 0);

                $stmt = $pdo->prepare(
                    "DELETE tm FROM team_members tm
                     JOIN team_members captain ON captain.team_id=tm.team_id
                     WHERE tm.team_id=? AND tm.user_id=? AND tm.role='member'
                       AND captain.user_id=? AND captain.role='captain'"
                );
                $stmt->execute([$teamID, $memberID, $userID]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('You cannot remove this member. Only the captain can kick team members.');
                }
                redirectTeams();
                break;

                case 'leave':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $stmt = $pdo->prepare(
                    "DELETE FROM team_members WHERE team_id=? AND user_id=? AND role='member'"
                );
                $stmt->execute([$teamID, $userID]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Captains cannot leave their team. Disband the team or transfer captaincy first.');
                }
                redirectTeams();
                break;

            case 'disband':
                $teamID = (int)($_POST['team_id'] ?? 0);
                $stmt = $pdo->prepare(
                    "DELETE t FROM teams t
                     JOIN team_members tm ON tm.team_id=t.id
                     WHERE t.id=? AND tm.user_id=? AND tm.role='captain'"
                );
                $stmt->execute([$teamID, $userID]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Only the captain can disband this team.');
                }
                redirectTeams();
                break;

                default:
                throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e instanceof PDOException
            ? 'The request could not be completed. Please check the team data and try again.'
            : $e->getMessage();
        $messageType = 'danger';
    }
}

/* Current user team and member list */
$teamStmt = $pdo->prepare(
    'SELECT t.*, tm.role AS my_role,
            (SELECT COUNT(*) FROM team_members x WHERE x.team_id=t.id) AS member_count
     FROM team_members tm
     JOIN teams t ON t.id=tm.team_id
     WHERE tm.user_id=?
     LIMIT 1'
);
$teamStmt->execute([$userID]);
$team = $teamStmt->fetch();

$members = [];
$teamStats = ['rank' => null, 'score' => 0, 'category' => '-', 'solves' => 0];
$eventHistory = [];

if ($team) {
    $memberStmt = $pdo->prepare(
        'SELECT u.id, u.username, tm.role, tm.joined_at,
                (SELECT COUNT(*) FROM solves s
                 WHERE s.user_id=u.id) AS solves,
                (SELECT COALESCE(SUM(ch.points),0)
                 FROM solves s JOIN challenges ch ON ch.id=s.challenge_id
                 WHERE s.user_id=u.id) AS points
         FROM team_members tm
         JOIN users u ON u.id=tm.user_id
         WHERE tm.team_id=?
         ORDER BY (tm.role = "captain") DESC, u.username ASC'
    );
    $memberStmt->execute([(int)$team['id']]);
    $members = $memberStmt->fetchAll();

    $statsStmt = $pdo->prepare(
        'SELECT COUNT(*) AS solves, COALESCE(SUM(ch.points),0) AS score
         FROM (
             SELECT DISTINCT s.challenge_id
             FROM team_members tm
             JOIN solves s ON s.user_id=tm.user_id
             WHERE tm.team_id=?
         ) solved
         JOIN challenges ch ON ch.id=solved.challenge_id'
    );
    $statsStmt->execute([(int)$team['id']]);
    $stats = $statsStmt->fetch();
    $teamStats['solves'] = (int)($stats['solves'] ?? 0);
    $teamStats['score'] = (int)($stats['score'] ?? 0);

    $categoryStmt = $pdo->prepare(
        'SELECT ch.category, COUNT(*) AS total
         FROM team_members tm
         JOIN solves s ON s.user_id=tm.user_id
         JOIN challenges ch ON ch.id=s.challenge_id
         WHERE tm.team_id=?
         GROUP BY ch.category ORDER BY total DESC LIMIT 1'
    );
    $categoryStmt->execute([(int)$team['id']]);
    $teamStats['category'] = ucfirst((string)($categoryStmt->fetchColumn() ?: '-'));

    $rankingStmt = $pdo->query(
        'SELECT t.id, COALESCE(SUM(ch.points),0) AS score
         FROM teams t
         LEFT JOIN (
             SELECT DISTINCT tm.team_id, s.challenge_id
             FROM team_members tm
             JOIN solves s ON s.user_id=tm.user_id
         ) team_solves ON team_solves.team_id=t.id
         LEFT JOIN challenges ch ON ch.id=team_solves.challenge_id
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
                COALESCE(SUM(ch.points),0) AS score,
                COUNT(*) AS solves
         FROM events e
         JOIN challenges ch ON ch.event_id=e.id
         JOIN (
             SELECT DISTINCT s.challenge_id
             FROM solves s
             JOIN team_members tm ON tm.user_id=s.user_id
             WHERE tm.team_id=?
         ) team_solves ON team_solves.challenge_id=ch.id
         GROUP BY e.id, e.name, e.starts_at
         ORDER BY e.starts_at DESC'
    );
    $historyStmt->execute([(int)$team['id']]);
    $eventHistory = $historyStmt->fetchAll();
}

$hInitial = strtoupper(substr((string)($team['name'] ?? 'T'), 0, 2));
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
            <button class="btn tm-btn-dark" data-bs-toggle="modal" data-bs-target="#joinTeamModal" disabled title="You can only be in one team">
                Join Team
            </button>
        </div>

        <section class="tm-card tm-team-banner mb-4">
            <div class="tm-avatar"><?= h($hInitial) ?></div>
            <div class="flex-grow-1">
                <h2 class="text-white fs-5 fw-bold mb-1"><?= h($team['name']) ?></h2>
                <div class="tm-muted small">
                    Team <?= $team['my_role'] === 'captain' ? 'captain' : 'member' ?>:
                    <?= h($members[0]['username'] ?? '') ?> · <?= (int)$team['member_count'] ?> of 5 members
                    · Created <?= h(date('M Y', strtotime($team['created_at']))) ?>
                </div>
                <?php if (!empty($team['description'])): ?>
                    <p class="tm-muted small mb-0 mt-1"><?= nl2br(h($team['description'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="tm-code-wrap">
                <small class="tm-muted d-block mb-1">Invite code</small>
                <div class="tm-code">
                    <span id="inviteCode"><?= h($team['invite_code']) ?></span>
                    <button type="button" class="btn btn-sm text-info p-0 ms-2" id="copyInvite" aria-label="Copy invite code"><i class="bi bi-copy"></i></button>
                </div>
            </div>
            <?php if ($team['my_role'] === 'captain'): ?>
                <button class="btn tm-btn-primary" data-bs-toggle="modal" data-bs-target="#editTeamModal">Edit Team</button>
            <?php endif; ?>
        </section>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Team Rank</small><strong>#<?= h($teamStats['rank'] ?? '-') ?></strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Total Score</small><strong><?= number_format($teamStats['score']) ?></strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Members</small><strong><?= (int)$team['member_count'] ?> / 5</strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Most Solved Category</small><strong><?= h($teamStats['category']) ?></strong></div></div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <section class="tm-card tm-section">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="tm-section-title mb-0">Members</h2>
                        <span class="tm-muted small"><?= (int)$team['member_count'] ?> / 5</span>
                    </div>
                    <div class="tm-member tm-muted small fw-semibold">
                        <span>Member</span><span class="tm-member-solves">Solves</span><span class="tm-member-points">Points</span><span>Action</span>
                    </div>
                    <?php foreach ($members as $member): ?>
                        <div class="tm-member">
                            <div>
                                <div class="tm-member-name"><?= h($member['username']) ?></div>
                                <div class="tm-member-meta">
                                    <?= $member['role'] === 'captain' ? 'Captain' : 'Member' ?>
                                </div>
                            </div>
                            <span class="tm-member-solves"><?= (int)$member['solves'] ?></span>
                            <span class="tm-member-points tm-points"><?= number_format((int)$member['points']) ?></span>
                            <div>
                                <?php if ($team['my_role'] === 'captain' && $member['role'] !== 'captain'): ?>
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
                                <div class="tm-muted small"><?= $event['starts_at'] ? h(date('d M Y', strtotime($event['starts_at']))) : 'Date unavailable' ?></div>
                            </div>
                            <div class="text-end">
                                <div class="text-info fw-bold"> <?= number_format((int)$event['score']) ?> pts</div>
                                <div class="tm-muted small"><?= (int)$event['solves'] ?> solves</div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </section>

                <section class="tm-card tm-section tm-settings">
                    <h2 class="tm-section-title mb-2">Team Settings</h2>
                    <?php if ($team['my_role'] === 'captain'): ?>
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

<footer class="py-2 mt-auto border-top border-secondary border-opacity-25" class="teams-footer">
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
                    <div class="mb-3"><label for="team_name" class="form-label">Team name</label><input class="form-control" id="team_name" name="team_name" maxlength="50" required placeholder="e.g. RootAccess"></div>
                    <div><label for="description" class="form-label">Description (optional)</label><textarea class="form-control" id="description" name="description" maxlength="500" rows="3" placeholder="Tell others about your team"></textarea></div>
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
                    <input class="form-control text-uppercase" id="invite_code" name="invite_code" maxlength="12" required placeholder="UPS-XXXXXXXX">
                    <div class="tm-muted small mt-3 p-3 rounded tm-info-note">A team can have up to 5 members. You can only be in one team at a time.</div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary px-4">Join Team</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($team && $team['my_role'] === 'captain'): ?>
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
                    <div class="mb-3"><label for="edit_team_name" class="form-label">Team name</label><input class="form-control" id="edit_team_name" name="team_name" maxlength="50" required value="<?= h($team['name']) ?>"></div>
                    <div><label for="edit_description" class="form-label">Description</label><textarea class="form-control" id="edit_description" name="description" maxlength="500" rows="3"><?= h($team['description']) ?></textarea></div>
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