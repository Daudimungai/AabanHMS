<?php
// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once '../config/database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'errors' => []
];

// Check if the request is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

// Get and validate input data
$patient_id = isset($_POST['patient_id']) ? trim($_POST['patient_id']) : '';
$doctor_id = isset($_POST['doctor_id']) ? trim($_POST['doctor_id']) : '';
$appointment_date = isset($_POST['appointment_date']) ? trim($_POST['appointment_date']) : '';
$appointment_time = isset($_POST['appointment_time']) ? trim($_POST['appointment_time']) : '';
$status = isset($_POST['status']) ? trim($_POST['status']) : 'scheduled';
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

// Validate required fields
$errors = [];

if (empty($patient_id)) {
    $errors['patient_id'] = 'Please select a patient';
}

if (empty($doctor_id)) {
    $errors['doctor_id'] = 'Please select a doctor';
}

if (empty($appointment_date)) {
    $errors['appointment_date'] = 'Please select an appointment date';
} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointment_date)) {
    $errors['appointment_date'] = 'Invalid date format';
} elseif (strtotime($appointment_date) < strtotime('today')) {
    $errors['appointment_date'] = 'Appointment date cannot be in the past';
}

if (empty($appointment_time)) {
    $errors['appointment_time'] = 'Please select an appointment time';
} elseif (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $appointment_time)) {
    $errors['appointment_time'] = 'Invalid time format';
}

if (empty($status) || !in_array($status, ['scheduled', 'completed', 'cancelled', 'no_show'])) {
    $status = 'scheduled';
}

// If there are validation errors, return them
if (!empty($errors)) {
    $response['errors'] = $errors;
    $response['message'] = 'Validation failed';
    echo json_encode($response);
    exit;
}

try {
    // Check for scheduling conflicts
    $conflict_query = "SELECT id FROM appointments 
                      WHERE doctor_id = ? 
                      AND appointment_date = ? 
                      AND appointment_time = ?
                      AND status != 'cancelled'
                      LIMIT 1";
    
    $stmt = $conn->prepare($conflict_query);
    $stmt->bind_param('iss', $doctor_id, $appointment_date, $appointment_time);
    $stmt->execute();
    $conflict = $stmt->get_result()->fetch_assoc();
    
    if ($conflict) {
        $response['message'] = 'The selected time slot is already booked. Please choose a different time.';
        $response['errors']['appointment_time'] = 'Time slot already booked';
        echo json_encode($response);
        exit;
    }
    
    // Insert the new appointment
    $insert_query = "INSERT INTO appointments 
                    (patient_id, doctor_id, appointment_date, appointment_time, status, reason, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param(
        'iisssss',
        $patient_id,
        $doctor_id,
        $appointment_date,
        $appointment_time,
        $status,
        $reason,
        $notes
    );
    
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Appointment scheduled successfully';
        $response['appointment_id'] = $stmt->insert_id;
    } else {
        throw new Exception('Failed to save appointment');
    }
    
} catch (Exception $e) {
    $response['message'] = 'An error occurred while saving the appointment: ' . $e->getMessage();
    if (strpos($e->getMessage(), 'foreign key constraint fails') !== false) {
        $response['message'] = 'Invalid patient or doctor selected';
    }
}

// Return JSON response
echo json_encode($response);
?>
