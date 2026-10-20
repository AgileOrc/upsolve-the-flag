<?php

session_start();

if (isset($_SESSION['userID'])) {
    header('Location: dashboardPage.php');
    exit();
}

$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

$oldUsername = $_SESSION['oldUsername'] ?? '';
unset($_SESSION['oldUsername']);

$oldEmail = $_SESSION['oldEmail'] ?? '';
unset($_SESSION['oldEmail']);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Register | Upsolve the Flag</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel='stylesheet' href='../assets/style.css'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="auth-page">
    <div class="auth-wrapper">
        <!-- LOGO -->
        <a href="landingPage.php" class="auth-brand text-decoration-none">
            <div class="logo-box">
                <i class="bi bi-flag-fill text"></i>
            </div>

            <div class="d-flex flex-column">
                <div class="brand-title">UPSOLVE</div>
                <div class="brand-subtitle">THE FLAG</div>
            </div>
        </a>

        <!-- CARD -->
        <div class="auth-card">
            <h1 class="auth-title">
                Let’s Get Started!
            </h1>
            <p class="auth-subtitle">
                Set up your profile to begin capturing flags.
            </p>

            <!-- ERROR MESSAGE -->
            <div id="form-error" class="auth-error" role="alert" hidden></div>

            <!-- Register Form -->
            <form id="register-form">
                
                <!-- USERNAME -->
                <div class="form-group">
                    <label for="username">
                        Username
                    </label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8') ?>" placeholder="username" pattern="[A-Za-z0-9_]{1,32}" title="Letters, numbers, and underscore only (max 32)" autocomplete="username" required>
                </div>
                
                <!-- EMAIL -->
                <div class="form-group">
                    <label for="regist-email">
                        Email
                    </label>
                    <input type="email" id="regist-email" name="email" value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>" placeholder="user@example.com" maxlength="254" autocomplete="email" required>
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label for="regist-password">
                        Password
                    </label>
                    
                    <input type="password" id="regist-password" name="password" placeholder="********" pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}" title="At least 8 characters, with 1 letter, 1 number, and 1 special character" autocomplete="new-password" required>
                </div>

                <!-- CONFIRM PASSWORD -->
                <div class="form-group">
                    <label for="confirm-password">
                        Confirm Password
                    </label>
                    
                    <input type="password" id="confirm-password" name="repassword" placeholder="********" maxlength="72" autocomplete="new-password" required>
                </div>

                <!-- Button Sign Up -->
                <div class="text-center">
                    <button type="submit" class="btn-submit">
                        Sign Up
                    </button>
                </div>

                <!-- Login -->
                <p class="terms-text">
                    Already have an account?
                    <a href="loginPage.php">
                        Sign In
                    </a>
                </p>
            </form>
        </div>
    </div>

    <script>
    const API_BASE = 'http://localhost:8000/api';

    const form = document.getElementById('register-form');
    const errorBox = document.getElementById('form-error');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.hidden = true;

      const body = Object.fromEntries(new FormData(form));

      try {
        const res = await fetch(`${API_BASE}/register`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body),
        });
        const data = await res.json();

        if (res.ok) {
          window.location.href = 'loginPage.php';
          return;
        }

        const details = Object.values(data.fields ?? {}).join('\n');
        errorBox.textContent = details || data.error || 'Register failed';
      } catch {
        errorBox.textContent = 'Cannot reach the server';
      }
      errorBox.hidden = false;
    });
    </script>
</body>
</html>