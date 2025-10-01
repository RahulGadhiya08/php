<?php 
// This file will include header.php, which handles auth
// FIX: Using './' ensures PHP looks explicitly in the current directory (admin/)
include './header.php'; 

// FIX: Ensure the schedule_flights.php path is correct (it's in Airstro/config/)
include '../config/schedule_flights.php'; 

// --- Fetch Summary Stats (Row 1) ---
$total_flights = $conn->query("SELECT COUNT(*) FROM flights")->fetch_row()[0];
$total_airlines = $conn->query("SELECT COUNT(*) FROM airlines")->fetch_row()[0];
$total_bookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE payment_status = 'Paid' AND ticket_status = 'Confirmed'")->fetch_row()[0];
$total_revenue = $conn->query("SELECT SUM(total_amount) FROM bookings WHERE payment_status = 'Paid'")->fetch_row()[0];

// --- Fetch Today's Operational Stats (Row 2) ---
$today = date('Y-m-d');
// Note: SQL injection risk for $today is low here since it's generated internally, 
// but it's safest to use prepared statements for all dynamic queries in a production environment.
$today_flights = $conn->query("SELECT COUNT(*) FROM flights WHERE DATE(departure_datetime) = '$today'")->fetch_row()[0];
$departed_flights = $conn->query("SELECT COUNT(*) FROM flights WHERE DATE(departure_datetime) = '$today' AND status = 'Departed'")->fetch_row()[0];
$arrived_flights = $conn->query("SELECT COUNT(*) FROM flights WHERE DATE(departure_datetime) = '$today' AND status = 'Arrived'")->fetch_row()[0];
$flight_issues = $conn->query("SELECT COUNT(*) FROM flights WHERE DATE(departure_datetime) = '$today' AND status IN ('Delayed', 'Cancelled', 'Issue')")->fetch_row()[0];

// --- Fetch Total Passenger Count ---
$total_passengers = $conn->query("SELECT COUNT(*) FROM passengers")->fetch_row()[0]; 
?>

<h2 class="mb-4">Admin Dashboard</h2>

<div class="alert alert-info">
    Use the sidebar to manage **Airlines**, **Cities**, and **Flight Schedules**.
</div>

<div class="row">
    <div class="col-md-3">
        <div class="card bg-success text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Total Revenue</h5>
                <p class="card-text display-4">₹<?php echo number_format($total_revenue ?? 0); ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-primary text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Total Passengers</h5>
                <p class="card-text display-4"><?php echo $total_passengers; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Active Bookings</h5>
                <p class="card-text display-4"><?php echo $total_bookings; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-secondary text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Total Schedules</h5>
                <p class="card-text display-4"><?php echo $total_flights; ?></p>
            </div>
        </div>
    </div>
</div>

<h4 class="mt-4 mb-3">Today's Flight Operations (<?php echo date('D, M j'); ?>)</h4>
<div class="row">
    <div class="col-md-3">
        <div class="card bg-dark text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Total Today's Flights</h5>
                <p class="card-text display-4"><?php echo $today_flights; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Arrived Flights</h5>
                <p class="card-text display-4"><?php echo $arrived_flights; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Departed Flights</h5>
                <p class="card-text display-4"><?php echo $departed_flights; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Flights with Issues</h5>
                <p class="card-text display-4"><?php echo $flight_issues; ?></p>
            </div>
        </div>
    </div>
</div>

<div class="my-4 text-center">
    <a href="issues.php" class="btn btn-warning btn-lg">Manage Departure/Arrival Status</a>
</div>

<?php 
// FIX: Using './' ensures PHP looks explicitly in the current directory (admin/)
include 'footer.php'; 
$conn->close(); 
?>