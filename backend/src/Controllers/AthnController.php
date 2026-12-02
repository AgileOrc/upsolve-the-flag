<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Env;
use App\Core\Mailer;

use PDOException;

final class AthnController {
    private const LOGIN_WINDOW_MINUTES = 15;
    private const MAX_LOGIN_ATTEMPTS = 5;
    // valid bcrypt hash of a random string; used so unknown emails cost the same time as known ones
    private const DUMMY_HASH = '$2y$10$fqKiHnjRrapM647YUrCxRuv6up4BVEHATLsBThpIkUagF5wNUV6we';
    public function register(Request $request): array {
        $data = $request->json();
        $username = $data['username'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $repassword = $data['repassword'] ?? null;

        $errors = [];

        // validation
        if (!is_string($username) || !is_string($email) || !is_string($password) || !is_string($repassword)
            || $username === '' || $email === '' || $password === '' || $repassword === '') {
            Response::json(['error' => 'All fields must be inputed'], 422);
        }

        if (!preg_match('/^[A-Za-z0-9_]{1,32}$/', $username)) {
            $errors['username'] = 'Username must consist of letters/numbers/underscore and max length is 32';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Please input valid email';
        }

        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password) || strlen($password) > 72) {
            $errors['password'] = 'Password at least 8 characters (max 72) and consist of at least 1 letter, 1 number, and 1 special character';
        }

        if ($password !== $repassword) {
            $errors['repassword'] = 'Password and Confirm Password must be the same';
        }

        if ($errors) {
            Response::json(['error' => 'Validation failed', 'fields' => $errors], 422);
        }

        try {
            $conn = Database::connection();
            $conn->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)')
                ->execute([$username, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
        }
        catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(['error' => 'Username atau email sudah terdaftar'], 409);
            }
            throw $e;
        }

        http_response_code(201);
        return ['id' => (int) $conn->lastInsertId(), 'username' => $username, 'email' => strtolower($email)];
    }

      // POST /api/login
    public function login(Request $request): array {
        $data = $request->json();
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if (!is_string($email) || !is_string($password) || trim($email) === '' || $password === '') {
            Response::json(['error' => 'All fields must be inputed'], 422);
        }

        $email = strtolower(trim($email));
        $invalid = ['error' => 'Invalid email or password'];

        if (strlen($email) > 254 || strlen($password) > 1024) {
            Response::json($invalid, 401);
        }

        $conn = Database::connection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $stmt = $conn->prepare(sprintf(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL %d MINUTE)',
            self::LOGIN_WINDOW_MINUTES
        ));
        $stmt->execute([$email, $ip]);
        if ((int) $stmt->fetchColumn() >= self::MAX_LOGIN_ATTEMPTS) {
            header('Retry-After: ' . (self::LOGIN_WINDOW_MINUTES * 60));
            Response::json(['error' => 'Too many failed attempts, please try again later'], 429);
        }

        $stmt = $conn->prepare('SELECT id, username, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // always run password_verify so response time doesnt reveal whether the email exists
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);

        if (!$user || !$valid) {
            $conn->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
            $conn->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
            Response::json($invalid, 401);
        }

        $conn->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$email, $ip]);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }

        $this->startSession();
        session_regenerate_id(true); // prevents session fixation
        $_SESSION['userID'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];

        return ['id' => (int) $user['id'], 'username' => $user['username']];
    }

       // POST /api/logout
    public function logout(Request $request): array {
        $this->startSession();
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

        return ['message' => 'Logged out'];
    }

    private function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    // POST /api/forgot-password
    public function forgotPassword(Request $request): array {
        $email = $request->json()['email'] ?? null;
        if (!is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json(['error' => 'Please input valid email'], 422);
        }
        $email = strtolower($email);

        $conn = Database::connection();
        $stmt = $conn->prepare('SELECT id, username FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user !== false) {
            $userId = $user['id'];

            // delete expired token
            $stmt = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
            $stmt->execute([$userId]);

            $token = bin2hex(random_bytes(32));
            $stmt = $conn->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
            $stmt->execute([$userId, hash('sha256', $token)]);

            $link = rtrim(Env::get('APP_URL', 'http://localhost'), '/') . '/frontend/src/pages/resetPassword.php?token=' . $token;

            $safeName = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
            $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');

            $html = <<<HTML
                <p>Hi {$safeName},</p>
                <p>We received a request to reset your Upsolve the Flag password.
                Click the link below to choose a new one. This link expires in 30 minutes and can only be used once.</p>
                <p><a href="{$safeLink}">Reset my password</a></p>
                <p>If you didn't request this, you can safely ignore this email.</p>
                HTML;
            $text = "Hi {$user['username']},\n\n"
                . "Reset your Upsolve the Flag password using this link (expires in 30 minutes, single use):\n"
                . "$link\n\n"
                . "If you didn't request this, you can ignore this email.";

            // Failure is only logged: the response stays identical so it can't reveal whether the email exists.
            Mailer::send($email, 'Reset your Upsolve the Flag password', $html, $text);
        }

        return ['message' => 'If the email is registered, a reset link has been sent'];
    }

    // POST /api/reset-password
    public function resetPassword(Request $request): array {
        $data = $request->json();
        $token = $data['token'] ?? null;
        $password = $data['password'] ?? null;
        $repassword = $data['repassword'] ?? null;

        if (!is_string($token) || !is_string($password) || !is_string($repassword)) {
            Response::json(['error' => 'All fields must be inputed'], 422);
        }

        $errors = [];
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password) || strlen($password) > 72) {
            $errors['password'] = 'Password at least 8 characters (max 72) and consist of at least 1 letter, 1 number, and 1 special character';
        }
        if ($password !== $repassword) {
            $errors['repassword'] = 'Password and Confirm Password must be the same';
        }
        if ($errors) {
            Response::json(['error' => 'Validation failed', 'fields' => $errors], 422);
        }

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            Response::json(['error' => 'Invalid or expired token'], 400);
        }

        $conn = Database::connection();
        $conn->beginTransaction();

        $stmt = $conn->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE');
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();

        if (!$row) {
            $conn->rollBack();
            Response::json(['error' => 'Invalid or expired token'], 400);
        }

        $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
        $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')
            ->execute([$row['id']]);
        $conn->commit();

        return ['message' => 'Password has been reset'];
    }
}