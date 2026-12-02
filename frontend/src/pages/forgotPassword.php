<?php

session_start();

if (isset($_SESSION['userID'])) {
    header('Location: dashboardPage.php');
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Forgot Password | Upsolve the Flag</title>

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
                Reset Your Password
            </h1>
            <p class="auth-subtitle">
                We'll send a reset password link to your email
            </p>

            <div id="form-error" class="auth-error" role="alert" hidden></div>
            <div id="form-success" class="auth-success" role="status" hidden></div>

            <form id="forgot-form" method="POST" novalidate>

                <!-- EMAIL -->
                <div class="form-group">
                    <label for="forgot-email">
                        Email
                    </label>
                    <input type="email" id="forgot-email" name="email" placeholder="example@gmail.com" maxlength="254" autocomplete="email" required>
                </div>

                <!-- Button Send -->
                <div class="text-center">
                    <button type="submit" id="forgot-submit" class="btn-submit">
                        Send Email
                    </button>
                </div>

                <!-- Back to login -->
                <p class="terms-text">
                    Remember your password?
                    <a href="loginPage.php">
                        Sign In
                    </a>
                </p>
            </form>
        </div>
    </div>

    <script>
    const API_BASE = 'http://localhost:8000/api';

    const form = document.getElementById('forgot-form');
    const errorBox = document.getElementById('form-error');
    const successBox = document.getElementById('form-success');
    const submitBtn = document.getElementById('forgot-submit');

    function showError(msg) {
      successBox.hidden = true;
      errorBox.textContent = msg;
      errorBox.hidden = false;
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.hidden = true;
      successBox.hidden = true;

      const emailInput = form.elements['email'];
      const email = emailInput.value.trim();
      if (!email || !emailInput.checkValidity()) {
        showError('Please input a valid email');
        return;
      }

      submitBtn.disabled = true;
      submitBtn.textContent = 'Sending...';

      try {
        const res = await fetch(`${API_BASE}/forgot-password`, {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email }),
        });
        const data = await res.json();

        if (res.ok) {
          successBox.textContent = data.message || 'If the email is registered, a reset link has been sent';
          successBox.hidden = false;
          form.reset();
        } else {
          showError(data.error || 'Failed to send reset email');
        }
      } catch {
        showError('Cannot reach the server');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send Email';
      }
    });
    </script>
</body>
</html>
