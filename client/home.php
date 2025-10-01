<?php
session_start();
// Authentication Check: Redirect if not logged in or is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'passenger') {
    header("location: login.php");
    exit;
}

require_once '../config/db.php';
require_once '../config/schedule_flights.php';


// Fetch cities once for both dropdowns
$city_query = $conn->query("SELECT city_id, city_name, iata_code FROM cities ORDER BY city_name");
$cities = $city_query->fetch_all(MYSQLI_ASSOC); // Fetch all results into an array
$conn->close();

// Include a simple reusable navigation bar
include 'navbar.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Airstro - Book Flights</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
    
    <div class="container">
        <div class="search-card">
            <h2 class="text-center mb-4 text-primary">Find Your Next Flight</h2>
            <form action="search_results.php" method="GET">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="departure">Departure Location</label>
                        <select id="departure" name="departure_id" class="form-control" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?php echo $city['city_id']; ?>">
                                    <?php echo $city['city_name'] . ' (' . $city['iata_code'] . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="arrival">Arrival Location</label>
                        <select id="arrival" name="arrival_id" class="form-control" required>
                            <option value="">Select City</option>
                            <?php 
                            // CORRECTED LOOP: Re-use the existing $cities array
                            foreach ($cities as $city): 
                            ?>
                                <option value="<?php echo $city['city_id']; ?>">
                                    <?php echo $city['city_name'] . ' (' . $city['iata_code'] . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="date">Departure Date</label>
                        <input type="date" id="date" name="travel_date" class="form-control" 
                               min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="class">Class</label>
                        <select id="class" name="travel_class" class="form-control" required>
                            <option value="Economy">Economy</option>
                            <option value="Business">Business</option>
                            <option value="First">First</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="passengers">Passengers</label>
                        <input type="number" id="passengers" name="num_passengers" class="form-control" 
                               min="1" max="9" value="1" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg btn-block mt-3">Search Flights</button>
            </form>
        </div>

        <div class="mt-4 text-center">
             <a href="mybookings.php" class="btn btn-success mr-2">View My Bookings</a>
             <a href="status.php" class="btn btn-info">Check Flight Status</a>
        </div>
    </div>
</body>
</html>