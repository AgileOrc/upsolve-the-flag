<?php

session_start();

if (!isset($_SESSION['userID'])) {
    header('Location: loginPage.php');
    exit();
}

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
    <?php $activePage = 'dashboard'; require __DIR__ . '/../components/navBar.php'; ?>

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