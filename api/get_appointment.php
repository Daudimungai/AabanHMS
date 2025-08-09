<?php
// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once '../config/database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'appointment' => null
];

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $response['message'] = 'Invalid appointment ID';
    echo json_encode($response);
    exit;
}

$appointment_id = (int)$_GET['id'];

try {
    // Prepare and execute the query
    $query = "SELECT 
                a.*,
                CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                p.date_of_birth,
                p.gender,
                p.phone as patient_phone,
                p.address as patient_address,
                p.blood_group,
                CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
                d.specialization,
                d.qualification,
                d.phone as doctor_phone,
                d.email as doctor_email,
                d.consultation_fee
              FROM appointments a
              JOIN patients p ON a.patient_id = p.id
              JOIN doctors d ON a.doctor_id = d.id
              WHERE a.id = ?
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $appointment = $result->fetch_assoc();
        
        // Format date and time for display
        $appointment['formatted_date'] = date('F j, Y', strtotime($appointment['appointment_date']));
        $appointment['formatted_time'] = date('h:i A', strtotime($appointment['appointment_time']));
        $appointment['formatted_created_at'] = date('F j, Y \a\t h:i A', strtotime($appointment['created_at']));
        $appointment['formatted_updated_at'] = date('F j, Y \a\t h:i A', strtotime($appointment['updated_at']));
        
        // Calculate patient age
        if (!empty($appointment['date_of_birth'])) {
            $dob = new DateTime($appointment['date_of_birth']);
            $today = new DateTime();
            $age = $today->diff($dob)->y;
            $appointment['patient_age'] = $age;
        }
        
        $response['success'] = true;
        $response['appointment'] = $appointment;
    } else {
        $response['message'] = 'Appointment not found';
    }
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

// Return JSON response
echo json_encode($response);
?>
