<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class ProfileController
{
    private const CATEGORIES = ['web', 'pwn', 'crypto', 'rev', 'forensics', 'misc'];

    // GET /api/profile
    public function show(Request $request): array
    {
        $userId = Session::userId();
        $db = Database::connection();

        $stmt = $db->prepare('SELECT id, username, email, created_at FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $stmt = $db->prepare(
            'SELECT COALESCE(SUM(c.points), 0) AS score, COUNT(*) AS solved, MAX(s.solved_at) AS last_solve
             FROM solves s JOIN challenges c ON c.id = s.challenge_id
             WHERE s.user_id = ?'
        );
        $stmt->execute([$userId]);
        $me = $stmt->fetch();
        $solved = (int) $me['solved'];

        // overall rank
        $rank = null;
        if ($solved > 0) {
            $stmt = $db->prepare(
                'SELECT COUNT(*) + 1 FROM (
                     SELECT s.user_id, SUM(c.points) AS score, MAX(s.solved_at) AS last_solve
                     FROM solves s JOIN challenges c ON c.id = s.challenge_id
                     GROUP BY s.user_id
                 ) t
                 WHERE t.score > :score
                    OR (t.score = :score2 AND t.last_solve < :last)
                    OR (t.score = :score3 AND t.last_solve = :last2 AND t.user_id < :uid)'
            );
            $stmt->execute([
                'score' => $me['score'], 'score2' => $me['score'], 'score3' => $me['score'],
                'last' => $me['last_solve'], 'last2' => $me['last_solve'], 'uid' => $userId,
            ]);
            $rank = (int) $stmt->fetchColumn();
        }

        $stmt = $db->prepare(
            'SELECT c.category, COUNT(*) AS solved
             FROM solves s JOIN challenges c ON c.id = s.challenge_id
             WHERE s.user_id = ?
             GROUP BY c.category'
        );
        $stmt->execute([$userId]);
        $byCategory = array_fill_keys(self::CATEGORIES, 0);
        foreach ($stmt->fetchAll() as $row) {
            $byCategory[$row['category']] = (int) $row['solved'];
        }

        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'created_at' => $user['created_at'],
            'rank' => $rank,
            'score' => (int) $me['score'],
            'solved' => $solved,
            'solves_by_category' => $byCategory,
        ];
    }
}
