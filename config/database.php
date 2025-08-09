<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// NOTE: This project uses MySQLi, not PDO. All database code expects a MySQLi connection.

// Database configuration constants
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'aabanhms');

// Create connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Test the connection
if ($conn->multi_query("SELECT 1") === TRUE) {
    echo "Database connection successful<br>"; // Debug line
} else {
    die("ERROR: Could not connect to database. " . $conn->error);
}
?> 