<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Env;

use PDOException;

final class AthnController {
    public function register(Request $request): array {
        $data = $request->json();
        $username = $data['username'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $repassword = $data['repassword'] ?? null;

        $errors = [];

        // validation
        if ($username === null || $email === null || $password === null || $repassword === null) {
            Response::json(['error' => 'All fields must be inputed'], 422);
        }

        if (!preg_match('/^[A-Za-z0-9_]{1,32}$/', $username)) {
            $errors['username'] = 'Username must consist of letters/numbers/underscore and max length is 32';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Please input valid email';
        }

        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
            $errors['password'] = 'Password at least 8 characters and consist of at least 1 letter, 1 number, and 1 special character';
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

    // POST /api/forgot-password
    public function forgotPassword(Request $request): array {
        $email = $request->json()['email'] ?? null;
        if (!is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json(['error' => 'Please input valid email'], 422);
        }
        $email = strtolower($email);

        $conn = Database::connection();
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $userId = $stmt->fetchColumn();

        if ($userId !== false) {
            // delete expired token
            $stmt = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
            $stmt->execute([$userId]);

            $token = bin2hex(random_bytes(32));
            $stmt = $conn->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
            $stmt->execute([$userId, hash('sha256', $token)]);

            $link = rtrim(Env::get('APP_URL', 'http://localhost'), '/') . '/frontend/src/pages/resetPassword.php?token=' . $token;

            // error_log("password reset link for user $userId: $link");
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