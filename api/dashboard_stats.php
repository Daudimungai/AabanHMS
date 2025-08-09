<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // Get total patients
    $stmt = $conn->query("SELECT COUNT(*) as total FROM patients");
    $total_patients = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Get total doctors
    $stmt = $conn->query("SELECT COUNT(*) as total FROM doctors");
    $total_doctors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Get today's appointments
    $stmt = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE DATE(appointment_date) = CURDATE()");
    $today_appointments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Return the statistics
    echo json_encode([
        'total_patients' => $total_patients,
        'total_doctors' => $total_doctors,
        'today_appointments' => $today_appointments
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?> 