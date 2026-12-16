<?php
// ============================================
// XYZ POLICE POST
// DATABASE CONNECTION
// ============================================

$host = "localhost";
$username = "root";
$password = "";
$database = "police_ob_db";

// Create a connection to MySQL.
$conn = new mysqli($host, $username, $password, $database);

// Stop the application if the connection fails.
if ($conn->connect_error) {
    die("Database connection failed. Check db_connection.php and MySQL.");
}

// Support special characters safely.
$conn->set_charset("utf8mb4");
?>
