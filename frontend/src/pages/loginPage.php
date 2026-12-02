<?php

session_start();

if (isset($_SESSION['userID'])) {
    header('Location: dashboardPage.php');
    exit();
}

$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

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
    <title>Login | Upsolve the Flag</title>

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
                Good to See You Again!
            </h1>
            <p class="auth-subtitle">
                Ready to solve more challenges today?
            </p>

            <!-- ERROR MESSAGE -->
            <?php if ($error !== ''): ?>
                <div class='auth-error' role="alert">
                    <i class='bi bi-exclamation-triangle-fill me-1'></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="auth-success" role="status">
                    <i class="bi bi-check-circle-full me-1"></i>
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <div id="form-error" class="auth-error" role="alert" hidden></div>

            <form id="login-form" method="POST">

                <!-- EMAIL -->
                <div class="form-group">
                    <label for="login-email">
                        Email
                    </label>
                    <input type="email" id="login-email" name="email" value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>" placeholder="user@example.com" maxlength="254" autocomplete="email" required>
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <div class="label-row">
                        <label for="login-password">
                            Password
                        </label>

                        <a href="forgotPassword.php" class="forgot-link">
                            Forgot Password?
                        </a>
                    </div>

                    <input type="password" id="login-password" name="password" placeholder="********" autocomplete="current-password" required>

                </div>

                <!-- REMEMBER ME -->
                <div class="form-options">
                    <input type="checkbox" id="remember-me" name="remember-me" class="remember-me" />

                    <label for="remember-me">
                        Remember me
                    </label>
                </div>

                <!-- Button Sign In -->
                <div class="text-center">
                    <button type="submit" class="btn-submit">
                        Sign In
                    </button>
                </div>

                <!-- Register -->
                <p class="terms-text">
                    Don't have an account?
                    <a href="registerPage.php">
                        Sign Up
                    </a>
                </p>
            </form>
        </div>
    </div>

    <script>
    const API_BASE = 'http://localhost:8000/api';

    const form = document.getElementById('login-form');
    const errorBox = document.getElementById('form-error');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.hidden = true;

      const body = {
        email: form.elements['email'].value,
        password: form.elements['password'].value,
        remember: form.elements['remember-me'].checked,
      };

      try {
        const res = await fetch(`${API_BASE}/login`, {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body),
        });
        const data = await res.json();

        if (res.ok) {
          window.location.href = 'dashboardPage.php';
          return;
        }
        errorBox.textContent = data.error || 'Login failed';
      } catch {
        errorBox.textContent = 'Cannot reach the server';
      }
      errorBox.hidden = false;
    });
    </script>
</body>
</html>