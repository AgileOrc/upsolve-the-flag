<?php

session_start();
if (!isset($_SESSION['userID'])) { header('Location: loginPage.php'); exit(); }
echo 'Welcome, ' . htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');

?>