<?php 
include 'header.php';

$message = '';

// --- CRUD Operations ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $action = $_POST['action'] ?? 'add';
    $airline_id = (int)($_POST['airline_id'] ?? 0);

    if ($action === 'add') {
        $stmt = $conn->prepare("INSERT INTO airlines (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Airline added successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error adding airline: " . $conn->error . "</div>";
        }
    } elseif ($action === 'edit' && $airline_id > 0) {
        $stmt = $conn->prepare("UPDATE airlines SET name = ? WHERE airline_id = ?");
        $stmt->bind_param("si", $name, $airline_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Airline updated successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error updating airline: " . $conn->error . "</div>";
        }
    } elseif ($action === 'delete' && $airline_id > 0) {
        // Simple delete without cascading check (in a real app, you must check for FK constraints)
        $stmt = $conn->prepare("DELETE FROM airlines WHERE airline_id = ?");
        $stmt->bind_param("i", $airline_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Airline deleted successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error deleting airline (Possible active flights): " . $conn->error . "</div>";
        }
    }
}

// Fetch all airlines for display
$airlines_result = $conn->query("SELECT * FROM airlines ORDER BY name");
$airlines = $airlines_result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="mb-4">Manage Airlines</h2>

<?php echo $message; ?>

<div class="card mb-4">
    <div class="card-header">Add New Airline</div>
    <div class="card-body">
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <input type="hidden" name="action" value="add">
            <div class="form-group row">
                <label for="airlineName" class="col-sm-3 col-form-label">Airline Name</label>
                <div class="col-sm-6">
                    <input type="text" class="form-control" id="airlineName" name="name" required>
                </div>
                <div class="col-sm-3">
                    <button type="submit" class="btn btn-primary">Add Airline</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Existing Airlines</div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($airlines as $airline): ?>
                <tr>
                    <td><?php echo $airline['airline_id']; ?></td>
                    <td><?php echo htmlspecialchars($airline['name']); ?></td>
                    <td>
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="d-inline">
                            <input type="hidden" name="airline_id" value="<?php echo $airline['airline_id']; ?>">
                            <input type="hidden" name="action" value="edit">
                            <input type="text" name="name" value="<?php echo htmlspecialchars($airline['name']); ?>" required class="form-control d-inline w-50">
                            <button type="submit" class="btn btn-sm btn-info">Update</button>
                        </form>
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this airline?');">
                            <input type="hidden" name="airline_id" value="<?php echo $airline['airline_id']; ?>">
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