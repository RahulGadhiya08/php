<?php 
include 'header.php';

$message = '';

// --- Helper function to calculate duration ---
function calculate_duration($dep_time, $arr_time) {
    $dep = new DateTime($dep_time);
    $arr = new DateTime($arr_time);
    $diff = $arr->diff($dep);
    return ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
}

// --- CRUD Operations ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? 'add';
    $flight_id = (int)($_POST['flight_id'] ?? 0);
    
    // Collect common data
    $airline_id = (int)$_POST['airline_id'];
    $dep_city_id = (int)$_POST['departure_city_id'];
    $arr_city_id = (int)$_POST['arrival_city_id'];
    $dep_datetime = $_POST['departure_datetime'];
    $arr_datetime = $_POST['arrival_datetime'];
    $price = (float)$_POST['price_economy'];
    $total_seats = (int)$_POST['total_seats'];
    $flight_number = trim($_POST['flight_number']);
    
    // Calculate duration
    $duration_minutes = calculate_duration($dep_datetime, $arr_datetime);
    
    if ($action === 'add') {
        // Validation: Departure must be before Arrival
        if (strtotime($dep_datetime) >= strtotime($arr_datetime)) {
             $message = "<div class='alert alert-danger'>Departure time must be before arrival time.</div>";
        } else {
            $stmt = $conn->prepare("INSERT INTO flights (flight_number, airline_id, departure_city_id, arrival_city_id, departure_datetime, arrival_datetime, duration_minutes, price_economy, total_seats, available_seats) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("siiissidii", $flight_number, $airline_id, $dep_city_id, $arr_city_id, $dep_datetime, $arr_datetime, $duration_minutes, $price, $total_seats, $total_seats);
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'>Flight schedule added successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error adding flight: " . $conn->error . "</div>";
            }
        }
    } elseif ($action === 'delete' && $flight_id > 0) {
        $stmt = $conn->prepare("DELETE FROM flights WHERE flight_id = ? AND available_seats = total_seats"); // Only delete if no bookings exist
        $stmt->bind_param("i", $flight_id);
        if ($stmt->execute()) {
            if ($conn->affected_rows > 0) {
                 $message = "<div class='alert alert-success'>Flight deleted successfully!</div>";
            } else {
                 $message = "<div class='alert alert-warning'>Flight could not be deleted (It may have active bookings).</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Error deleting flight: " . $conn->error . "</div>";
        }
    }
}

// Fetch necessary lookup data
$airlines_result = $conn->query("SELECT airline_id, name FROM airlines ORDER BY name");
$cities_result = $conn->query("SELECT city_id, city_name, iata_code FROM cities ORDER BY city_name");

// Fetch all flights for display
$flights_sql = "SELECT 
    f.*, 
    a.name AS airline_name, 
    D.city_name AS dep_city, 
    A.city_name AS arr_city
FROM flights f
JOIN airlines a ON f.airline_id = a.airline_id
JOIN cities D ON f.departure_city_id = D.city_id
JOIN cities A ON f.arrival_city_id = A.city_id
ORDER BY f.departure_datetime DESC";
$flights_result = $conn->query($flights_sql);
$flights = $flights_result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="mb-4">Manage Flight Schedules</h2>

<?php echo $message; ?>

<div class="card mb-4">
    <div class="card-header bg-primary text-white">Add New Flight Schedule</div>
    <div class="card-body">
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Flight Number</label>
                    <input type="text" class="form-control" name="flight_number" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Airline</label>
                    <select class="form-control" name="airline_id" required>
                        <?php while($row = $airlines_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['airline_id']; ?>"><?php echo $row['name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Total Seats</label>
                    <input type="number" class="form-control" name="total_seats" min="10" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Economy Price (₹)</label>
                    <input type="number" step="0.01" class="form-control" name="price_economy" min="100" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Departure City</label>
                    <select class="form-control" name="departure_city_id" required>
                        <?php $cities_result->data_seek(0); while($row = $cities_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['city_id']; ?>"><?php echo $row['city_name'] . ' (' . $row['iata_code'] . ')'; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Arrival City</label>
                    <select class="form-control" name="arrival_city_id" required>
                         <?php $cities_result->data_seek(0); while($row = $cities_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['city_id']; ?>"><?php echo $row['city_name'] . ' (' . $row['iata_code'] . ')'; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Departure Date/Time</label>
                    <input type="datetime-local" class="form-control" name="departure_datetime" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Arrival Date/Time</label>
                    <input type="datetime-local" class="form-control" name="arrival_datetime" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success btn-block">Schedule Flight</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Existing Flight Schedules</div>
    <div class="card-body">
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>Flight#</th>
                    <th>Route</th>
                    <th>Dep Time</th>
                    <th>Duration</th>
                    <th>Seats (Avail/Total)</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($flights as $flight): ?>
                <tr>
                    <td><?php echo $flight['flight_number']; ?></td>
                    <td><?php echo $flight['dep_city'] . ' -> ' . $flight['arr_city']; ?></td>
                    <td><?php echo date('M d, H:i', strtotime($flight['departure_datetime'])); ?></td>
                    <td><?php echo floor($flight['duration_minutes'] / 60) . 'h ' . ($flight['duration_minutes'] % 60) . 'm'; ?></td>
                    <td><?php echo $flight['available_seats'] . '/' . $flight['total_seats']; ?></td>
                    <td>₹<?php echo number_format($flight['price_economy']); ?></td>
                    <td><span class="badge badge-<?php echo $flight['status'] == 'Scheduled' ? 'primary' : ($flight['status'] == 'Arrived' ? 'success' : 'danger'); ?>"><?php echo $flight['status']; ?></span></td>
                    <td>
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="d-inline" onsubmit="return confirm('WARNING: Delete only if no bookings exist.');">
                            <input type="hidden" name="flight_id" value="<?php echo $flight['flight_id']; ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-sm btn-danger" <?php echo $flight['available_seats'] != $flight['total_seats'] ? 'disabled' : ''; ?>>Delete</button>
                        </form>
                        </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; $conn->close(); ?>