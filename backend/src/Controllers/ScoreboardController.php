<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

final class ScoreboardController
{
    private const PER_PAGE = 20;
    private const CHART_TOP = 10;
    private const OVERALL_MONTHS = 12;
    private const MAX_EVENT_DAYS = 60;

    // one row per (team, challenge): a challenge solved by several members counts once,
    // at the time the team first solved it (same rule as TeamsController)
    private const TEAM_SOLVES_SQL =
        'SELECT tm.team_id, s.challenge_id, MIN(s.solved_at) AS solved_at
         FROM team_members tm
         JOIN solves s ON s.user_id = tm.user_id
         GROUP BY tm.team_id, s.challenge_id';

    // GET /api/scoreboard?page=1   (overall: individual players)
    public function index(Request $request): array
    {
        return ['mode' => 'players'] + $this->build($request, null, false) + ['chart' => $this->chart(null, null, false)];
    }

    // GET /api/events/{id}/scoreboard?page=1   (per event: teams)
    public function event(Request $request): array
    {
        $id = $request->params['id'] ?? '';
        if (!ctype_digit($id)) {
            Response::json(['error' => 'Invalid event id'], 422);
        }

        $stmt = Database::connection()->prepare(
            'SELECT e.id, e.name, e.image, e.starts_at, e.ends_at, e.writeup_url,
                    (SELECT COUNT(*) FROM challenges c WHERE c.event_id = e.id) AS challenges,
                    (SELECT COUNT(*) FROM event_participants p WHERE p.event_id = e.id) AS participants
             FROM events e WHERE e.id = ?'
        );
        $stmt->execute([(int) $id]);
        $event = $stmt->fetch();
        if (!$event) {
            Response::json(['error' => 'Event not found'], 404);
        }

        $board = $this->build($request, (int) $event['id'], true);

        return [
            'mode' => 'teams',
            'event' => [
                'id' => (int) $event['id'],
                'name' => $event['name'],
                'image' => $event['image'],
                'starts_at' => $event['starts_at'],
                'ends_at' => $event['ends_at'],
                'writeup_url' => $event['writeup_url'],
                'status' => $this->status($event['starts_at'], $event['ends_at']),
                'challenges' => (int) $event['challenges'],
                // users who joined, or at least everyone who solved something
                'participants' => (int) $event['participants'],
                // teams that scored in this event
                'teams' => $board['total'],
            ],
        ] + $board + ['chart' => $this->chart((int) $event['id'], $event, true)];
    }

    private function build(Request $request, ?int $eventId, bool $teams): array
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

