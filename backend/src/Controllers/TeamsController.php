<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use PDO;
use PDOException;

final class TeamsController
{
    private const MAX_MEMBERS = 5;
    private const NAME_MIN = 3;
    private const NAME_MAX = 32;
    private const DESC_MAX = 255;
    private const CODE_PREFIX = 'UPS-';
    private const CODE_LEN = 8;
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    // one row per (team, challenge): a challenge solved by several members only counts once,
    // and its time is when the team first solved it
    private const TEAM_SOLVES_SQL =
        'SELECT tm.team_id, s.challenge_id, MIN(s.solved_at) AS solved_at
         FROM team_members tm
         JOIN solves s ON s.user_id = tm.user_id
         GROUP BY tm.team_id, s.challenge_id';

    // GET /api/teams/me  -> {team: null} when the user has no team ("My Teams" empty state)
    public function me(Request $request): array
    {
        $userId = Session::userId();
        $team = $this->teamOf($userId);
        if ($team === null) {
            return ['team' => null];
        }
        return ['team' => $this->buildDetail($team, $userId)];
    }

    // POST /api/teams   body: {name, description?}   (creator becomes captain)
    public function create(Request $request): array
    {
        $userId = Session::userId();
        $body = $request->json();

        $name = $this->validateName($body['name'] ?? null);
        $description = $this->validateDescription($body['description'] ?? null);

        $db = Database::connection();
        if ($this->teamOf($userId) !== null) {
            Response::json(['error' => 'You are already in a team. Leave it first.'], 409);
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = $this->generateCode();
            try {
                $db->beginTransaction();
                $db->prepare(
                    'INSERT INTO teams (name, description, invite_code, captain_id) VALUES (?, ?, ?, ?)'
                )->execute([$name, $description, $code, $userId]);
                $teamId = (int) $db->lastInsertId();
                $db->prepare('INSERT INTO team_members (user_id, team_id) VALUES (?, ?)')
                    ->execute([$userId, $teamId]);
                $db->commit();

                http_response_code(201);
                return ['team' => $this->buildDetail($this->teamOf($userId), $userId)];
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if (!$this->isDuplicate($e)) {
                    throw $e;
                }
                $key = $this->duplicateKey($e);
                if (str_contains($key, 'invite_code')) {
                    continue;
                }
                if (str_contains($key, 'team_members') || str_contains($key, 'PRIMARY')) {
                    Response::json(['error' => 'You are already in a team. Leave it first.'], 409);
                }
                Response::json(['error' => 'Team name is already taken'], 409);
            }
        }
        Response::json(['error' => 'Could not generate an invite code, please try again'], 500);
    }

    // POST /api/teams/join   body: {invite_code}
    public function join(Request $request): array
    {
        $userId = Session::userId();
        $body = $request->json();
        $code = $this->normalizeCode($body['invite_code'] ?? null);

        $db = Database::connection();
        if ($this->teamOf($userId) !== null) {
            Response::json(['error' => 'You are already in a team. Leave it first.'], 409);
        }

        try {
            $db->beginTransaction();

            // lock the team row so two people can't take the last slot at the same time
            $stmt = $db->prepare('SELECT id FROM teams WHERE invite_code = ? FOR UPDATE');
            $stmt->execute([$code]);
            $teamId = $stmt->fetchColumn();
            if ($teamId === false) {
                $db->rollBack();
                Response::json(['error' => 'Invalid invite code'], 404);
            }

            $stmt = $db->prepare('SELECT COUNT(*) FROM team_members WHERE team_id = ?');
            $stmt->execute([$teamId]);
            if ((int) $stmt->fetchColumn() >= self::MAX_MEMBERS) {
                $db->rollBack();
                Response::json(['error' => 'This team is full (max ' . self::MAX_MEMBERS . ' members)'], 409);
            }

            $db->prepare('INSERT INTO team_members (user_id, team_id) VALUES (?, ?)')
                ->execute([$userId, $teamId]);
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($this->isDuplicate($e)) {
                Response::json(['error' => 'You are already in a team. Leave it first.'], 409);
            }
            throw $e;
        }

        return ['team' => $this->buildDetail($this->teamOf($userId), $userId)];
    }

