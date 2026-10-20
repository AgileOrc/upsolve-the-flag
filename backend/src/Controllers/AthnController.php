<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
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
            $db = Database::connection();
            $db->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)')
                ->execute([$username, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
        }
        catch (PDOException $e) {
            if ($e->getCode() === '23000') { 
                Response::json(['error' => 'Username atau email sudah terdaftar'], 409);
            }
            throw $e;
        }  

        http_response_code(201);
        return ['id' => (int) $db->lastInsertId(), 'username' => $username, 'email' => strtolower($email)];
    }
}