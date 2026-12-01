<?php

session_start();

// logout only via POST + CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !is_string($_POST['csrf'] ?? null)
    || empty($_SESSION['csrf'])
    || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    header('Location: dashboardPage.php');
    exit();
}

// empty session data
$_SESSION = [];
session_unset();

// set cookie token into expired
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?: 'Lax',
    ]);
}

session_destroy();

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Location: loginPage.php');
exit();
