<?php
// Display all errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Testing Database Setup</h2>";

// Test database connection
echo "<h3>Testing Database Connection:</h3>";
require_once 'config/database.php';
echo "Database connection successful!<br><br>";

// Test users table
echo "<h3>Testing Users Table:</h3>";
try {
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "Users table exists.<br>";
        
        // Check if admin user exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            echo "Admin user exists.<br>";
        } else {
            echo "Admin user does not exist. Creating admin user...<br>";
            require_once 'config/create_admin.php';
        }
    } else {
        echo "Users table does not exist. Please run the database.sql script first.<br>";
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

// Test other required tables
echo "<h3>Testing Required Tables:</h3>";
$required_tables = ['patients', 'doctors', 'appointments', 'bills'];
foreach ($required_tables as $table) {
    try {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "$table table exists.<br>";
        } else {
            echo "$table table does not exist.<br>";
        }
    } catch(PDOException $e) {
        echo "Error checking $table table: " . $e->getMessage() . "<br>";
    }
}

echo "<br><a href='login.php'>Go to Login Page</a>";
?> 