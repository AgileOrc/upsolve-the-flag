<?php

session_start();

if (isset($_SESSION['userID'])) {
    header('Location: dashboardPage.php');
    exit();
}

header('Referrer-Policy: no-referrer');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <meta name="referrer" content="no-referrer">
    <title>Reset Password | Upsolve the Flag</title>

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
                Enter your new password below
            </p>

            <div id="form-error" class="auth-error" role="alert" hidden></div>
            <div id="form-success" class="auth-success" role="status" hidden></div>

            <form id="reset-form" method="POST" novalidate>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label for="reset-password">
                        Password
                    </label>
                    <input type="password" id="reset-password" name="password" placeholder="********" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>

                <!-- CONFIRM PASSWORD -->
                <div class="form-group">
                    <label for="reset-repassword">
                        Confirm Password
                    </label>
                    <input type="password" id="reset-repassword" name="repassword" placeholder="********" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>

                <!-- Button Submit -->
                <div class="text-center">
                    <button type="submit" id="reset-submit" class="btn-submit">
                        Submit
                    </button>
                </div>

                <p class="terms-text">
                    Link expired?
                    <a href="forgotPassword.php">
                        Request a new one
                    </a>
                </p>
            </form>
        </div>
    </div>

    <script>
    const API_BASE = 'http://localhost:8000/api';

    const form = document.getElementById('reset-form');
    const errorBox = document.getElementById('form-error');
    const successBox = document.getElementById('form-success');
    const submitBtn = document.getElementById('reset-submit');

    // Read the token once, then remove it from the address bar / history.
    const token = new URLSearchParams(window.location.search).get('token') || '';
    if (token) {
      history.replaceState(null, '', window.location.pathname);
    }

    function showError(msg) {
      successBox.hidden = true;
      errorBox.textContent = msg;
      errorBox.hidden = false;
    }

    function lockForm() {
      for (const el of form.elements) el.disabled = true;
    }

    if (!/^[a-f0-9]{64}$/.test(token)) {
      showError('Invalid or expired reset link. Please request a new one.');
      lockForm();
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.hidden = true;
      successBox.hidden = true;

      const password = form.elements['password'].value;
      const repassword = form.elements['repassword'].value;

      // Same rule as the backend
      if (!/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,72}$/.test(password)) {
        showError('Password must be 8-72 characters and contain at least 1 letter, 1 number, and 1 special character');
        return;
      }
      if (password !== repassword) {
        showError('Password and Confirm Password must be the same');
        return;
      }

      submitBtn.disabled = true;
      submitBtn.textContent = 'Submitting...';

      try {
        const res = await fetch(`${API_BASE}/reset-password`, {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ token, password, repassword }),
        });
        const data = await res.json();

        if (res.ok) {
          form.reset();
          lockForm();
          successBox.textContent = 'Password has been reset. Redirecting to Sign In...';
          successBox.hidden = false;
          setTimeout(() => { window.location.href = 'loginPage.php'; }, 2000);
          return;
        }

        const details = Object.values(data.fields ?? {}).join('\n');
        showError(details || data.error || 'Failed to reset password');
      } catch {
        showError('Cannot reach the server');
      }
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit';
    });
    </script>
</body>
</html>
