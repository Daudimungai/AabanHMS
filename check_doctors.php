<?php
// Start session and include required files
session_start();
require_once 'includes/config.php';
require_once 'includes/db_functions.php';

// Set content type to JSON
header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    // Check if user is logged in
    if (!isset($_SESSION['loggedin']) || !isset($_SESSION['id'])) {
        throw new Exception('User not logged in');
    }

    // Create database connection
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    // Check tables
    $tables = $conn->query("SHOW TABLES")->fetch_all(MYSQLI_NUM);
    $tableNames = array_column($tables, 0);
    
    $response['tables'] = $tableNames;
    
    // Check users table structure
    if (in_array('users', $tableNames)) {
        $columns = $conn->query("SHOW COLUMNS FROM users")->fetch_all(MYSQLI_ASSOC);
        $response['users_columns'] = $columns;
        
        // Check for doctor users
        $doctors = $conn->query("SELECT * FROM users WHERE role = 'doctor' OR user_type = 'doctor' LIMIT 5");
        if ($doctors) {
            $response['doctors'] = $doctors->fetch_all(MYSQLI_ASSOC);
        } else {
            $response['doctors_error'] = $conn->error;
        }
    }
    
    // Check doctors table if it exists
    if (in_array('doctors', $tableNames)) {
        $doctor_columns = $conn->query("SHOW COLUMNS FROM doctors")->fetch_all(MYSQLI_ASSOC);
        $response['doctors_columns'] = $doctor_columns;
        
        $doctor_data = $conn->query("SELECT * FROM doctors LIMIT 5");
        if ($doctor_data) {
            $response['doctors_data'] = $doctor_data->fetch_all(MYSQLI_ASSOC);
        }
    }
    
    $response['success'] = true;
    $response['message'] = 'Diagnostic data retrieved successfully';
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
    if (isset($conn) && $conn->error) {
        $response['mysql_error'] = $conn->error;
    }
}

// Output the response
echo json_encode($response, JSON_PRETTY_PRINT);
