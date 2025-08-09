<?php
// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once '../config/database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'deleted' => false
];

// Check if the request is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

// Get and validate input data
$appointment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

// Validate appointment ID
if ($appointment_id <= 0) {
    $response['message'] = 'Invalid appointment ID';
    echo json_encode($response);
    exit;
}

try {
    // Check if appointment exists and is not already cancelled
    $check_query = "SELECT id, status FROM appointments WHERE id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param('i', $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $response['message'] = 'Appointment not found';
        echo json_encode($response);
        exit;
    }
    
    $appointment = $result->fetch_assoc();
    
    // Check if appointment is already cancelled
    if ($appointment['status'] === 'cancelled') {
        $response['message'] = 'This appointment is already cancelled';
        $response['deleted'] = true;
        echo json_encode($response);
        exit;
    }
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Option 1: Soft delete by updating status to 'cancelled'
        $update_query = "UPDATE appointments SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('i', $appointment_id);
        $update_result = $stmt->execute();
        
        if ($update_result) {
            // If you want to log this action in an audit table
            $log_query = "INSERT INTO appointment_audit_log (appointment_id, action, action_by, action_date) 
                         VALUES (?, 'cancelled', ?, NOW())";
            $stmt = $conn->prepare($log_query);
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
            $stmt->bind_param('ii', $appointment_id, $user_id);
            $stmt->execute();
            
            $conn->commit();
            
            $response['success'] = true;
            $response['deleted'] = true;
            $response['message'] = 'Appointment has been cancelled successfully';
        } else {
            throw new Exception('Failed to cancel appointment');
        }
        
        /* 
        // Option 2: Hard delete (uncomment if you prefer to delete the record completely)
        $delete_query = "DELETE FROM appointments WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param('i', $appointment_id);
        
        if ($stmt->execute()) {
            $conn->commit();
            $response['success'] = true;
            $response['deleted'] = true;
            $response['message'] = 'Appointment has been deleted successfully';
        } else {
            throw new Exception('Failed to delete appointment');
        }
        */
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    $response['message'] = 'An error occurred while cancelling the appointment: ' . $e->getMessage();
    
    // Log the error for debugging
    error_log('Error cancelling appointment #' . $appointment_id . ': ' . $e->getMessage());
}

// Return JSON response
echo json_encode($response);
?>