        $countSql = $teams
            ? 'SELECT COUNT(DISTINCT ts.team_id) FROM (' . self::TEAM_SOLVES_SQL . ") ts JOIN challenges c ON c.id = ts.challenge_id $filter"
            : "SELECT COUNT(DISTINCT s.user_id) FROM solves s JOIN challenges c ON c.id = s.challenge_id $filter";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bind);
        $total = (int) $countStmt->fetchColumn();

        $rows = $teams
            ? $this->teamRanking($eventId, self::PER_PAGE, $offset)
            : $this->ranking($eventId, self::PER_PAGE, $offset);

        return [
            'data' => $rows,
            'page' => $pageNum,
            'per_page' => self::PER_PAGE,
            'total' => $total,
        ];
    }

    private function ranking(?int $eventId, int $limit, int $offset): array
    {
        $filter = $eventId === null ? '' : 'WHERE c.event_id = :event_id';

        $stmt = Database::connection()->prepare(
            "SELECT u.id, u.username, SUM(c.points) AS score, COUNT(*) AS solved, MAX(s.solved_at) AS last_solve
             FROM solves s
             JOIN challenges c ON c.id = s.challenge_id
             JOIN users u ON u.id = s.user_id
             $filter
             GROUP BY u.id, u.username
             ORDER BY score DESC, last_solve ASC, u.id ASC
             LIMIT :limit OFFSET :offset"
        );
        if ($eventId !== null) {
            $stmt->bindValue('event_id', $eventId, \PDO::PARAM_INT);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $rank = $offset;
        return array_map(static function (array $r) use (&$rank): array {
            return [
                'rank' => ++$rank,
                'user_id' => (int) $r['id'],
                'username' => $r['username'],
                'score' => (int) $r['score'],
                'solved' => (int) $r['solved'],
                'last_solve' => $r['last_solve'],
            ];
        }, $stmt->fetchAll());
    }

    private function teamRanking(?int $eventId, int $limit, int $offset): array
    {
        $filter = $eventId === null ? '' : 'WHERE c.event_id = :event_id';

        $stmt = Database::connection()->prepare(
            'SELECT t.id, t.name, SUM(c.points) AS score, COUNT(*) AS solved, MAX(ts.solved_at) AS last_solve
             FROM (' . self::TEAM_SOLVES_SQL . ") ts
             JOIN challenges c ON c.id = ts.challenge_id
             JOIN teams t ON t.id = ts.team_id
             $filter
             GROUP BY t.id, t.name
             ORDER BY score DESC, last_solve ASC, t.id ASC
             LIMIT :limit OFFSET :offset"
        );
        if ($eventId !== null) {
            $stmt->bindValue('event_id', $eventId, \PDO::PARAM_INT);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $rank = $offset;
        return array_map(static function (array $r) use (&$rank): array {
            return [
                'rank' => ++$rank,
                'team_id' => (int) $r['id'],
                'name' => $r['name'],
                'score' => (int) $r['score'],
                'solved' => (int) $r['solved'],
                'last_solve' => $r['last_solve'],
            ];
        }, $stmt->fetchAll());
    }

    private function chart(?int $eventId, ?array $event, bool $teams): array
    {
        $top = $teams
            ? $this->teamRanking($eventId, self::CHART_TOP, 0)
            : $this->ranking($eventId, self::CHART_TOP, 0);
        if (!$top) {
            return ['labels' => [], 'series' => []];
        }

        $idKey = $teams ? 'team_id' : 'user_id';
        $ids = array_column($top, $idKey);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = $teams
            ? 'SELECT ts.team_id AS owner_id, c.points, ts.solved_at
               FROM (' . self::TEAM_SOLVES_SQL . ") ts JOIN challenges c ON c.id = ts.challenge_id
               WHERE ts.team_id IN ($in)"
            : "SELECT s.user_id AS owner_id, c.points, s.solved_at
               FROM solves s JOIN challenges c ON c.id = s.challenge_id
               WHERE s.user_id IN ($in)";
        $sql .= ($eventId === null ? '' : ' AND c.event_id = ?') . ' ORDER BY solved_at ASC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($eventId === null ? $ids : [...$ids, $eventId]);
        $solves = $stmt->fetchAll();

        $firstSolve = new DateTimeImmutable($solves[0]['solved_at']);
        $lastSolve = new DateTimeImmutable(end($solves)['solved_at']);

        if ($eventId === null) {
            $end = (new DateTimeImmutable('first day of this month'))->setTime(0, 0);
            $start = max($firstSolve->modify('first day of this month')->setTime(0, 0), $end->modify('-' . (self::OVERALL_MONTHS - 1) . ' months'));
            $step = new DateInterval('P1M');
            $keyFormat = 'Y-m';
            $labelFormat = 'M Y';
        } else {
            $start = ($event['starts_at'] ? new DateTimeImmutable($event['starts_at']) : $firstSolve)->setTime(0, 0);
            $end = ($event['ends_at'] ? new DateTimeImmutable($event['ends_at']) : $lastSolve)->setTime(0, 0);
            $end = min($end, $start->modify('+' . (self::MAX_EVENT_DAYS - 1) . ' days'));
            $step = new DateInterval('P1D');
            $keyFormat = 'Y-m-d';
            $labelFormat = 'j M';
        }

        $buckets = [];
        $labels = [];
        foreach (new DatePeriod($start, $step, $end->modify('+1 second')) as $d) {
            $buckets[] = $d->format($keyFormat);
            $labels[] = $d->format($labelFormat);
        }

        $gain = [];
        foreach ($solves as $s) {
            $key = (new DateTimeImmutable($s['solved_at']))->format($keyFormat);
            if ($key < $buckets[0]) {
                $key = $buckets[0];
            } elseif ($key > end($buckets)) {
                $key = end($buckets);
            }
            $gain[(int) $s['owner_id']][$key] = ($gain[(int) $s['owner_id']][$key] ?? 0) + (int) $s['points'];
        }

        $series = [];
        foreach ($top as $row) {
            $running = 0;
            $history = [];
            foreach ($buckets as $key) {
                $running += $gain[$row[$idKey]][$key] ?? 0;
                $history[] = $running;
            }
            $series[] = $teams
                ? ['team_id' => $row['team_id'], 'name' => $row['name'], 'history' => $history]
                : ['user_id' => $row['user_id'], 'username' => $row['username'], 'history' => $history];
        }

        return ['labels' => $labels, 'series' => $series];
    }

    private function status(?string $startsAt, ?string $endsAt): string
    {
        $now = new DateTimeImmutable();
        if ($startsAt !== null && $now < new DateTimeImmutable($startsAt)) {
            return 'upcoming';
        }
        if ($endsAt === null || $now <= new DateTimeImmutable($endsAt)) {
            return 'live';
        }
        return 'finished';
    }
}
