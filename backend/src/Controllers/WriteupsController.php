<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class WriteupsController
{
    private const CATEGORIES = ['web', 'pwn', 'crypto', 'rev', 'forensics', 'misc'];
    private const PER_PAGE = 12;
    private const TITLE_MAX = 120;
    private const OVERVIEW_MAX = 5000;
    private const SCRIPT_MAX = 20000;

    // GET /api/events/{id}/writeups?category=web&search=login&sort=popularity|newest&page=1
    public function index(Request $request): array
    {
        $eventId = $this->intParam($request, 'id', 'Invalid event id');
        $category = $request->query['category'] ?? null;
        $search = $request->query['search'] ?? '';
        $sort = $request->query['sort'] ?? 'popularity';
        $page = $request->query['page'] ?? '1';

        if (!is_string($search) || !is_string($sort) || !is_string($page)) {
            Response::json(['error' => 'Invalid query parameters'], 422);
        }
        if ($category !== null && (!is_string($category) || !in_array($category, self::CATEGORIES, true))) {
            Response::json(['error' => 'Invalid category'], 422);
        }
        $search = trim($search);
        if (mb_strlen($search) > 100) {
            Response::json(['error' => 'Search is too long'], 422);
        }
        $orderBy = match ($sort) {
            'popularity' => 'comment_count DESC, w.created_at DESC, w.id DESC',
            'newest'     => 'w.created_at DESC, w.id DESC',
            default      => null,
        };
        if ($orderBy === null) {
            Response::json(['error' => 'sort must be popularity or newest'], 422);
        }
        $pageNum = ctype_digit($page) ? max(1, (int) $page) : 1;
        $offset = ($pageNum - 1) * self::PER_PAGE;

        $db = Database::connection();
        $stmt = $db->prepare('SELECT id, name FROM events WHERE id = ?');
        $stmt->execute([$eventId]);
        $event = $stmt->fetch();
        if (!$event) {
            Response::json(['error' => 'Event not found'], 404);
        }

        $where = 'c.event_id = :eid';
        if ($category !== null) {
            $where .= ' AND c.category = :cat';
        }
        if ($search !== '') {
            $where .= " AND w.title LIKE :search ESCAPE '!'";
        }
        $bind = static function (\PDOStatement $s) use ($eventId, $category, $search): void {
            $s->bindValue('eid', $eventId, \PDO::PARAM_INT);
            if ($category !== null) {
                $s->bindValue('cat', $category);
            }
            if ($search !== '') {
                $s->bindValue('search', '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%');
            }
        };

        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM writeups w JOIN challenges c ON c.id = w.challenge_id WHERE $where"
        );
        $bind($stmt);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            "SELECT w.id, w.title, w.created_at, c.category, c.points, u.username AS author,
                    (SELECT COUNT(*) FROM writeup_comments wc WHERE wc.writeup_id = w.id) AS comment_count
             FROM writeups w
             JOIN challenges c ON c.id = w.challenge_id
             JOIN users u ON u.id = w.user_id
             WHERE $where
             ORDER BY $orderBy
             LIMIT :lim OFFSET :off"
        );
        $bind($stmt);
        $stmt->bindValue('lim', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $rows = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'title' => $r['title'],
            'category' => $r['category'],
            'points' => (int) $r['points'],
            'author' => $r['author'],
            'created_at' => $r['created_at'],
            'comment_count' => (int) $r['comment_count'],
        ], $stmt->fetchAll());

        return [
            'event' => ['id' => (int) $event['id'], 'name' => $event['name']],
            'data' => $rows,
            'page' => $pageNum,
            'per_page' => self::PER_PAGE,
            'total' => $total,
        ];
    }

    // GET /api/writeups/{id}
    public function show(Request $request): array
    {
        $id = $this->intParam($request, 'id', 'Invalid write-up id');
        $viewerId = Session::userId();

        $stmt = Database::connection()->prepare(
            'SELECT w.id, w.title, w.overview, w.solve_script, w.flag, w.user_id, w.created_at, w.updated_at,
                    c.id AS challenge_id, c.name AS challenge_name, c.category, c.points,
                    e.id AS event_id, e.name AS event_name, u.username AS author,
                    (SELECT COUNT(*) FROM writeup_comments wc WHERE wc.writeup_id = w.id) AS comment_count,
                    EXISTS(SELECT 1 FROM solves s WHERE s.challenge_id = c.id AND s.user_id = :uid) AS viewer_solved
             FROM writeups w
             JOIN challenges c ON c.id = w.challenge_id
             JOIN events e ON e.id = c.event_id
             JOIN users u ON u.id = w.user_id
             WHERE w.id = :id'
        );
        $stmt->bindValue('uid', $viewerId ?? 0, \PDO::PARAM_INT);
        $stmt->bindValue('id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $w = $stmt->fetch();
        if (!$w) {
            Response::json(['error' => 'Write-up not found'], 404);
        }

        $isAuthor = $viewerId !== null && (int) $w['user_id'] === $viewerId;
        // spoiler protection: only the author and people who solved the challenge see the flag
        $revealFlag = $isAuthor || (bool) $w['viewer_solved'];

        return [
            'id' => (int) $w['id'],
            'title' => $w['title'],
            'overview' => $w['overview'],
            'solve_script' => $w['solve_script'],
            'flag' => $revealFlag ? $w['flag'] : $this->maskFlag($w['flag']),
            'flag_revealed' => $revealFlag,
            'category' => $w['category'],
            'points' => (int) $w['points'],
            'author' => $w['author'],
            'created_at' => $w['created_at'],
            'updated_at' => $w['updated_at'],
            'comment_count' => (int) $w['comment_count'],
            'challenge' => ['id' => (int) $w['challenge_id'], 'name' => $w['challenge_name']],
            'event' => ['id' => (int) $w['event_id'], 'name' => $w['event_name']],
            'is_author' => $isAuthor,
        ];
    }

    // POST /api/writeups   body: {challenge_id, title, overview, solve_script, flag}
    public function store(Request $request): array
    {
        $userId = Session::userId();
        $body = $request->json();

        $challengeId = $body['challenge_id'] ?? null;
        if (!is_int($challengeId) || $challengeId < 1) {
            Response::json(['error' => 'challenge_id is required'], 422);
        }
        [$title, $overview, $script] = $this->validateContent($body, true);

        $flag = $body['flag'] ?? null;
        if (!is_string($flag) || trim($flag) === '' || strlen($flag) > 256) {
            Response::json(['error' => 'Flag is required (max 256 chars)'], 422);
        }
        $flag = trim($flag);

        $db = Database::connection();
        $stmt = $db->prepare('SELECT flag_hash FROM challenges WHERE id = ?');
        $stmt->execute([$challengeId]);
        $challenge = $stmt->fetch();
        if (!$challenge) {
            Response::json(['error' => 'Challenge not found'], 404);
        }

        // only people who solved it can write about it ("solved = write-up committed")
        $stmt = $db->prepare('SELECT 1 FROM solves WHERE user_id = ? AND challenge_id = ?');
        $stmt->execute([$userId, $challengeId]);
        if (!$stmt->fetch()) {
            Response::json(['error' => 'Solve the challenge first before writing a write-up'], 403);
        }

        if ($challenge['flag_hash'] === '' || !hash_equals($challenge['flag_hash'], hash('sha256', $flag))) {
            Response::json(['error' => 'Flag does not match this challenge'], 422);
        }

        $stmt = $db->prepare('SELECT 1 FROM writeups WHERE user_id = ? AND challenge_id = ?');
        $stmt->execute([$userId, $challengeId]);
        if ($stmt->fetch()) {
            Response::json(['error' => 'You already wrote a write-up for this challenge'], 409);
        }

        $db->prepare(
            'INSERT INTO writeups (challenge_id, user_id, title, overview, solve_script, flag) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$challengeId, $userId, $title, $overview, $script, $flag]);

        http_response_code(201);
        return ['id' => (int) $db->lastInsertId()];
    }

    // PUT /api/writeups/{id}   body: {title?, overview?, solve_script?}   (author only; flag is immutable)
    public function update(Request $request): array
    {
        $id = $this->intParam($request, 'id', 'Invalid write-up id');
        $userId = Session::userId();
        $this->requireOwner($id, $userId);

        [$title, $overview, $script] = $this->validateContent($request->json(), false);

        $sets = [];
        $vals = [];
        foreach (['title' => $title, 'overview' => $overview, 'solve_script' => $script] as $col => $val) {
            if ($val !== null) {
                $sets[] = "$col = ?";
                $vals[] = $val;
            }
        }
        if ($sets === []) {
            Response::json(['error' => 'Nothing to update'], 422);
        }
        $vals[] = $id;
        Database::connection()->prepare('UPDATE writeups SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);

        return ['id' => $id, 'updated' => true];
    }

    // DELETE /api/writeups/{id}   (author only)
    public function destroy(Request $request): array
    {
        $id = $this->intParam($request, 'id', 'Invalid write-up id');
        $this->requireOwner($id, Session::userId());

        Database::connection()->prepare('DELETE FROM writeups WHERE id = ?')->execute([$id]);
        return ['deleted' => true];
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string} [title, overview, solve_script]
     *         When $required is false, missing fields come back as null.
     */
    private function validateContent(array $body, bool $required): array
    {
        $rules = [
            'title' => self::TITLE_MAX,
            'overview' => self::OVERVIEW_MAX,
            'solve_script' => self::SCRIPT_MAX,
        ];
        $out = [];
        foreach ($rules as $field => $max) {
            $v = $body[$field] ?? null;
            if ($v === null && !$required) {
                $out[] = null;
                continue;
            }
            if (!is_string($v) || trim($v) === '' || mb_strlen($v) > $max) {
                Response::json(['error' => "$field is required (max $max chars)"], 422);
            }
            // keep solve_script exactly as written (indentation matters), trim the rest
            $out[] = $field === 'solve_script' ? $v : trim($v);
        }
        return $out;
    }

    private function requireOwner(int $writeupId, int $userId): void
    {
        $stmt = Database::connection()->prepare('SELECT user_id FROM writeups WHERE id = ?');
        $stmt->execute([$writeupId]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::json(['error' => 'Write-up not found'], 404);
        }
        if ((int) $row['user_id'] !== $userId) {
            Response::json(['error' => 'Forbidden'], 403);
        }
    }

    // "UTF{secret}" -> "UTF{....}"
    private function maskFlag(string $flag): string
    {
        $pos = strpos($flag, '{');
        return $pos === false ? '....' : substr($flag, 0, $pos) . '{....}';
    }

    private function intParam(Request $request, string $key, string $error): int
    {
        $v = $request->params[$key] ?? '';
        if (!ctype_digit($v)) {
            Response::json(['error' => $error], 422);
        }
        return (int) $v;
    }
}