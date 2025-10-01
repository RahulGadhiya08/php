<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'passenger') {
    header("location: login.php");
    exit;
}
require_once '../config/db.php';

// Fetch all confirmed bookings for the logged-in user
$sql = "SELECT 
            b.*, f.flight_number, f.departure_datetime, f.arrival_datetime, 
            D.city_name AS dep_city, A.city_name AS arr_city
        FROM bookings b
        JOIN flights f ON b.flight_id = f.flight_id
        JOIN cities D ON f.departure_city_id = D.city_id
        JOIN cities A ON f.arrival_city_id = A.city_id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Bookings</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
    <?php include 'navbar.php'; // Reuse the navbar from the previous example ?>
    
    <div class="container mt-5">
        <h2 class="mb-4">My Bookings History</h2>

        <?php if (!empty($bookings)): ?>
            <table class="table table-striped table-hover">
                <thead class="thead-dark">
                    <tr>
                        <th>Ref No.</th>
                        <th>Route</th>
                        <th>Travel Date</th>
                        <th>Passengers</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?php echo $booking['booking_reference']; ?></td>
                        <td><?php echo $booking['dep_city'] . ' &rarr; ' . $booking['arr_city']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['departure_datetime'])); ?></td>
                        <td><?php echo $booking['num_passengers']; ?></td>
                        <td>₹<?php echo number_format($booking['total_amount']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $booking['ticket_status'] === 'Confirmed' ? 'success' : 'danger'; ?>">
                                <?php echo $booking['ticket_status']; ?>
                            </span>
                        </td>
                        <td>
                            <a href="ticket.php?ref=<?php echo $booking['booking_reference']; ?>" class="btn btn-sm btn-info">View E-Ticket</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-info text-center">You have no confirmed bookings yet.</div>
        <?php endif; ?>

        <div class="mt-4 text-center">
             <a href="home.php" class="btn btn-primary">Book a New Flight</a>
        </div>
    </div>
</body>
</html>