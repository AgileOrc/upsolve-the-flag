<?php 

declare(strict_types= 1);

session_start();

const API_REGISTER_URL = "http://localhost:8000/api/register";
const PASSWORD_REGEX = "/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/";

function backToRegister(string $message, string $oldEmail = '', string $oldUsername = ''): never {
    $_SESSION['error'] = $message;

    if ($oldEmail !== '') {
        $_SESSION['oldEmail'] = $oldEmail;
    }
    if ($oldUsername !== '') {
        $_SESSION['oldUsername'] = $oldUsername;
    }
    header('Location: ../registerPage.php');
    exit();
}

#CEK REQUEST METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../registerPage.php');
    exit();
}

#CSRF
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    backToRegister('Invalid request. Please try again.');
}

#AMBIL INPUT
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirmPassword'] ?? '';


if (!is_string($username) || !is_string($email) || !is_string($password) || !is_string($confirmPassword)) {
    backToRegister('Invalid input.');
}


$username = trim($username);
$email = strtolower(trim($email));

##VALIDASI INPUT
if ($username === '' || $email === '' || $password === '' || $confirmPassword === '') {
    backToRegister('Email and Password are required.', $email);
}
if (!preg_match('/^[A-Za-z0-9_]{1,32}$/', $username)) {
    backToRegister('Username must consist of letters/numbers/underscore and max length is 32.', $email, $username);
}
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    backToRegister('Invalid email or password', $email);
}
if (strlen($password) > 72 || !preg_match(PASSWORD_REGEX, $password)) {
    backToRegister('Password at least 8 characters and consist of at least 1 letter, 1 number, and 1 special character.', $email, $username);
}
if ($password !== $confirmPassword) {
    backToRegister('Password and Confirm Password must be the same.', $email, $username);
}

#SEND TO BACKEND
$curlHandler = curl_init(API_REGISTER_URL);
curl_setopt_array($curlHandler, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode([
        'username' => $username,
        'email' => $email,
        'password'=> $password,
        'repassword' => $confirmPassword,
    ]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
]);

$body = curl_exec($curlHandler);
$status = (int) curl_getinfo($curlHandler, CURLINFO_HTTP_CODE);

if ($body === false) {
    backToLogin('Cannot reach the server. Please try again later.', $email);
}

$data = json_decode($body, true);

#IF GAGAL
if ($status !== 201 || !is_array($data)) {
    $message = 'Something went wrong. Please try again.';

    if (is_array($data)) {
        if(!empty($data['fields'])) {
            $message = implode(' | ', (array) $data['fields']);
        }
        elseif(!empty($data['error'])) {
            $message = (string) $data['error'];
        }
    }

    backToRegister($message, $email, $username);
}

#IF SUCCESS
#GO TO LOGIN PAGE
unset($_SESSION['oldEmail'], $_SESSION['oldUsername']);

$_SESSION['csrf'] = bin2hex(random_bytes(32));
$_SESSION['success'] = 'Your account has been successfully created. Please sign in.';

header('Location: ../loginPage.php');
exit();

?>