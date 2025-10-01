<?php
// Airstro/config/schedule_flights.php

// Ensure $conn is available (requires db.php to be included before this file)
if (!isset($conn) || $conn->connect_error) {
    // If running standalone or path is bad, load config again
    require_once dirname(__FILE__) . '/db.php'; 
}

// --- DYNAMICALLY DETERMINE ALL POSSIBLE ROUTES ---
// We will create a flight between every city pair (A to B, where A != B).

$city_query = "SELECT city_id, iata_code FROM cities";
$city_result = $conn->query($city_query);
$cities = $city_result->fetch_all(MYSQLI_ASSOC);

$routes_to_schedule = [];
$flight_counter = 1000; // Starting number for dynamically generated flights

foreach ($cities as $dep_city) {
    foreach ($cities as $arr_city) {
        if ($dep_city['city_id'] != $arr_city['city_id']) {
            
            // Calculate a fixed duration and price based on the route (simplified for demo)
            // Longest duration for the largest ID difference
            $duration = abs($dep_city['city_id'] - $arr_city['city_id']) * 60 + 120; // Min 2 hours
            $base_price = abs($dep_city['city_id'] - $arr_city['city_id']) * 3000 + 4000; // Min 4000

            // Use the first airline ID for all new dynamic flights
            $airline_id_result = $conn->query("SELECT airline_id FROM airlines LIMIT 1");
            $airline_id = $airline_id_result->fetch_assoc()['airline_id'] ?? 1;

            $routes_to_schedule[] = [
                'flight_num' => 'AS' . $flight_counter++,
                'airline_id' => $airline_id,
                'dep_id' => (int)$dep_city['city_id'],
                'arr_id' => (int)$arr_city['city_id'],
                'base_price' => $base_price,
                'duration' => $duration,
                'time' => '10:00:00', // Standard departure time
            ];
        }
    }
}


$days_to_schedule = 30; // Schedule flights for the next 30 days
$total_seats = 150; 

$conn->begin_transaction();
try {
    for ($i = 0; $i <= $days_to_schedule; $i++) {
        $date = date('Y-m-d', strtotime("+$i days"));

        foreach ($routes_to_schedule as $route) {
            $departure_datetime = $date . ' ' . $route['time'];
            $arrival_datetime = date('Y-m-d H:i:s', strtotime($departure_datetime) + ($route['duration'] * 60));

            // Check if the flight already exists for this date and number
            $check_sql = "SELECT flight_id FROM flights WHERE flight_number = ? AND DATE(departure_datetime) = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("ss", $route['flight_num'], $date);
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if ($check_stmt->num_rows == 0) {
                // Flight does not exist, insert it
                $insert_sql = "INSERT INTO flights (flight_number, airline_id, departure_city_id, arrival_city_id, departure_datetime, arrival_datetime, duration_minutes, price_economy, total_seats, available_seats) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("siiissidii", 
                    $route['flight_num'], 
                    $route['airline_id'], 
                    $route['dep_id'], 
                    $route['arr_id'], 
                    $departure_datetime, 
                    $arrival_datetime, 
                    $route['duration'], 
                    $route['base_price'], 
                    $total_seats, 
                    $total_seats
                );
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            $check_stmt->close();
        }
    }
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    // Log error
}
?>