<?php
// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Include required files
require_once '../includes/config.php';
require_once '../includes/db_functions.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/api_errors.log');

// Create logs directory if it doesn't exist
if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0777, true);
}

// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['loggedin']) || !isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    // Get the request method
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Log the request for debugging
    error_log('Request Method: ' . $method);
    error_log('Request Data: ' . print_r($_REQUEST, true));
    
    // Handle different request methods
    switch ($method) {
        case 'POST':
            // Get the raw POST data
            $rawData = file_get_contents('php://input');
            error_log('Raw POST data: ' . $rawData);
            
            $data = json_decode($rawData, true);
            
            // If JSON parsing failed, try getting form data
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log('JSON decode error: ' . json_last_error_msg());
                $data = $_POST;
                error_log('Using form data: ' . print_r($data, true));
            }
            
            // Check if action is set
            if (!isset($data['action'])) {
                $errorMsg = 'No action specified in request data: ' . print_r($data, true);
                error_log($errorMsg);
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No action specified', 'debug' => $data]);
                exit;
            }
            
            // Log the action being performed
            error_log('Processing action: ' . $data['action']);
            error_log('Action data: ' . print_r($data, true));
            
            // Handle different actions
            switch ($data['action']) {
                case 'add':
                case 'edit':
                    // Validate required fields including end_time which is NOT NULL in the database
                    $required = ['patient_id', 'doctor_id', 'appointment_date', 'start_time', 'end_time'];
                    $missing = [];
                    
                    foreach ($required as $field) {
                        if (!isset($data[$field]) || $data[$field] === '') {
                            $missing[] = $field;
                        }
                    }
                    
                    if (!empty($missing)) {
                        $errorMsg = 'Missing required fields: ' . implode(', ', $missing);
                        error_log($errorMsg);
                        http_response_code(400);
                        echo json_encode([
                            'success' => false, 
                            'message' => $errorMsg,
                            'missing_fields' => $missing,
                            'received_data' => $data
                        ]);
                        exit;
                    }
                    
                    try {
                        // Prepare data with validation
                        $patient_id = filter_var($data['patient_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        $doctor_id = filter_var($data['doctor_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        
                        if (!$patient_id || !$doctor_id) {
                            throw new Exception('Invalid patient or doctor ID');
                        }
                        
                        // Validate and format date and time
                        $appointment_date = date('Y-m-d', strtotime($data['appointment_date']));
                        if ($appointment_date === false) {
                            throw new Exception('Invalid appointment date format');
                        }
                        
                        $start_time = date('H:i:s', strtotime($data['start_time']));
                        if ($start_time === false) {
                            throw new Exception('Invalid start time format');
                        }
                        
                        // Ensure end_time is properly formatted and not empty
                        $end_time = !empty($data['end_time']) ? "'" . date('H:i:s', strtotime($data['end_time'])) . "'" : "'23:59:59'"; // Default to end of day if not provided
                        $status = !empty($data['status']) ? "'" . $conn->real_escape_string($data['status']) . "'" : "'scheduled'";
                        $reason = !empty($data['reason']) ? "'" . $conn->real_escape_string($data['reason']) . "'" : 'NULL';
                        $notes = !empty($data['notes']) ? "'" . $conn->real_escape_string($data['notes']) . "'" : 'NULL';
                        
                        error_log("Processed data - Patient: $patient_id, Doctor: $doctor_id, Date: $appointment_date, Start: $start_time");
                        
                        if ($data['action'] === 'add') {
                            // Insert new appointment
                            $query = "INSERT INTO appointments (
                                patient_id, doctor_id, appointment_date, 
                                start_time, end_time, status, 
                                reason, notes, created_at, updated_at
                            ) VALUES (
                                $patient_id, $doctor_id, '$appointment_date', 
                                '$start_time', $end_time, $status, 
                                $reason, $notes, NOW(), NOW()
                            )";
                            $message = 'Appointment added successfully';
                            error_log("Insert query: $query");
                        } else {
                            // Update existing appointment
                            if (empty($data['id'])) {
                                throw new Exception('Appointment ID is required for update');
                            }
                            $id = intval($data['id']);
                            $query = "UPDATE appointments SET 
                                patient_id = $patient_id,
                                doctor_id = $doctor_id,
                                appointment_date = '$appointment_date',
                                start_time = '$start_time',
                                end_time = $end_time,
                                status = $status,
                                reason = $reason,
                                notes = $notes,
                                updated_at = NOW()
                                WHERE id = $id";
                            $message = 'Appointment updated successfully';
                            error_log("Update query: $query");
                        }
                    
                        // Execute query
                        error_log("Executing query: " . $query);
                        $result = $conn->query($query);
                        
                        if ($result === false) {
                            $errorMsg = 'Database error: ' . $conn->error . ' (Error #' . $conn->errno . ')';
                            error_log($errorMsg);
                            throw new Exception($errorMsg);
                        }
                        
                        $response = ['success' => true, 'message' => $message];
                        
                        if ($data['action'] === 'add') {
                            $appointment_id = $conn->insert_id;
                            $response['id'] = $appointment_id;
                            error_log("Appointment created with ID: $appointment_id");
                        }
                        
                        echo json_encode($response);
                        
                    } catch (Exception $e) {
                        $errorMsg = 'Error processing appointment: ' . $e->getMessage();
                        error_log($errorMsg);
                        http_response_code(500);
                        echo json_encode([
                            'success' => false, 
                            'message' => $errorMsg,
                            'error_details' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                    }
                    break;
                    
                case 'delete':
                    if (empty($data['id'])) {
                        echo json_encode(['success' => false, 'message' => 'Appointment ID is required']);
                        exit;
                    }
                    
                    $id = intval($data['id']);
                    $query = "DELETE FROM appointments WHERE id = $id";
                    
                    if ($conn->query($query)) {
                        echo json_encode(['success' => true, 'message' => 'Appointment deleted successfully']);
                    } else {
                        throw new Exception("Failed to delete appointment: " . $conn->error);
                    }
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
                    break;
            }
            break;
            
        case 'GET':
            // Get single appointment by ID
            if (isset($_GET['id'])) {
                $id = intval($_GET['id']);
                $query = "SELECT a.*, 
                                 p.first_name as patient_first_name, 
                                 p.last_name as patient_last_name,
                                 d.first_name as doctor_first_name,
                                 d.last_name as doctor_last_name
                          FROM appointments a
                          JOIN users p ON a.patient_id = p.id
                          JOIN users d ON a.doctor_id = d.id
                          WHERE a.id = $id";
                
                $result = $conn->query($query);
                if ($result && $result->num_rows > 0) {
                    $appointment = $result->fetch_assoc();
                    echo json_encode(['success' => true, 'data' => $appointment]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Appointment not found']);
                }
            } else {
                // Get all appointments with pagination
                $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
                $per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
                $offset = ($page - 1) * $per_page;
                
                // Build base query
                $query = "SELECT SQL_CALC_FOUND_ROWS 
                                 a.*, 
                                 CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                                 CONCAT(d.first_name, ' ', d.last_name) as doctor_name
                          FROM appointments a
                          JOIN users p ON a.patient_id = p.id
                          JOIN users d ON a.doctor_id = d.id";
                
                // Add filters
                $where = [];
                if (isset($_GET['status'])) {
                    $status = $conn->real_escape_string($_GET['status']);
                    $where[] = "a.status = '$status'";
                }
                if (isset($_GET['doctor_id'])) {
                    $doctor_id = intval($_GET['doctor_id']);
                    $where[] = "a.doctor_id = $doctor_id";
                }
                if (isset($_GET['patient_id'])) {
                    $patient_id = intval($_GET['patient_id']);
                    $where[] = "a.patient_id = $patient_id";
                }
                if (isset($_GET['date_from'])) {
                    $date_from = $conn->real_escape_string($_GET['date_from']);
                    $where[] = "a.appointment_date >= '$date_from'";
                }
                if (isset($_GET['date_to'])) {
                    $date_to = $conn->real_escape_string($_GET['date_to']);
                    $where[] = "a.appointment_date <= '$date_to'";
                }
                
                if (!empty($where)) {
                    $query .= " WHERE " . implode(' AND ', $where);
                }
                
                // Add sorting
                $sort_column = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'a.appointment_date';
                $sort_order = isset($_GET['order']) && strtoupper($_GET['order']) === 'ASC' ? 'ASC' : 'DESC';
                $query .= " ORDER BY $sort_column $sort_order";
                
                // Add pagination
                $query .= " LIMIT $offset, $per_page";
                
                // Execute query
                $result = $conn->query($query);
                $appointments = [];
                
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $appointments[] = $row;
                    }
                    
                    // Get total count
                    $total_result = $conn->query("SELECT FOUND_ROWS() as total");
                    $total = $total_result->fetch_assoc()['total'];
                    
                    echo json_encode([
                        'success' => true,
                        'data' => $appointments,
                        'total' => $total,
                        'page' => $page,
                        'per_page' => $per_page,
                        'total_pages' => ceil($total / $per_page)
                    ]);
                } else {
                    throw new Exception("Failed to fetch appointments: " . $conn->error);
                }
            }
            break;
            
        case 'OPTIONS':
            // Pre-flight request
            http_response_code(200);
            break;
            
        default:
            http_response_code(405); // Method Not Allowed
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Appointment API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred',
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