    // PUT /api/teams/me   body: {name?, description?}   (captain only)
    public function update(Request $request): array
    {
        $userId = Session::userId();
        $team = $this->requireCaptain($userId);
        $body = $request->json();

        $sets = [];
        $vals = [];
        if (array_key_exists('name', $body)) {
            $sets[] = 'name = ?';
            $vals[] = $this->validateName($body['name']);
        }
        if (array_key_exists('description', $body)) {
            $sets[] = 'description = ?';
            $vals[] = $this->validateDescription($body['description']);
        }
        if ($sets === []) {
            Response::json(['error' => 'Nothing to update'], 422);
        }
        $vals[] = $team['id'];

        try {
            Database::connection()
                ->prepare('UPDATE teams SET ' . implode(', ', $sets) . ' WHERE id = ?')
                ->execute($vals);
        } catch (PDOException $e) {
            if ($this->isDuplicate($e)) {
                Response::json(['error' => 'Team name is already taken'], 409);
            }
            throw $e;
        }

        return ['team' => $this->buildDetail($this->teamOf($userId), $userId)];
    }

    // POST /api/teams/me/invite-code   (captain only)
    public function regenerateCode(Request $request): array
    {
        $userId = Session::userId();
        $team = $this->requireCaptain($userId);
        $db = Database::connection();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = $this->generateCode();
            try {
                $db->prepare('UPDATE teams SET invite_code = ? WHERE id = ?')->execute([$code, $team['id']]);
                return ['invite_code' => $code];
            } catch (PDOException $e) {
                if (!$this->isDuplicate($e)) {
                    throw $e;
                }
            }
        }
        Response::json(['error' => 'Could not generate an invite code, please try again'], 500);
    }

    // POST /api/teams/me/leave   (members only)
    public function leave(Request $request): array
    {
        $userId = Session::userId();
        $team = $this->teamOf($userId);
        if ($team === null) {
            Response::json(['error' => 'You are not in a team'], 404);
        }
        if ((int) $team['captain_id'] === $userId) {
            Response::json(['error' => 'The captain cannot leave the team. Disband it instead.'], 409);
        }

        Database::connection()->prepare('DELETE FROM team_members WHERE user_id = ?')->execute([$userId]);
        return ['left' => true];
    }

    // DELETE /api/teams/me   (captain only)
    public function disband(Request $request): array
    {
        $team = $this->requireCaptain(Session::userId());

        // team_members rows go with it (ON DELETE CASCADE)
        Database::connection()->prepare('DELETE FROM teams WHERE id = ?')->execute([$team['id']]);
        return ['disbanded' => true];
    }

    // DELETE /api/teams/me/members/{userId}   (captain only)
    public function kick(Request $request): array
    {
        $userId = Session::userId();
        $team = $this->requireCaptain($userId);

        $target = $request->params['userId'] ?? '';
        if (!ctype_digit($target)) {
            Response::json(['error' => 'Invalid user id'], 422);
        }
        $target = (int) $target;
        if ($target === $userId) {
            Response::json(['error' => 'You cannot kick yourself. Disband the team instead.'], 409);
        }

        $stmt = Database::connection()->prepare('DELETE FROM team_members WHERE user_id = ? AND team_id = ?');
        $stmt->execute([$target, $team['id']]);
        if ($stmt->rowCount() === 0) {
            Response::json(['error' => 'That user is not in your team'], 404);
        }
        return ['kicked' => true];
    }

    /** The team the user belongs to (or null). */
    private function teamOf(int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.id, t.name, t.description, t.invite_code, t.captain_id, t.created_at
             FROM team_members tm JOIN teams t ON t.id = tm.team_id
             WHERE tm.user_id = ?'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    private function requireCaptain(int $userId): array
    {
        $team = $this->teamOf($userId);
        if ($team === null) {
            Response::json(['error' => 'You are not in a team'], 404);
        }
        if ((int) $team['captain_id'] !== $userId) {
            Response::json(['error' => 'Only the team captain can do this'], 403);
        }
        return $team;
    }

    private function buildDetail(array $team, int $viewerId): array
    {
        $db = Database::connection();
        $teamId = (int) $team['id'];
        $isCaptain = (int) $team['captain_id'] === $viewerId;

        // members, with their own solves/points
        $stmt = $db->prepare(
            'SELECT u.id, u.username, tm.joined_at,
                    COUNT(c.id) AS solves, COALESCE(SUM(c.points), 0) AS points
             FROM team_members tm
             JOIN users u ON u.id = tm.user_id
             LEFT JOIN solves s ON s.user_id = u.id
             LEFT JOIN challenges c ON c.id = s.challenge_id
             WHERE tm.team_id = ?
             GROUP BY u.id, u.username, tm.joined_at
             ORDER BY points DESC, tm.joined_at ASC, u.id ASC'
        );
        $stmt->execute([$teamId]);
        $members = [];
        foreach ($stmt->fetchAll() as $r) {
            $isMemberCaptain = (int) $r['id'] === (int) $team['captain_id'];
            $members[] = [
                'id' => (int) $r['id'],
                'username' => $r['username'],
                'role' => $isMemberCaptain ? 'captain' : 'member',
                'solves' => (int) $r['solves'],
                'points' => (int) $r['points'],
                'joined_at' => $r['joined_at'],
            ];
        }
        $captainName = '';
        foreach ($members as $m) {
            if ($m['role'] === 'captain') {
                $captainName = $m['username'];
            }
        }

        $stmt = $db->prepare(
            'SELECT COUNT(*) AS solves, COALESCE(SUM(c.points), 0) AS score
             FROM (' . self::TEAM_SOLVES_SQL . ') ts
             JOIN challenges c ON c.id = ts.challenge_id
             WHERE ts.team_id = ?'
        );
        $stmt->execute([$teamId]);
        $totals = $stmt->fetch();
        $totalScore = (int) $totals['score'];

        return [
            'id' => $teamId,
            'name' => $team['name'],
            'initials' => $this->initials($team['name']),
            'description' => $team['description'],
            'created_at' => $team['created_at'],
            'captain' => ['id' => (int) $team['captain_id'], 'username' => $captainName],
            'is_captain' => $isCaptain,
            // only the captain sees/shares the code
            'invite_code' => $isCaptain ? $team['invite_code'] : null,
            'member_count' => count($members),
            'max_members' => self::MAX_MEMBERS,
            'total_score' => $totalScore,
            'total_solves' => (int) $totals['solves'],
            'rank' => $this->teamRank($teamId, $totalScore),
            'most_solved_category' => $this->mostSolvedCategory($teamId),
            'members' => $members,
            'event_history' => $this->eventHistory($teamId),
        ];
    }

    // Overall rank among all teams (null when the team has no solves yet)
    private function teamRank(int $teamId, int $score): ?int
    {
        if ($score <= 0) {
            return null;
        }
        $db = Database::connection();

        $stmt = $db->prepare(
            'SELECT MAX(ts.solved_at) FROM (' . self::TEAM_SOLVES_SQL . ') ts WHERE ts.team_id = ?'
        );
        $stmt->execute([$teamId]);
        $last = $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) + 1 FROM (
                 SELECT ts.team_id, SUM(c.points) AS score, MAX(ts.solved_at) AS last_solve
                 FROM (' . self::TEAM_SOLVES_SQL . ') ts
                 JOIN challenges c ON c.id = ts.challenge_id
                 GROUP BY ts.team_id
             ) t
             WHERE t.score > :score
                OR (t.score = :score2 AND t.last_solve < :last)
                OR (t.score = :score3 AND t.last_solve = :last2 AND t.team_id < :tid)'
        );
        $stmt->execute([
            'score' => $score, 'score2' => $score, 'score3' => $score,
            'last' => $last, 'last2' => $last, 'tid' => $teamId,
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function mostSolvedCategory(int $teamId): ?string
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.category, COUNT(*) AS n
             FROM (' . self::TEAM_SOLVES_SQL . ') ts
             JOIN challenges c ON c.id = ts.challenge_id
             WHERE ts.team_id = ?
             GROUP BY c.category
             ORDER BY n DESC, c.category ASC
             LIMIT 1'
        );
        $stmt->execute([$teamId]);
        $row = $stmt->fetch();
        return $row ? $row['category'] : null;
    }

    private function eventHistory(int $teamId): array
    {
        $db = Database::connection();

        $stmt = $db->prepare(
            'SELECT e.id, e.name, e.starts_at
             FROM events e
             WHERE e.id IN (
                 SELECT c.event_id
                 FROM team_members tm
                 JOIN solves s ON s.user_id = tm.user_id
                 JOIN challenges c ON c.id = s.challenge_id
                 WHERE tm.team_id = ?
             )
             ORDER BY e.starts_at DESC, e.id DESC'
        );
        $stmt->execute([$teamId]);
        $events = $stmt->fetchAll();
        if ($events === []) {
            return [];
        }

        $ids = array_map(static fn (array $e): int => (int) $e['id'], $events);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare(
            "SELECT c.event_id, ts.team_id, SUM(c.points) AS score, COUNT(*) AS solves, MAX(ts.solved_at) AS last_solve
             FROM (" . self::TEAM_SOLVES_SQL . ") ts
             JOIN challenges c ON c.id = ts.challenge_id
             WHERE c.event_id IN ($in)
             GROUP BY c.event_id, ts.team_id"
        );
        $stmt->execute($ids);

        $byEvent = [];
        foreach ($stmt->fetchAll() as $r) {
            $byEvent[(int) $r['event_id']][] = [
                'team_id' => (int) $r['team_id'],
                'score' => (int) $r['score'],
                'solves' => (int) $r['solves'],
                'last' => $r['last_solve'],
            ];
        }

        $out = [];
        foreach ($events as $e) {
            $rows = $byEvent[(int) $e['id']] ?? [];
            // same tie-break as the scoreboard: score desc, earlier last solve, lower id
            usort($rows, static fn (array $a, array $b): int =>
                [$b['score'], $a['last'], $a['team_id']] <=> [$a['score'], $b['last'], $b['team_id']]
            );
            $rank = null;
            $points = 0;
            $solves = 0;
            foreach ($rows as $i => $row) {
                if ($row['team_id'] === $teamId) {
                    $rank = $i + 1;
                    $points = $row['score'];
                    $solves = $row['solves'];
                    break;
                }
            }
            $out[] = [
                'event_id' => (int) $e['id'],
                'name' => $e['name'],
                'starts_at' => $e['starts_at'],
                'rank' => $rank,
                'points' => $points,
                'solves' => $solves,
            ];
        }
        return $out;
    }

    private function validateName(mixed $v): string
    {
        if (!is_string($v)) {
            Response::json(['error' => 'Team name is required'], 422);
        }
        $v = trim(preg_replace('/\s+/u', ' ', $v) ?? '');
        $len = mb_strlen($v);
        if ($len < self::NAME_MIN || $len > self::NAME_MAX) {
            Response::json(['error' => 'Team name must be ' . self::NAME_MIN . '-' . self::NAME_MAX . ' characters'], 422);
        }
        if (!preg_match('/^[A-Za-z0-9 _.\-]+$/', $v)) {
            Response::json(['error' => 'Team name may only contain letters, numbers, spaces, "_", "-" and "."'], 422);
        }
        return $v;
    }

    private function validateDescription(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (!is_string($v) || mb_strlen($v) > self::DESC_MAX) {
            Response::json(['error' => 'Description must be at most ' . self::DESC_MAX . ' characters'], 422);
        }
        $v = trim($v);
        return $v === '' ? null : $v;
    }

    /** Accepts "ups-7k2x9qab", "UPS 7K2X9QAB", "7K2X9QAB" ... returns "UPS-7K2X9QAB". */
    private function normalizeCode(mixed $v): string
    {
        if (!is_string($v)) {
            Response::json(['error' => 'Invite code is required'], 422);
        }
        $v = strtoupper(preg_replace('/\s+/', '', $v) ?? '');
        if (!preg_match('/^(?:UPS-?)?([A-Z0-9]{' . self::CODE_LEN . '})$/', $v, $m)) {
            Response::json(['error' => 'Invalid invite code format'], 422);
        }
        return self::CODE_PREFIX . $m[1];
    }

    private function generateCode(): string
    {
        $max = strlen(self::CODE_ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < self::CODE_LEN; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, $max)];
        }
        return self::CODE_PREFIX . $code;
    }

    // "RootAccess" -> "RA", "blue team" -> "BT", "x" -> "X"
    private function initials(string $name): string
    {
        if (preg_match_all('/\p{Lu}/u', $name, $m) && count($m[0]) >= 2) {
            return $m[0][0] . $m[0][1];
        }
        $words = preg_split('/[\s_.\-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }
        return mb_strtoupper(mb_substr($name, 0, 2));
    }

    /** Name of the violated unique key, e.g. "teams.invite_code" (empty if unknown). */
    private function duplicateKey(PDOException $e): string
    {
        return preg_match("/for key '([^']+)'/", $e->getMessage(), $m) ? $m[1] : '';
    }

    private function isDuplicate(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062;
    }
}