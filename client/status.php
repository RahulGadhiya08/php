<?php
session_start();
require_once '../config/db.php';

$flight_status = null;
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty(trim($_POST['flight_number']))) {
    $flight_number = trim($_POST['flight_number']);
    
    $sql = "SELECT 
                f.status, f.departure_datetime, f.arrival_datetime,
                D.city_name AS dep_city, A.city_name AS arr_city,
                a.name AS airline_name
            FROM flights f
            JOIN cities D ON f.departure_city_id = D.city_id
            JOIN cities A ON f.arrival_city_id = A.city_id
            JOIN airlines a ON f.airline_id = a.airline_id
            WHERE f.flight_number = ?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $flight_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $flight_status = $result->fetch_assoc();
    $stmt->close();
    
    if (!$flight_status) {
        $error_message = "Flight number **{$flight_number}** not found.";
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Check Flight Status</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-5">
        <h2 class="mb-4 text-center">Check Live Flight Status</h2>

        <div class="card p-4 mx-auto" style="max-width: 500px;">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-group">
                    <label for="flight_number">Enter Flight Number (e.g., AS101)</label>
                    <input type="text" class="form-control" id="flight_number" name="flight_number" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Check Status</button>
            </form>
        </div>

        <?php if ($flight_status): ?>
        <div class="card mt-4 mx-auto" style="max-width: 500px;">
            <div class="card-header bg-dark text-white">Status for **<?php echo $flight_number; ?>**</div>
            <div class="card-body">
                <p><strong>Airline:</strong> <?php echo $flight_status['airline_name']; ?></p>
                <p><strong>Route:</strong> <?php echo $flight_status['dep_city'] . ' &rarr; ' . $flight_status['arr_city']; ?></p>
                <p><strong>Scheduled Departure:</strong> <?php echo date('M d, Y H:i', strtotime($flight_status['departure_datetime'])); ?></p>
                <p><strong>Current Status:</strong> 
                    <span class="badge badge-lg badge-<?php 
                        switch($flight_status['status']){
                            case 'Arrived': echo 'success'; break;
                            case 'Departed': echo 'info'; break;
                            case 'Delayed': echo 'warning'; break;
                            case 'Cancelled': echo 'danger'; break;
                            default: echo 'primary'; 
                        }
                    ?>">
                    <?php echo $flight_status['status']; ?>
                    </span>
                </p>
            </div>
        </div>
        <?php elseif ($error_message): ?>
            <div class="alert alert-danger mt-4 mx-auto" style="max-width: 500px;"><?php echo $error_message; ?></div>
        <?php endif; ?>
    </div>
</body>
</html>