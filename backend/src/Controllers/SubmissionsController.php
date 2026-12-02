<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class SubmissionsController
{
    private const DIFFICULTY_SQL =
        "CASE WHEN c.points <= 150 THEN 'easy' WHEN c.points <= 300 THEN 'medium' ELSE 'hard' END";
    private const LEVELS = ['easy', 'medium', 'hard'];

    // GET /api/submissions?status=all|solved|wrong&limit=20&offset=0
    public function index(Request $request): array
    {
        $userId = Session::userId();
        $db = Database::connection();

        $status = $request->query['status'] ?? 'all';
        if (!is_string($status) || !in_array($status, ['all', 'solved', 'wrong'], true)) {
            Response::json(['error' => 'Invalid status'], 422);
        }
        $limit = $this->intQuery($request, 'limit', 20, 1, 100);
        $offset = $this->intQuery($request, 'offset', 0, 0, 100000);

        $where = 's.user_id = :uid';
        if ($status === 'solved') {
            $where .= ' AND s.is_correct = 1';
        } elseif ($status === 'wrong') {
            $where .= ' AND s.is_correct = 0';
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM submissions s WHERE $where");
        $stmt->bindValue('uid', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            "SELECT s.id, s.challenge_id, c.name AS challenge_name, e.name AS event_name,
                    c.category, c.points, s.is_correct, s.submitted_at
             FROM submissions s
             JOIN challenges c ON c.id = s.challenge_id
             JOIN events e ON e.id = c.event_id
             WHERE $where
             ORDER BY s.submitted_at DESC, s.id DESC
             LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue('uid', $userId, \PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $rows = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'challenge_id' => (int) $r['challenge_id'],
            'challenge_name' => $r['challenge_name'],
            'event_name' => $r['event_name'],
            'category' => $r['category'],
            'is_correct' => (bool) $r['is_correct'],
            'points' => (bool) $r['is_correct'] ? (int) $r['points'] : 0,
            'submitted_at' => $r['submitted_at'],
        ], $stmt->fetchAll());

        return [
            'stats' => $this->stats($db, $userId),
            'data' => $rows,
            'pagination' => ['total' => $total, 'limit' => $limit, 'offset' => $offset],
        ];
    }

    private function stats(\PDO $db, int $userId): array
    {
        $diff = self::DIFFICULTY_SQL;

        $totals = array_fill_keys(self::LEVELS, 0);
        foreach ($db->query("SELECT $diff AS d, COUNT(*) AS n FROM challenges c GROUP BY d")->fetchAll() as $r) {
            $totals[$r['d']] = (int) $r['n'];
        }

        // solved count per user per difficulty (used for the "Beats x%" figure)
        $perUser = [];
        $rows = $db->query(
            "SELECT s.user_id, $diff AS d, COUNT(*) AS n
             FROM solves s JOIN challenges c ON c.id = s.challenge_id
             GROUP BY s.user_id, d"
        )->fetchAll();
        foreach ($rows as $r) {
            $perUser[(int) $r['user_id']][$r['d']] = (int) $r['n'];
        }

        $users = max(1, (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn());

        $byDifficulty = [];
        $totalSolved = 0;
        foreach (self::LEVELS as $lvl) {
            $mine = $perUser[$userId][$lvl] ?? 0;
            $totalSolved += $mine;
            $atOrAbove = $mine === 0
                ? $users
                : count(array_filter($perUser, static fn (array $c): bool => ($c[$lvl] ?? 0) >= $mine));
            $byDifficulty[$lvl] = [
                'solved' => $mine,
                'total' => $totals[$lvl],
                'beats_percent' => round(($users - $atOrAbove) / $users * 100, 1),
            ];
        }

        return ['total_solved' => $totalSolved, 'by_difficulty' => $byDifficulty];
    }

    private function intQuery(Request $request, string $key, int $default, int $min, int $max): int
    {
        $v = $request->query[$key] ?? null;
        if ($v === null) {
            return $default;
        }
        if (!is_string($v) || !ctype_digit($v)) {
            Response::json(['error' => "Invalid $key"], 422);
        }
        return max($min, min($max, (int) $v));
    }
}