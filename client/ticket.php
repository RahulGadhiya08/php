<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'passenger') {
    header("location: ../login.php");
    exit;
}
require_once '../config/db.php';

$booking_ref = isset($_GET['ref']) ? strtoupper(trim($_GET['ref'])) : ($_SESSION['last_booking_ref'] ?? '');
unset($_SESSION['last_booking_ref']);

$booking_data = [];
$passengers = [];

if ($booking_ref) {
    // Fetch main booking and flight details
// Fetch main booking and flight details
    $sql_booking = "SELECT 
                        b.*, f.flight_number, f.departure_datetime, f.arrival_datetime, f.duration_minutes, 
                        a.name AS airline_name, 
                        D.city_name AS dep_city, D.iata_code AS dep_iata,
                        AC.city_name AS arr_city, AC.iata_code AS arr_iata -- Renamed A to AC
                    FROM bookings b
                    JOIN flights f ON b.flight_id = f.flight_id
                    JOIN airlines a ON f.airline_id = a.airline_id
                    JOIN cities D ON f.departure_city_id = D.city_id
                    JOIN cities AC ON f.arrival_city_id = AC.city_id       -- Conflict resolved by using AC
                    WHERE b.booking_reference = ? AND b.user_id = ?";
    
    $stmt_booking = $conn->prepare($sql_booking);
// ... rest of the file continues ...
    $stmt_booking->bind_param("si", $booking_ref, $_SESSION['user_id']);
    $stmt_booking->execute();
    $booking_data = $stmt_booking->get_result()->fetch_assoc();
    $stmt_booking->close();

    if ($booking_data) {
        // Fetch passenger details
        $sql_pax = "SELECT * FROM passengers WHERE booking_id = ?";
        $stmt_pax = $conn->prepare($sql_pax);
        $stmt_pax->bind_param("i", $booking_data['booking_id']);
        $stmt_pax->execute();
        $passengers = $stmt_pax->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_pax->close();
    }
}

$conn->close();

if (!$booking_data) {
    $error_message = "No booking found with that reference or it belongs to another user.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Airstro - My Tickets</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-5">
        <h2 class="mb-4">My Booked Flights</h2>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php else: ?>

        <div class="ticket-container my-4">
            <div class="card">
                <div class="ticket-header">
                    <div class="row">
                        <div class="col-8">
                            <h4 class="mb-0 text-uppercase"><?php echo $booking_data['airline_name']; ?></h4>
                            <p class="mb-0 small"><?php echo $booking_data['flight_number']; ?> | **<?php echo $booking_data['travel_class']; ?>**</p>
                        </div>
                        <div class="col-4 text-right">
                            <h5 class="mb-0">Booking Ref: <?php echo $booking_data['booking_reference']; ?></h5>
                            <p class="mb-0 small">Status: <span class="badge badge-<?php echo $booking_data['ticket_status'] === 'Confirmed' ? 'success' : 'danger'; ?>"><?php echo $booking_data['ticket_status']; ?></span></p>
                        </div>
                    </div>
                </div>
                <div class="ticket-details-box">
                    <div class="row">
                        <div class="col-6">
                            <p class="mb-1">**From:** <?php echo $booking_data['dep_city']; ?> (<?php echo $booking_data['dep_iata']; ?>)</p>
                            <p class="mb-1">**Departure Time:** <?php echo date('D, M d Y H:i', strtotime($booking_data['departure_datetime'])); ?></p>
                        </div>
                        <div class="col-6">
                            <p class="mb-1">**To:** <?php echo $booking_data['arr_city']; ?> (<?php echo $booking_data['arr_iata']; ?>)</p>
                            <p class="mb-1">**Arrival Time:** <?php echo date('D, M d Y H:i', strtotime($booking_data['arrival_datetime'])); ?></p>
                        </div>
                    </div>
                    <hr>
                    <h5 class="mt-3">Passenger E-Tickets:</h5>
                    <ul class="list-group">
                        <?php $gate = rand(1, 40); // Simple Gate Simulation ?>
                        <?php foreach ($passengers as $pax): ?>
                            <li class="list-group-item">
                                <div class="row">
                                    <div class="col-4">**Passenger:** <?php echo $pax['name']; ?></div>
                                    <div class="col-3">**E-Ticket:** <?php echo $pax['e_ticket_number']; ?></div>
                                    <div class="col-2">**Seat:** <?php echo $pax['seat_number']; ?></div>
                                    <div class="col-3">**Gate:** G<?php echo $gate; ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    
                    <div class="mt-4 text-right">
                        <button class="btn btn-secondary" onclick="window.print()">Print Ticket</button>
                        <button class="btn btn-danger">Cancel Ticket</button>
                    </div>
                </div>
            </div>
        </div>
        
        <?php endif; ?>

        <div class="mt-5">
             <a href="home.php" class="btn btn-primary">Book Another Flight</a>
        </div>
    </div>
</body>
</html>