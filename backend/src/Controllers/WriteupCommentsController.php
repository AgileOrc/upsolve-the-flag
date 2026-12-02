<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class WriteupCommentsController
{
    private const BODY_MAX = 1000;
    private const MAX_PER_MINUTE = 10;
    private const MAX_LOADED = 500;

    // GET /api/writeups/{id}/comments  -> top-level comments (oldest first), each with replies[]
    public function index(Request $request): array
    {
        $writeupId = $this->intParam($request, 'id', 'Invalid write-up id');
        $this->requireWriteup($writeupId);
        $viewerId = Session::userId();

        $stmt = Database::connection()->prepare(
            'SELECT wc.id, wc.parent_id, wc.user_id, wc.body, wc.created_at, u.username AS author
             FROM writeup_comments wc JOIN users u ON u.id = wc.user_id
             WHERE wc.writeup_id = :wid
             ORDER BY wc.created_at ASC, wc.id ASC
             LIMIT :lim'
        );
        $stmt->bindValue('wid', $writeupId, \PDO::PARAM_INT);
        $stmt->bindValue('lim', self::MAX_LOADED, \PDO::PARAM_INT);
        $stmt->execute();

        $top = [];
        $replies = [];
        foreach ($stmt->fetchAll() as $r) {
            $item = [
                'id' => (int) $r['id'],
                'author' => $r['author'],
                'body' => $r['body'],
                'created_at' => $r['created_at'],
                'is_mine' => $viewerId !== null && (int) $r['user_id'] === $viewerId,
            ];
            if ($r['parent_id'] === null) {
                $top[(int) $r['id']] = $item + ['replies' => []];
            } else {
                $replies[(int) $r['parent_id']][] = $item;
            }
        }
        foreach ($replies as $parentId => $list) {
            if (isset($top[$parentId])) {
                $top[$parentId]['replies'] = $list;
            }
        }

        return ['data' => array_values($top), 'total' => count($top) + array_sum(array_map('count', $replies))];
    }

    // POST /api/writeups/{id}/comments   body: {body, parent_id?}
    public function store(Request $request): array
    {
        $writeupId = $this->intParam($request, 'id', 'Invalid write-up id');
        $userId = Session::userId();
        $this->requireWriteup($writeupId);

        $json = $request->json();
        $text = $json['body'] ?? null;
        if (!is_string($text) || trim($text) === '' || mb_strlen($text) > self::BODY_MAX) {
            Response::json(['error' => 'Comment is required (max ' . self::BODY_MAX . ' chars)'], 422);
        }
        $text = trim($text);

        $db = Database::connection();

        $parentId = $json['parent_id'] ?? null;
        if ($parentId !== null) {
            if (!is_int($parentId) || $parentId < 1) {
                Response::json(['error' => 'Invalid parent_id'], 422);
            }
            $stmt = $db->prepare('SELECT parent_id FROM writeup_comments WHERE id = ? AND writeup_id = ?');
            $stmt->execute([$parentId, $writeupId]);
            $parent = $stmt->fetch();
            if (!$parent) {
                Response::json(['error' => 'Parent comment not found'], 404);
            }
            // only one level of nesting: replying to a reply attaches to the original comment
            if ($parent['parent_id'] !== null) {
                $parentId = (int) $parent['parent_id'];
            }
        }

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM writeup_comments WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)'
        );
        $stmt->execute([$userId]);
        if ((int) $stmt->fetchColumn() >= self::MAX_PER_MINUTE) {
            header('Retry-After: 60');
            Response::json(['error' => 'Too many comments, slow down'], 429);
        }

        $db->prepare('INSERT INTO writeup_comments (writeup_id, user_id, parent_id, body) VALUES (?, ?, ?, ?)')
            ->execute([$writeupId, $userId, $parentId, $text]);
        $id = (int) $db->lastInsertId();

        $stmt = $db->prepare(
            'SELECT wc.created_at, u.username FROM writeup_comments wc JOIN users u ON u.id = wc.user_id WHERE wc.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        http_response_code(201);
        return [
            'id' => $id,
            'parent_id' => $parentId,
            'author' => $row['username'],
            'body' => $text,
            'created_at' => $row['created_at'],
            'is_mine' => true,
        ];
    }

    // DELETE /api/comments/{id}   (author only; replies are removed with it)
    public function destroy(Request $request): array
    {
        $id = $this->intParam($request, 'id', 'Invalid comment id');
        $userId = Session::userId();

        $db = Database::connection();
        $stmt = $db->prepare('SELECT user_id FROM writeup_comments WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::json(['error' => 'Comment not found'], 404);
        }
        if ((int) $row['user_id'] !== $userId) {
            Response::json(['error' => 'Forbidden'], 403);
        }

        $db->prepare('DELETE FROM writeup_comments WHERE id = ?')->execute([$id]);
        return ['deleted' => true];
    }

    private function requireWriteup(int $id): void
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM writeups WHERE id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            Response::json(['error' => 'Write-up not found'], 404);
        }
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