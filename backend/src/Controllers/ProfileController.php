<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use PDOException;

final class ProfileController
{
    private const CATEGORIES = ['web', 'pwn', 'crypto', 'rev', 'forensics', 'misc'];
    private const NOTIFICATION_KEYS = ['notify_events', 'notify_rank_summary', 'notify_writeups'];
    private const NOTIFICATION_DEFAULTS = ['notify_events' => true, 'notify_rank_summary' => false, 'notify_writeups' => true];
    private const PASSWORD_WINDOW_MINUTES = 15;
    private const MAX_PASSWORD_ATTEMPTS = 5;
    private const PASSWORD_RULE = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/';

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
            'notifications' => $this->notifications($userId),
        ];
    }

    // PATCH /api/profile   body: {username?, email?}
    public function update(Request $request): array
    {
        $userId = Session::userId();
        $data = $request->json();
        $username = $data['username'] ?? null;
        $email = $data['email'] ?? null;

        if ($username === null && $email === null) {
            Response::json(['error' => 'Nothing to update'], 422);
        }

        $errors = [];
        if ($username !== null && (!is_string($username) || !preg_match('/^[A-Za-z0-9_]{1,32}$/', $username))) {
            $errors['username'] = 'Username must consist of letters/numbers/underscore and max length is 32';
        }
        if ($email !== null && (!is_string($email) || strlen($email) > 254 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL))) {
            $errors['email'] = 'Please input valid email';
        }
        if ($errors) {
            Response::json(['error' => implode('. ', $errors), 'fields' => $errors], 422);
        }

        $sets = [];
        $vals = [];
        if ($username !== null) {
            $sets[] = 'username = ?';
            $vals[] = $username;
        }
        if ($email !== null) {
            $sets[] = 'email = ?';
            $vals[] = strtolower(trim($email));
        }
        $vals[] = $userId;

        try {
            Database::connection()->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(['error' => 'Username or email is already taken'], 409);
            }
            throw $e;
        }

        if ($username !== null) {
            $_SESSION['username'] = $username;
        }

        return ['message' => 'Account information updated.'];
    }

    // PATCH /api/profile/password   body: {current_password, new_password, confirm_password}
    public function changePassword(Request $request): array
    {
        $userId = Session::userId();
        $data = $request->json();
        $current = $data['current_password'] ?? null;
        $new = $data['new_password'] ?? null;
        $confirm = $data['confirm_password'] ?? null;

        if (!is_string($current) || !is_string($new) || !is_string($confirm) || $current === '' || $new === '' || $confirm === '') {
            Response::json(['error' => 'All fields must be inputed'], 422);
        }
        if (!preg_match(self::PASSWORD_RULE, $new) || strlen($new) > 72) {
            Response::json(['error' => 'Password at least 8 characters (max 72) and consist of at least 1 letter, 1 number, and 1 special character'], 422);
        }
        if ($new !== $confirm) {
            Response::json(['error' => 'New password and confirmation do not match'], 422);
        }
        if (hash_equals($current, $new)) {
            Response::json(['error' => 'New password must be different from the current one'], 422);
        }

        $db = Database::connection();
        $this->verifyPassword($userId, $current);

        $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        // any pending reset links are no longer wanted after a deliberate change
        $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$userId]);

        session_regenerate_id(true);
        return ['message' => 'Password updated successfully.'];
    }

    // PATCH /api/profile/notifications   body: {notify_events?, notify_rank_summary?, notify_writeups?} (booleans)
    public function updateNotifications(Request $request): array
    {
        $userId = Session::userId();
        $data = $request->json();

        $settings = $this->notifications($userId);
        $changed = false;
        foreach (self::NOTIFICATION_KEYS as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            if (!is_bool($data[$key])) {
                Response::json(['error' => "$key must be true or false"], 422);
            }
            $settings[$key] = $data[$key];
            $changed = true;
        }
        if (!$changed) {
            Response::json(['error' => 'Nothing to update'], 422);
        }

        Database::connection()->prepare(
            'INSERT INTO notification_settings (user_id, notify_events, notify_rank_summary, notify_writeups)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE notify_events = VALUES(notify_events),
                                     notify_rank_summary = VALUES(notify_rank_summary),
                                     notify_writeups = VALUES(notify_writeups)'
        )->execute([
            $userId,
            (int) $settings['notify_events'],
            (int) $settings['notify_rank_summary'],
            (int) $settings['notify_writeups'],
        ]);

        return ['message' => 'Notification preferences saved.', 'notifications' => $settings];
    }

    // DELETE /api/profile   body: {password}
    public function destroy(Request $request): array
    {
        $userId = Session::userId();
        $password = $request->json()['password'] ?? null;
        if (!is_string($password) || $password === '') {
            Response::json(['error' => 'Please enter your password to delete your account'], 422);
        }

        $this->verifyPassword($userId, $password);

        $db = Database::connection();
        // deleting a captain cascades to the whole team, so make them hand it over or disband first
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM teams t JOIN team_members m ON m.team_id = t.id WHERE t.captain_id = ? AND m.user_id <> ?'
        );
        $stmt->execute([$userId, $userId]);
        if ((int) $stmt->fetchColumn() > 0) {
            Response::json(['error' => 'You are captain of a team with other members. Disband the team or have the others leave first.'], 409);
        }

        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $p['path'],
                'domain' => $p['domain'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();

        return ['message' => 'Account deleted.'];
    }

    /** @return array{notify_events: bool, notify_rank_summary: bool, notify_writeups: bool} */
    private function notifications(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT notify_events, notify_rank_summary, notify_writeups FROM notification_settings WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return self::NOTIFICATION_DEFAULTS;
        }
        return array_map(static fn ($v): bool => (bool) $v, $row);
    }

    // checks the current password, with the same brute-force limit as login (shared login_attempts table)
    private function verifyPassword(int $userId, string $password): void
    {
        $db = Database::connection();
        $stmt = $db->prepare('SELECT email, password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $db->prepare(sprintf(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL %d MINUTE)',
            self::PASSWORD_WINDOW_MINUTES
        ));
        $stmt->execute([$user['email'], $ip]);
        if ((int) $stmt->fetchColumn() >= self::MAX_PASSWORD_ATTEMPTS) {
            header('Retry-After: ' . (self::PASSWORD_WINDOW_MINUTES * 60));
            Response::json(['error' => 'Too many failed attempts, please try again later'], 429);
        }

        if (strlen($password) > 1024 || !password_verify($password, $user['password_hash'])) {
            $db->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$user['email'], $ip]);
            Response::json(['error' => 'Current password is incorrect'], 403);
        }
    }
}
