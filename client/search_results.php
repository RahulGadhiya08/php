<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'passenger') {
    header("location: login.php");
    exit;
}

require_once '../config/db.php';
require_once '../config/schedule_flights.php'; 

// Get and validate search parameters
$departure_id = isset($_GET['departure_id']) ? (int)$_GET['departure_id'] : 0;
$arrival_id = isset($_GET['arrival_id']) ? (int)$_GET['arrival_id'] : 0;
$travel_date = isset($_GET['travel_date']) ? $_GET['travel_date'] : '';
$travel_class = isset($_GET['travel_class']) ? $_GET['travel_class'] : 'Economy';
$num_passengers = isset($_GET['num_passengers']) ? (int)$_GET['num_passengers'] : 1;

if (!$departure_id || !$arrival_id || empty($travel_date) || $num_passengers < 1) {
    header("location: home.php");
    exit;
}

// 1. --- FETCH CITY NAMES FOR DISPLAY (Fixes N/A issue) ---
$dep_name = 'N/A';
$arr_name = 'N/A';
$city_names_query = $conn->prepare("SELECT city_name, city_id FROM cities WHERE city_id = ? OR city_id = ?");
$city_names_query->bind_param("ii", $departure_id, $arrival_id);
$city_names_query->execute();
$city_result = $city_names_query->get_result();

while ($row = $city_result->fetch_assoc()) {
    if ($row['city_id'] == $departure_id) {
        $dep_name = $row['city_name'];
    } elseif ($row['city_id'] == $arrival_id) {
        $arr_name = $row['city_name'];
    }
}
$city_names_query->close();

// 2. --- SEARCH FLIGHTS (Resolved SQL alias conflict) ---
$sql = "SELECT 
            f.*, 
            a.name AS airline_name, 
            D.city_name AS dep_city, 
            AC.city_name AS arr_city,   -- Use AC
            D.iata_code AS dep_iata,
            AC.iata_code AS arr_iata    -- Use AC
        FROM flights f
        JOIN airlines a ON f.airline_id = a.airline_id
        JOIN cities D ON f.departure_city_id = D.city_id
        JOIN cities AC ON f.arrival_city_id = AC.city_id -- Conflict resolved by using AC
        WHERE f.departure_city_id = ? 
          AND f.arrival_city_id = ? 
          AND DATE(f.departure_datetime) = ? 
          AND f.available_seats >= ?
          AND f.status = 'Scheduled'
          AND f.departure_datetime > NOW()"; 

$stmt = $conn->prepare($sql);
$stmt->bind_param("iisi", $departure_id, $arrival_id, $travel_date, $num_passengers);
$stmt->execute();
$result = $stmt->get_result();
$flights = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 3. --- STORE CONTEXT ---
// Store search context in session for the next booking step
$_SESSION['search_context'] = [
    'departure_id' => $departure_id,
    'arrival_id' => $arrival_id,
    'travel_date' => $travel_date,
    'travel_class' => $travel_class,
    'num_passengers' => $num_passengers,
    'dep_name' => $dep_name, // Store names for robustness
    'arr_name' => $arr_name
];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Airstro - Flight Results</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-5">
        <h3 class="mb-4">
            Flights from <?php echo $dep_name; ?> to <?php echo $arr_name; ?> on <?php echo date('D, M d, Y', strtotime($travel_date)); ?>
        </h3>

        <?php if (!empty($flights)): ?>
            <?php foreach ($flights as $flight): 
                // Calculate price based on class (simple multiplier for demo)
                $base_price = $flight['price_economy'];
                $multiplier = 1;
                if ($travel_class == 'Business') $multiplier = 1.5;
                if ($travel_class == 'First') $multiplier = 2.0;

                $final_price = $base_price * $multiplier;
                $total_price = $final_price * $num_passengers;
            ?>
            <div class="card flight-result-card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-3 flight-info">
                            <small class="text-muted"><?php echo $flight['airline_name']; ?></small>
                            <h5><?php echo $flight['flight_number']; ?></h5>
                            <small class="text-primary">Class: **<?php echo $travel_class; ?>**</small>
                        </div>
                        
                        <div class="col-md-3 text-center">
                            <h4 class="mb-0"><?php echo date('H:i', strtotime($flight['departure_datetime'])); ?></h4>
                            <small><?php echo $flight['dep_iata']; ?></small>
                        </div>

                        <div class="col-md-2 text-center">
                            <?php $duration = $flight['duration_minutes']; ?>
                            <small class="text-muted">Duration: <?php echo floor($duration / 60) . "h " . ($duration % 60) . "m"; ?></small>
                            <hr class="my-1">
                            <small>Direct</small>
                        </div>

                        <div class="col-md-3 text-center">
                            <h4 class="mb-0"><?php echo date('H:i', strtotime($flight['arrival_datetime'])); ?></h4>
                            <small><?php echo $flight['arr_iata']; ?></small>
                        </div>

                        <div class="col-md-1 text-right">
                            <p class="price-section mb-1">₹<?php echo number_format($total_price); ?></p>
                            <small class="text-muted d-block">for <?php echo $num_passengers; ?> pax</small>
                            <form action="book.php" method="POST">
                                <input type="hidden" name="flight_id" value="<?php echo $flight['flight_id']; ?>">
                                <button type="submit" class="btn btn-primary btn-sm mt-2">Select</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning text-center">No flights found matching your criteria.</div>
        <?php endif; ?>

        <a href="home.php" class="btn btn-secondary mt-3">Start New Search</a>
    </div>
</body>
</html>