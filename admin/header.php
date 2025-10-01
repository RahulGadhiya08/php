<?php
session_start();
// Rudimentary Admin Authentication Check
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'admin') {
    header("location: ../client/login.php");
    exit;
}
require_once '../config/db.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Airstro</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .sidebar {
            height: 100vh;
            background-color: #343a40;
            padding-top: 20px;
        }
        .sidebar a {
            color: #adb5bd;
            padding: 10px 15px;
            display: block;
            text-decoration: none;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #495057;
            color: #ffffff;
        }
        .content {
            padding: 20px;
        }
    </style>
</head>
<body>
<div class="d-flex">
    <div class="sidebar text-white p-3">
        <h4 class="text-center mb-4 text-warning">Airstro Admin</h4>
        <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Dashboard</a>
        <a href="airlines.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'airlines.php' ? 'active' : ''; ?>">Manage Airlines</a>
        <a href="cities.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cities.php' ? 'active' : ''; ?>">Manage Cities</a>
        <a href="flights.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'flights.php' ? 'active' : ''; ?>">Manage Flights</a>
        <a href="bookings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>">View Bookings</a>
        <a href="issues.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'issues.php' ? 'active' : ''; ?>">Flight Issues</a>
        <a href="logout.php" class="mt-4 btn btn-danger btn-sm btn-block">Logout</a>
    </div>
    <div class="content flex-grow-1">
        ```

### File: `Airstro/admin/footer.php` (For Admin Structure)

```php
        </div>
</div>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>