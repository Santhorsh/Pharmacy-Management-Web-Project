<?php
// db_connect.php
$servername = "localhost"; // Usually 'localhost' for XAMPP
$username = "root";        // Default XAMPP MySQL username
$password = "";            // Default XAMPP MySQL password is empty
$dbname = "clinical_db";   // The name of the database you will create (created via phpMyAdmin)

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Set character set for proper data handling
$conn->set_charset("utf8mb4");
?>