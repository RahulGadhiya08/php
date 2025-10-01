<?php
session_start();
// Redirect logged-in users to their home dashboard
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    if ($_SESSION["role"] === 'admin') {
        header("location: ../admin/index.php");
    } else {
        header("location: home.php"); // Assuming home.php is the main search page
    }
    exit;
}

// If not logged in, redirect to the login page
header("location: login.php");
exit;
?>