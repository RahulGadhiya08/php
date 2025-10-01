<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="jumbotron">
            <h1 class="display-4">Welcome, Admin!</h1>
            <p class="lead">You have full control over the Airstro Flight Booking System.</p>
            <hr class="my-4">
            <p>Total Flights, Manage Cities, Airlines, and Bookings go here.</p>
            <a class="btn btn-danger btn-lg" href="../logout.php" role="button">Logout</a>
        </div>
    </div>
</body>
</html>