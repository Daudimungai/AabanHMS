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
    // Get recent appointments
    $stmt = $conn->query("
        SELECT 
            a.appointment_date,
            p.first_name as patient_name,
            d.first_name as doctor_name,
            'appointment' as type
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        ORDER BY a.appointment_date DESC
        LIMIT 5
    ");
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format activities
    $activities = array_map(function($appointment) {
        return [
            'time' => date('M d, Y H:i', strtotime($appointment['appointment_date'])),
            'text' => "Appointment scheduled for {$appointment['patient_name']} with Dr. {$appointment['doctor_name']}"
        ];
    }, $appointments);

    // Return the activities
    echo json_encode(['activities' => $activities]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?> 