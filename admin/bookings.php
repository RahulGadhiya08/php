<?php 
include 'header.php';
// This file will fetch and display all bookings from the 'bookings' table
$bookings_result = $conn->query("SELECT 
    b.*, u.name AS passenger_name, f.flight_number 
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN flights f ON b.flight_id = f.flight_id
    ORDER BY b.booking_date DESC");

$bookings = $bookings_result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="mb-4">All Booking Records</h2>

<div class="card">
    <div class="card-body">
        <table class="table table-striped table-sm">
            <thead>
                <tr>
                    <th>Ref#</th>
                    <th>Passenger</th>
                    <th>Flight#</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?php echo $b['booking_reference']; ?></td>
                    <td><?php echo $b['passenger_name']; ?></td>
                    <td><?php echo $b['flight_number']; ?></td>
                    <td><?php echo date('Y-m-d', strtotime($b['booking_date'])); ?></td>
                    <td>₹<?php echo number_format($b['total_amount']); ?></td>
                    <td><span class="badge badge-<?php echo $b['payment_status'] == 'Paid' ? 'success' : 'danger'; ?>"><?php echo $b['payment_status']; ?></span></td>
                    <td><button class="btn btn-sm btn-info">Details</button></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; $conn->close(); ?>