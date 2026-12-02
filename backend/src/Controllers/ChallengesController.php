<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class ChallengesController
{
    private const CATEGORIES = ['web', 'pwn', 'crypto', 'reverse', 'forensics', 'misc'];
    private const MAX_WRONG_PER_MINUTE = 10;

    // GET /api/events/{id}/challenges?category=web
    public function index(Request $request): array
    {
        $eventId = $this->intParam($request, 'id', 'Invalid event id');
        $category = $request->query['category'] ?? null;
        if ($category !== null && (!is_string($category) || !in_array($category, self::CATEGORIES, true))) {
            Response::json(['error' => 'Invalid category'], 422);
        }

        $db = Database::connection();
        $stmt = $db->prepare('SELECT id FROM events WHERE id = ?');
        $stmt->execute([$eventId]);
        if (!$stmt->fetch()) {
            Response::json(['error' => 'Event not found'], 404);
        }

        $sql = 'SELECT c.id, c.name, c.category, c.points,
                   (SELECT COUNT(*) FROM solves s WHERE s.challenge_id = c.id) AS solve_count,
                   EXISTS(SELECT 1 FROM solves s WHERE s.challenge_id = c.id AND s.user_id = :uid) AS solved
                FROM challenges c
                WHERE c.event_id = :eid' . ($category !== null ? ' AND c.category = :cat' : '') . '
                ORDER BY c.points ASC, c.id ASC';
        $stmt = $db->prepare($sql);
        $stmt->bindValue('uid', Session::userId() ?? 0, \PDO::PARAM_INT);
        $stmt->bindValue('eid', $eventId, \PDO::PARAM_INT);
        if ($category !== null) {
            $stmt->bindValue('cat', $category);
        }
        $stmt->execute();

        $rows = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => $r['name'],
            'category' => $r['category'],
            'points' => (int) $r['points'],
            'solve_count' => (int) $r['solve_count'],
            'solved' => (bool) $r['solved'],
        ], $stmt->fetchAll());

        return ['data' => $rows];
    }

    // GET /api/challenges/{id}
    public function show(Request $request): array
    {
        $id = $this->intParam($request, 'id', 'Invalid challenge id');

        $stmt = Database::connection()->prepare(
            'SELECT c.id, c.event_id, c.name, c.category, c.points, c.description,
                    (c.file_path IS NOT NULL) AS has_file,
                    EXISTS(SELECT 1 FROM solves s WHERE s.challenge_id = c.id AND s.user_id = :uid) AS solved
             FROM challenges c WHERE c.id = :id'
        );
        $stmt->bindValue('uid', Session::userId() ?? 0, \PDO::PARAM_INT);
        $stmt->bindValue('id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $c = $stmt->fetch();
        if (!$c) {
            Response::json(['error' => 'Challenge not found'], 404);
        }

        return [
            'id' => (int) $c['id'],
            'event_id' => (int) $c['event_id'],
            'name' => $c['name'],
            'category' => $c['category'],
            'points' => (int) $c['points'],
            'description' => $c['description'],
            'has_file' => (bool) $c['has_file'],
            'solved' => (bool) $c['solved'],
        ];
    }

    // POST /api/challenges/{id}/submit   body: {"flag": "flag{...}"}
    public function submit(Request $request): array
    {
        $id = $this->intParam($request, 'id', 'Invalid challenge id');
        $userId = Session::userId();

        $flag = $request->json()['flag'] ?? null;
        if (!is_string($flag) || trim($flag) === '' || strlen($flag) > 256) {
            Response::json(['error' => 'Flag is required (max 256 chars)'], 422);
        }

        $db = Database::connection();
        $stmt = $db->prepare('SELECT flag_hash FROM challenges WHERE id = ?');
        $stmt->execute([$id]);
        $challenge = $stmt->fetch();
        if (!$challenge) {
            Response::json(['error' => 'Challenge not found'], 404);
        }

        $stmt = $db->prepare('SELECT 1 FROM solves WHERE user_id = ? AND challenge_id = ?');
        $stmt->execute([$userId, $id]);
        if ($stmt->fetch()) {
            return ['correct' => true, 'message' => 'Already solved'];
        }

        // rate limit wrong guesses (anti brute force)
        $stmt = $db->prepare('SELECT COUNT(*) FROM submissions WHERE user_id = ? AND challenge_id = ? AND is_correct = 0 AND submitted_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $stmt->execute([$userId, $id]);
        if ((int) $stmt->fetchColumn() >= self::MAX_WRONG_PER_MINUTE) {
            header('Retry-After: 60');
            Response::json(['error' => 'Too many attempts, slow down'], 429);
        }

        $correct = $challenge['flag_hash'] !== ''
            && hash_equals($challenge['flag_hash'], hash('sha256', trim($flag)));

        $db->prepare('INSERT INTO submissions (user_id, challenge_id, is_correct) VALUES (?, ?, ?)')
            ->execute([$userId, $id, $correct ? 1 : 0]);

        if ($correct) {
            $db->prepare('INSERT IGNORE INTO solves (user_id, challenge_id) VALUES (?, ?)')
                ->execute([$userId, $id]);
            return ['correct' => true, 'message' => 'Correct flag!'];
        }

        return ['correct' => false, 'message' => 'Wrong flag'];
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