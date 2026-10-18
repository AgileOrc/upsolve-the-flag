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

            <!-- Login Form -->
            <form id="login-form" action="./actions/doLogin.php" method="POST">
                
                <!-- EMAIL -->
                <div class="form-group">
                    <label for="login-email">
                        Email
                    </label>
                    <input type="email" id="login-email" name="login-email" placeholder="user@example.com" autocomplete="email" required>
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
                    
                    <input type="password" id="login-password" name="login-password" placeholder="********" autocomplete="current-password" required>
                    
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
</body>
</html>