<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class EventsController
{
    private const PER_PAGE = 12;

    public function index(Request $request): array
    {
        $search = $request->query['search'] ?? '';
        $sort = $request->query['sort'] ?? 'popularity';
        $page = $request->query['page'] ?? '1';

        if (!is_string($search) || !is_string($sort) || !is_string($page)) {
            Response::json(['error' => 'Invalid query parameters'], 422);
        }

        $search = trim($search);
        if (mb_strlen($search) > 100) {
            Response::json(['error' => 'Search is too long'], 422);
        }

        $orderBy = match ($sort) {
            'popularity' => 'players_joined DESC, e.starts_at DESC',
            'year'       => 'e.starts_at DESC',
            default      => null,
        };
        if ($orderBy === null) {
            Response::json(['error' => 'sort must be popularity or year'], 422);
        }

        $pageNum = ctype_digit($page) ? max(1, (int) $page) : 1;
        $offset = ($pageNum - 1) * self::PER_PAGE;

        // prevents SQL Injection Attacks (UNION BASED) on search events placeholder
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';

        $db = Database::connection();

        $countStmt = $db->prepare("SELECT COUNT(*) FROM events WHERE name LIKE :search ESCAPE '!'");
        $countStmt->execute(['search' => $like]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT e.id, e.name, e.image, e.starts_at, e.ends_at, e.writeup_url, COUNT(p.user_id) AS players_joined FROM events e LEFT JOIN event_participants p ON p.event_id = e.id WHERE e.name LIKE :search ESCAPE '!' GROUP BY e.id ORDER BY $orderBy LIMIT :limit OFFSET :offset");
        $stmt->bindValue('search', $like);
        $stmt->bindValue('limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $events = array_map(
            static fn (array $e): array => ['players_joined' => (int) $e['players_joined']] + $e,
            $stmt->fetchAll()
        );

        return [
            'data' => $events,
            'page' => $pageNum,
            'per_page' => self::PER_PAGE,
            'total' => $total,
        ];
    }

    // GET /api/events/{id}
    public function show(Request $request): array
    {
        $id = $request->params['id'] ?? '';
        if (!ctype_digit($id)) {
            Response::json(['error' => 'Invalid event id'], 422);
        }

        $stmt = Database::connection()->prepare('SELECT e.id, e.name, e.image, e.starts_at, e.ends_at, e.writeup_url, COUNT(p.user_id) AS players_joined FROM events e LEFT JOIN event_participants p ON p.event_id = e.id WHERE e.id = :id GROUP BY e.id');
        $stmt->execute(['id' => (int) $id]);
        $event = $stmt->fetch();

        if (!$event) {
            Response::json(['error' => 'Event not found'], 404);
        }

        $event['players_joined'] = (int) $event['players_joined'];
        return $event;
    }
}