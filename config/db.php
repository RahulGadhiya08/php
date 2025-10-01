<?php
// Database credentials (Adjust these for your local environment)
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Your MySQL username
define('DB_PASSWORD', '');     // Your MySQL password
define('DB_NAME', 'airstro_db'); // The name of your project database

// Attempt to connect to MySQL database using MySQLi (Object-Oriented Style)
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // If the connection fails, stop execution and display an error message
    die("Connection failed: " . $conn->connect_error);
}
?>