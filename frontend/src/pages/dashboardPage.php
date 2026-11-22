<?php

session_start();

// if (!isset($_SESSION['userID'])) {
//     header('Location: loginPage.php');
//     exit();
// }


?>


<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Upsolve the Flag</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel='stylesheet' href='../assets/style.css'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="d-flex flex-column min-vh-100">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom">
            <div class="container">

                <!-- Logo and Brand -->
                <a class="navbar-brand d-flex align-items-center gap-2 text-white text-decoration-none" href="landingPage.php">
                    <div class="logo-box">
                        <i class="bi bi-flag-fill text"></i>
                    </div>

                    <div class="d-flex flex-column">
                        <div class="brand-title">UPSOLVE</div>
                        <div class="brand-subtitle">THE FLAG</div>
                    </div>
                </a>

                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                    <i class="bi bi-list text-white fs-2"></i>
                </button>

                <!-- Menu -->
                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav mx-auto gap-lg-4">
                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-dashboard" href="dashboardPage.php">
                                <i class="bi bi-grid"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-scoreboard active" href="scoreboardPage.php" aria-current="page">
                                <i class="bi bi-graph-up"></i>
                                <span>Scoreboard</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-history" href="submissionHistoryPage.php">
                                <i class="bi bi-clock-history"></i> 
                                <span>Submission History</span>
                            </a>
                        </li>
                    </ul>

                    <!-- Profile -->
                    <div class="sb-profile-wrap position-relative" id="profileDropdownWrap">
                        <button 
                            type="button"
                            class="sb-profile"
                            id="profileTrigger"
                            aria-label="Profile menu"
                            aria-expanded="false"
                            aria-controls="profileDropdownMenu"
                        >
                            <img
                                src="../assets/profile logo.png"
                                alt="Profile"
                                class="sb-profile-icon"
                            >
                        </button>

                        <div class="sb-profile-menu" id="profileDropdownMenu" role="menu" aria-labelledby="profileTrigger" hidden>
                            <a href="profilePage.php" class="sb-profile-item" role="menuitem">
                                <i class="bi bi-gear"></i>
                                <span>My Profile</span>
                            </a>

                            <a href="teamsPage.php" class="sb-profile-item" role="menuitem">
                                <i class="bi bi-people"></i>
                                <span>My Teams</span>
                            </a>

                            <div class="sb-profile-divider"></div>

                            <a href="logoutPage.php" class="sb-profile-item sb-profile-signout" role="menuitem">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Sign Out</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

    <!-- Footer -->
    <footer class="py-2 mt-auto border-top border-secondary border-opacity-25" style="background-color: #1E293B;">
        <div class="container">
            <p class="text-secondary small mb-0">
                &copy; 2026 Upsolve the Flag. All rights reserved.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>