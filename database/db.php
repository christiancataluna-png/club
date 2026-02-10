<?php
// Database configuration - **IMPORTANT: Update these with your local database credentials.**
$servername = "localhost";
$username = "root";
$password = ""; // Your database password, often empty in a default XAMPP/WAMP setup.
$dbname = "rp_db"; // The name of the database you will create for this project.

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check if the database exists, if not, create it.
// Note: This is for convenience during setup. Your MySQL user needs CREATE DATABASE privileges.
if ($conn->select_db($dbname) === false) {
    $sql = "CREATE DATABASE $dbname";
    if ($conn->query($sql) === TRUE) {
        // echo "Database created successfully"; // Optional: uncomment for debugging
        $conn->select_db($dbname);
    } else {
        die("Error creating database: " . $conn->error);
    }
}

// Re-check connection after selecting the DB
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set to utf8mb4 for full Unicode support
$conn->set_charset("utf8mb4");

// The $conn variable is now ready to be used in other files.
?>
