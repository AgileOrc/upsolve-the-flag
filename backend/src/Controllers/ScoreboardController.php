<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class ScoreboardController
{
    private const PER_PAGE = 20;

    // GET /api/scoreboard?page=1
    public function index(Request $request): array
    {
        return $this->build($request, null);
    }

    // GET /api/events/{id}/scoreboard?page=1
    public function event(Request $request): array
    {
        $id = $request->params['id'] ?? '';
        if (!ctype_digit($id)) {
            Response::json(['error' => 'Invalid event id'], 422);
        }

        $stmt = Database::connection()->prepare('SELECT id, name FROM events WHERE id = ?');
        $stmt->execute([(int) $id]);
        $event = $stmt->fetch();
        if (!$event) {
            Response::json(['error' => 'Event not found'], 404);
        }

        return ['event' => ['id' => (int) $event['id'], 'name' => $event['name']]] + $this->build($request, (int) $id);
    }

    private function build(Request $request, ?int $eventId): array
    {
        $page = $request->query['page'] ?? '1';
        if (!is_string($page)) {
            Response::json(['error' => 'Invalid query parameters'], 422);
        }
        $pageNum = ctype_digit($page) ? max(1, (int) $page) : 1;
        $offset = ($pageNum - 1) * self::PER_PAGE;

        $db = Database::connection();

        $filter = $eventId === null ? '' : 'WHERE c.event_id = :event_id';
        $bind = $eventId === null ? [] : ['event_id' => $eventId];

        $countStmt = $db->prepare("SELECT COUNT(DISTINCT s.user_id) FROM solves s JOIN challenges c ON c.id = s.challenge_id $filter");
        $countStmt->execute($bind);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare(
            "SELECT u.id, u.username, SUM(c.points) AS score, COUNT(*) AS solved, MAX(s.solved_at) AS last_solve
             FROM solves s
             JOIN challenges c ON c.id = s.challenge_id
             JOIN users u ON u.id = s.user_id
             $filter
             GROUP BY u.id, u.username
             ORDER BY score DESC, last_solve ASC, u.id ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($bind as $k => $v) {
            $stmt->bindValue($k, $v, \PDO::PARAM_INT);
        }
        $stmt->bindValue('limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $rank = $offset;
        $rows = array_map(static function (array $r) use (&$rank): array {
            return [
                'rank' => ++$rank,
                'user_id' => (int) $r['id'],
                'username' => $r['username'],
                'score' => (int) $r['score'],
                'solved' => (int) $r['solved'],
                'last_solve' => $r['last_solve'],
            ];
        }, $stmt->fetchAll());

        return [
            'data' => $rows,
            'page' => $pageNum,
            'per_page' => self::PER_PAGE,
            'total' => $total,
        ];
    }
}