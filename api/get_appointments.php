<?php
// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once '../config/database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'appointments' => [],
    'total' => 0,
    'total_pages' => 0,
    'current_page' => 1
];

try {
    // Get pagination parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = 10; // Number of records per page
    $offset = ($page - 1) * $per_page;
    
    // Get search term
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Check if user is logged in
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'] ?? 'patient';

    // Build the base query
    $query = "SELECT SQL_CALC_FOUND_ROWS 
                a.id, 
                a.patient_id, 
                a.doctor_id, 
                a.appointment_date, 
                a.appointment_time, 
                a.status, 
                a.reason, 
                a.notes,
                CONCAT(up.first_name, ' ', up.last_name) as patient_name,
                CONCAT(ud.first_name, ' ', ud.last_name) as doctor_name,
                ud.specialization
              FROM appointments a
              JOIN users up ON a.patient_id = up.id
              JOIN users ud ON a.doctor_id = ud.id";
              
    // Add role-based filtering
    $where = [];
    $params = [];
    $types = '';
    
    if ($user_role === 'patient') {
        $where[] = "a.patient_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    } elseif ($user_role === 'doctor') {
        $where[] = "a.doctor_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }
    
    // Add search conditions if search term exists
    $where = [];
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $searchTerm = "%$search%";
        $where[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR d.first_name LIKE ? OR d.last_name LIKE ? OR a.reason LIKE ? OR a.notes LIKE ?)";
        $params = array_merge($params, array_fill(0, 6, $searchTerm));
        $types .= str_repeat('s', 6);
    }
    
    // Add WHERE clause if conditions exist
    if (!empty($where)) {
        $query .= " WHERE " . implode(' AND ', $where);
    }
    
    // Add ordering and pagination
    $query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT ? OFFSET ?";
    $params[] = $per_page;
    $params[] = $offset;
    $types .= 'ii';
    
    // Prepare and execute the query
    $stmt = $conn->prepare($query);
    
    // Bind parameters if they exist
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Fetch appointments
    $appointments = [];
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
    
    // Get total count
    $total_result = $conn->query("SELECT FOUND_ROWS() as total");
    $total = $total_result->fetch_assoc()['total'];
    $total_pages = ceil($total / $per_page);
    
    // Prepare response
    $response['success'] = true;
    $response['appointments'] = $appointments;
    $response['total'] = $total;
    $response['total_pages'] = $total_pages;
    $response['current_page'] = $page;
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

// Return JSON response
echo json_encode($response);
?>
