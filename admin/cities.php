<?php 
include 'header.php';

$message = '';

// --- CRUD Operations ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $city_name = trim($_POST['city_name']);
    $iata_code = strtoupper(trim($_POST['iata_code']));
    $action = $_POST['action'] ?? 'add';
    $city_id = (int)($_POST['city_id'] ?? 0);

    if (strlen($iata_code) !== 3) {
        $message = "<div class='alert alert-danger'>IATA Code must be exactly 3 characters.</div>";
    } elseif ($action === 'add') {
        $stmt = $conn->prepare("INSERT INTO cities (city_name, iata_code) VALUES (?, ?)");
        $stmt->bind_param("ss", $city_name, $iata_code);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>City added successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error adding city (Duplicate name/IATA): " . $conn->error . "</div>";
        }
    } elseif ($action === 'edit' && $city_id > 0) {
        $stmt = $conn->prepare("UPDATE cities SET city_name = ?, iata_code = ? WHERE city_id = ?");
        $stmt->bind_param("ssi", $city_name, $iata_code, $city_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>City updated successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error updating city: " . $conn->error . "</div>";
        }
    } elseif ($action === 'delete' && $city_id > 0) {
        $stmt = $conn->prepare("DELETE FROM cities WHERE city_id = ?");
        $stmt->bind_param("i", $city_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>City deleted successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error deleting city (In use by a flight): " . $conn->error . "</div>";
        }
    }
}

// Fetch all cities for display
$cities_result = $conn->query("SELECT * FROM cities ORDER BY city_name");
$cities = $cities_result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="mb-4">Manage Cities (Locations)</h2>

<?php echo $message; ?>

<div class="card mb-4">
    <div class="card-header">Add New City/Airport</div>
    <div class="card-body">
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="form-group col-md-5">
                    <label for="cityName">City Name</label>
                    <input type="text" class="form-control" id="cityName" name="city_name" required>
                </div>
                <div class="form-group col-md-3">
                    <label for="iataCode">IATA Code (3 letters, e.g., DEL)</label>
                    <input type="text" class="form-control" id="iataCode" name="iata_code" maxlength="3" required>
                </div>
                <div class="form-group col-md-4 align-self-end">
                    <button type="submit" class="btn btn-primary btn-block">Add City</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Existing Cities</div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>City Name</th>
                    <th>IATA Code</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cities as $city): ?>
                <tr>
                    <td><?php echo $city['city_id']; ?></td>
                    <td><?php echo htmlspecialchars($city['city_name']); ?></td>
                    <td><?php echo htmlspecialchars($city['iata_code']); ?></td>
                    <td>
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete <?php echo $city['city_name']; ?>?');">
                            <input type="hidden" name="city_id" value="<?php echo $city['city_id']; ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; $conn->close(); ?>