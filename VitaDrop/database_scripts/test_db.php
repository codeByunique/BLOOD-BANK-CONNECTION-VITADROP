<?php
// Database credentials
$host = "localhost";  // Default XAMPP MySQL server
$user = "root";       // Default XAMPP username
$pass = "";           // Default password (empty in XAMPP)
$dbname = "blood_bank"; // Your database name

// Create a connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
} else {
    echo "✅ Database connected successfully!";
}

// Close connection
$conn->close();
?>
