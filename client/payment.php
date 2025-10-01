<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'passenger') {
    header("location: ../login.php");
    exit;
}
require_once '../config/db.php';

$booking_data = $_SESSION['booking_data'] ?? null;
$passenger_details = $_POST['passenger'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$booking_data || !$passenger_details) {
    // If sessions are missing, redirect to home
    header("location: home.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['card_number'])) {
    // --- STEP 1: Process Payment (Simulation) ---
    // In a real project, this talks to a payment gateway.
    $payment_successful = true; 
    $transaction_id = 'TXN-' . time() . rand(100, 999);
    $booking_reference = 'AIRSTRO' . strtoupper(uniqid());
    
    if ($payment_successful) {
        $conn->begin_transaction();
        
        try {
            // --- STEP 2: Create Booking Record ---
            $sql_booking = "INSERT INTO bookings (user_id, flight_id, booking_reference, travel_class, num_passengers, total_amount, payment_status) 
                            VALUES (?, ?, ?, ?, ?, ?, 'Paid')";
            $stmt_booking = $conn->prepare($sql_booking);
            $stmt_booking->bind_param("iisdid", 
                $user_id, 
                $booking_data['flight_id'], 
                $booking_reference, 
                $booking_data['travel_class'], 
                $booking_data['num_passengers'], 
                $booking_data['total_amount']
            );
            $stmt_booking->execute();
            $booking_id = $conn->insert_id;
            $stmt_booking->close();

            // --- STEP 3: Insert Payment Record ---
            $sql_payment = "INSERT INTO payments (booking_id, transaction_id, amount, payment_method) VALUES (?, ?, ?, 'Credit Card')";
            $stmt_payment = $conn->prepare($sql_payment);
            $stmt_payment->bind_param("isd", 
                $booking_id, 
                $transaction_id, 
                $booking_data['total_amount']
            );
            $stmt_payment->execute();
            $stmt_payment->close();

            // --- STEP 4: Insert Passenger Details and Assign Seat/Gate (Simulation) ---
            $seat_counter = $booking_data['flight_details']['total_seats'] - $booking_data['flight_details']['available_seats'] + 1;
            
            $sql_passenger = "INSERT INTO passengers (booking_id, name, contact, email, date_of_birth, seat_number, e_ticket_number) 
                              VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_passenger = $conn->prepare($sql_passenger);

            foreach ($passenger_details as $pax) {
                $seat_number = "A" . ($seat_counter++); // Simple seat assignment
                $e_ticket_number = $booking_reference . "-" . rand(10, 99);
                
                $stmt_passenger->bind_param("issssss", 
                    $booking_id, $pax['name'], $pax['contact'], $pax['email'], $pax['dob'], $seat_number, $e_ticket_number
                );
                $stmt_passenger->execute();
            }
            $stmt_passenger->close();
            
            // --- STEP 5: Update Flight Available Seats ---
            $sql_flight_update = "UPDATE flights SET available_seats = available_seats - ? WHERE flight_id = ?";
            $stmt_flight_update = $conn->prepare($sql_flight_update);
            $stmt_flight_update->bind_param("ii", $booking_data['num_passengers'], $booking_data['flight_id']);
            $stmt_flight_update->execute();
            $stmt_flight_update->close();

            // Commit transaction
            $conn->commit();
            
            // Clear session data and redirect to ticket view
            unset($_SESSION['booking_data']);
            $_SESSION['last_booking_ref'] = $booking_reference;

            header("location: my_tickets.php?ref=" . $booking_reference);
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $message = "<div class='alert alert-danger'>Booking Failed! Error: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Payment processing failed. Please try again.</div>";
    }
}

// Display Payment Form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Airstro - Payment</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-5">
        <h2 class="mb-4">Finalize Payment</h2>
        <?php echo $message; ?>

        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Order Summary</h5>
                <p>Flight: **<?php echo $booking_data['flight_details']['dep_city'] . " to " . $booking_data['flight_details']['arr_city']; ?>**</p>
                <p>Passengers: **<?php echo $booking_data['num_passengers']; ?>** | Class: **<?php echo $booking_data['travel_class']; ?>**</p>
                <h4 class="text-success">Amount Due: ₹<?php echo number_format($booking_data['total_amount']); ?></h4>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-secondary text-white">
                Payment Details (Simulated)
            </div>
            <div class="card-body">
                <form action="payment.php" method="POST">
                    <div class="form-group">
                        <label>Card Number</label>
                        <input type="text" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Expiry Date</label>
                            <input type="text" name="expiry" class="form-control" placeholder="MM/YY" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label>CVV</label>
                            <input type="text" name="cvv" class="form-control" placeholder="123" required>
                        </div>
                    </div>
                    
                    <?php 
                    foreach ($passenger_details as $index => $pax) {
                        echo "<input type='hidden' name='passenger[{$index}][name]' value='{$pax['name']}'>";
                        echo "<input type='hidden' name='passenger[{$index}][dob]' value='{$pax['dob']}'>";
                        echo "<input type='hidden' name='passenger[{$index}][contact]' value='{$pax['contact']}'>";
                        echo "<input type='hidden' name='passenger[{$index}][email]' value='{$pax['email']}'>";
                    }
                    ?>
                    
                    <button type="submit" class="btn btn-primary btn-lg btn-block mt-3">Pay Now</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>