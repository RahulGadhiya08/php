<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'passenger') {
    header("location: ../login.php");
    exit;
}
require_once '../config/db.php';

$flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : 0;
$context = $_SESSION['search_context'] ?? null;

if (!$flight_id || !$context) {
    header("location: home.php"); // Must come from search results
    exit;
}

$num_passengers = $context['num_passengers'];
$travel_class = $context['travel_class'];

// Fetch Flight Details (joins for full info)
$sql = "SELECT 
            f.*, a.name AS airline_name, 
            D.city_name AS dep_city, A.city_name AS arr_city
        FROM flights f
        JOIN airlines a ON f.airline_id = a.airline_id
        JOIN cities D ON f.departure_city_id = D.city_id
        JOIN cities A ON f.arrival_city_id = A.city_id
        WHERE f.flight_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $flight_id);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$flight) {
    echo "Flight not found.";
    exit;
}

// Calculate Price
$base_price = $flight['price_economy'];
$final_price_per_pax = ($travel_class == 'Business') ? ($base_price * 1.5) : $base_price;
$total_price = $final_price_per_pax * $num_passengers;

// Store all booking data in session for final payment step
$_SESSION['booking_data'] = [
    'flight_id' => $flight_id,
    'total_amount' => $total_price,
    'num_passengers' => $num_passengers,
    'travel_class' => $travel_class,
    'flight_details' => $flight
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Passenger Details</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-5">
        <h2 class="mb-4">Passenger Details for Booking</h2>

        <div class="card mb-4 bg-light">
            <div class="card-body">
                <h5 class="card-title"><?php echo $flight['dep_city'] . " to " . $flight['arr_city']; ?> (<?php echo $flight['flight_number']; ?>)</h5>
                <p class="mb-0">Date: <?php echo date('D, M d Y', strtotime($flight['departure_datetime'])); ?></p>
                <p class="mb-0">Departure: <?php echo date('H:i', strtotime($flight['departure_datetime'])); ?> | Class: <?php echo $travel_class; ?></p>
                <p class="mb-0">**Total Amount: ₹<?php echo number_format($total_price); ?>** (for <?php echo $num_passengers; ?> passengers)</p>
            </div>
        </div>

        <form action="payment.php" method="POST">
            <?php for ($i = 1; $i <= $num_passengers; $i++): ?>
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    Passenger <?php echo $i; ?> Details
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Full Name</label>
                            <input type="text" name="passenger[<?php echo $i; ?>][name]" class="form-control" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Date of Birth</label>
                            <input type="date" name="passenger[<?php echo $i; ?>][dob]" class="form-control" max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Contact Number</label>
                            <input type="text" name="passenger[<?php echo $i; ?>][contact]" class="form-control" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Email (for ticket)</label>
                            <input type="email" name="passenger[<?php echo $i; ?>][email]" class="form-control" required>
                        </div>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
            
            <button type="submit" class="btn btn-success btn-lg btn-block my-4">Proceed to Payment (₹<?php echo number_format($total_price); ?>)</button>
        </form>
    </div>
</body>
</html>