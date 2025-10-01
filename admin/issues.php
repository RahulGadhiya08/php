<?php 
include 'header.php';

$message = '';

// --- Handle Flight Status/Issue Update ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $flight_id = (int)$_POST['flight_id'];
    $new_status = $_POST['status'];
    $issue_description = trim($_POST['issue_description'] ?? '');

    // 1. Update Flight Status
    $stmt_update = $conn->prepare("UPDATE flights SET status = ? WHERE flight_id = ?");
    $stmt_update->bind_param("si", $new_status, $flight_id);
    $stmt_update->execute();
    $stmt_update->close();

    // 2. Log Issue if applicable
    if ($new_status == 'Delayed' || $new_status == 'Cancelled' || $new_status == 'Issue') {
        $stmt_log = $conn->prepare("INSERT INTO flight_issues (flight_id, issue_description, reported_by) VALUES (?, ?, ?)");
        $admin_name = $_SESSION['name'];
        $stmt_log->bind_param("iss", $flight_id, $issue_description, $admin_name);
        $stmt_log->execute();
        $stmt_log->close();
    }
    $message = "<div class='alert alert-success'>Flight **#{$flight_id}** status updated to **{$new_status}**.</div>";
}

// Fetch current flight data for display
$flights_result = $conn->query("SELECT 
    f.flight_id, f.flight_number, f.departure_datetime, f.status,
    D.iata_code AS dep_iata, A.iata_code AS arr_iata
    FROM flights f
    JOIN cities D ON f.departure_city_id = D.city_id
    JOIN cities A ON f.arrival_city_id = A.city_id
    WHERE f.departure_datetime > NOW() - INTERVAL 12 HOUR
    ORDER BY f.departure_datetime ASC");

$flights = $flights_result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="mb-4">Manage Flight Status & Issues</h2>
<?php echo $message; ?>

<div class="card">
    <div class="card-header">Current/Upcoming Flights</div>
    <div class="card-body">
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>Flight#</th>
                    <th>Route</th>
                    <th>Scheduled Dep.</th>
                    <th>Current Status</th>
                    <th>Update Status / Log Issue</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($flights as $f): ?>
                <tr>
                    <td><?php echo $f['flight_number']; ?></td>
                    <td><?php echo $f['dep_iata'] . ' &rarr; ' . $f['arr_iata']; ?></td>
                    <td><?php echo date('M d, H:i', strtotime($f['departure_datetime'])); ?></td>
                    <td><span class="badge badge-<?php echo $f['status'] == 'Scheduled' ? 'primary' : 'danger'; ?>"><?php echo $f['status']; ?></span></td>
                    <td>
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="form-inline">
                            <input type="hidden" name="flight_id" value="<?php echo $f['flight_id']; ?>">
                            <select name="status" class="form-control form-control-sm mr-2" required>
                                <option value="Scheduled" <?php echo $f['status'] == 'Scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                <option value="Departed" <?php echo $f['status'] == 'Departed' ? 'selected' : ''; ?>>Departed</option>
                                <option value="Arrived" <?php echo $f['status'] == 'Arrived' ? 'selected' : ''; ?>>Arrived</option>
                                <option value="Delayed">Delayed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                            <input type="text" name="issue_description" class="form-control form-control-sm mr-2" placeholder="Issue/Delay Notes">
                            <button type="submit" class="btn btn-sm btn-warning">Update</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; $conn->close(); ?>