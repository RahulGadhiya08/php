<?php 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <a class="navbar-brand" href="home.php">
        ✈️ Airstro Flight Booking
    </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav mr-auto">
            <li class="nav-item"><a class="nav-link" href="home.php">Book Flight</a></li>
            <li class="nav-item"><a class="nav-link" href="mybookings.php">My Bookings</a></li>
            <li class="nav-item"><a class="nav-link" href="status.php">Flight Status</a></li>
        </ul>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item"><span class="nav-link text-white-50">Welcome, **<?php echo htmlspecialchars($_SESSION['name'] ?? 'Guest'); ?>**</span></li>
            <li class="nav-item"><a class="btn btn-sm btn-outline-light ml-2" href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>