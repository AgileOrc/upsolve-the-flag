<?php 

declare(strict_types= 1);

session_start();

const API_LOGIN_URL = "http://localhost:8000/api/login";
const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 60;

function backToLogin(string $message, string $oldEmail = ''): never {
    $_SESSION['error'] = $message;

    if ($oldEmail !== '') {
        $_SESSION['oldEmail'] = $oldEmail;
    }
    header('Location: ../loginPage.php');
    exit();
}

#CEK REQUEST METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../loginPage.php');
    exit();
}

#CSRF
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    backToLogin('Invalid request. Please try again.');
}

#LOCK KALO TERLALU BANYAK ATTEMPT LOGIN
if (($_SESSION['lockUntil'] ?? 0) > time()) {
    $wait = $_SESSION['lockUntil'] - time();
    backToLogin('Too many attempts. Try again in {$wait} seconds.');
}

#VALIDASI INPUT
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!is_string($email) || !is_string($password)) {
    backToLogin('Invalid input.');
}
$email = strtolower(trim($email));

if ($email === '' || $password === '') {
    backToLogin('Email and Password are required.', $email);
}
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    backToLogin('Invalid email or password', $email);
}

#SEND TO BACKEND
$curlHandler = curl_init(API_LOGIN_URL);
curl_setopt_array($curlHandler, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['email' => $email,'password'=> $password]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
]);

$body = curl_exec($curlHandler);
$status = (int) curl_getinfo($curlHandler, CURLINFO_HTTP_CODE);
curl_close($curlHandler);

if ($body === false) {
    backToLogin('Cannot reach the server. Please try again later.', $email);
}

$data = json_decode($body, true);

#IF GAGAL
if ($status !== 200 || !is_array($data)) {
    if ($status === 401 || $status === 422) {
        $_SESSION['attempts'] = ($_SESSION['attempts'] ?? 0) + 1;

        if ($_SESSION['attempts'] >= MAX_ATTEMPTS){
            $_SESSION['lockUntil'] = time() + LOCK_SECONDS;
            $_SESSION['attempts'] = 0;
        }
    }

    $message = 'Something went wrong. Please try again.';

    if (is_array($data)) {
        if(!empty($data['field'])) {
            $message = implode(' | ', (array) $data['field']);
        }
        elseif(!empty($data['error'])) {
            $message = (string) $data['error'];
        }
    }

    backToLogin($message, $email);
}

#IF SUCCESS
session_regenerate_id(true);
unset($_SESSION['attempts'], $_SESSION['lockUntil'], $_SESSION['oldEmail']);

$_SESSION['csrf'] = bin2hex(random_bytes(32));
$_SESSION['userID'] = (int) $data['id'];
$_SESSION['username'] = (string) $data['username'];

header('Location: ../dashboardPage.php');
exit();

?>