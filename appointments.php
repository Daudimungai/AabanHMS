 <?php
session_start();

// Check if the user is logged in and has appropriate role
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Check if user is admin, doctor, or staff
$user_role = $_SESSION['role'] ?? 'guest';
$is_admin = ($user_role === 'admin');
$is_staff = in_array($user_role, ['admin', 'doctor', 'nurse', 'receptionist']);

if (!$is_staff) {
    header("location: login.php");
    exit;
}

require_once "includes/db_functions.php";

// Process delete request
if(isset($_GET["delete"]) && !empty(trim($_GET["delete"]))){
    try {
        $appointment_id = (int)$_GET["delete"];
        $result = dbQuery("DELETE FROM appointments WHERE id = ?", [$appointment_id], 'i');
        if ($result !== false) {
            header("location: appointments.php?success=Appointment deleted successfully");
            exit();
        } else {
            $error_message = "Error deleting appointment.";
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

$success_message = $_GET['success'] ?? '';
$error_message = '';

// Process form submission for new appointment
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $patient_id = $doctor_id = $appointment_date = $start_time = $end_time = $status = $notes = "";
    $patient_id_err = $doctor_id_err = $appointment_date_err = $start_time_err = $end_time_err = $status_err = "";
    
    // Validate patient
    if(empty(trim($_POST["patient_id"]))){
        $patient_id_err = "Please select a patient.";
    } else{
        $patient_id = trim($_POST["patient_id"]);
    }
    
    // Validate doctor
    if(empty(trim($_POST["doctor_id"]))){
        $doctor_id_err = "Please select a doctor.";
    } else{
        $doctor_id = trim($_POST["doctor_id"]);
    }
    
    // Validate appointment date
    if(empty(trim($_POST["appointment_date"]))){
        $appointment_date_err = "Please select an appointment date.";
    } else{
        $appointment_date = trim($_POST["appointment_date"]);
    }
    
    // Validate start time
    if(empty(trim($_POST["start_time"]))){
        $start_time_err = "Please select a start time.";
    } else{
        $start_time = trim($_POST["start_time"]);
    }
    
    // Validate end time
    if(empty(trim($_POST["end_time"]))){
        $end_time_err = "Please select an end time.";
    } else{
        $end_time = trim($_POST["end_time"]);
    }
    
    // Validate status
    if(empty(trim($_POST["status"]))){
        $status_err = "Please select a status.";
    } else{
        $status = trim($_POST["status"]);
    }
    
    // Get notes
    $notes = trim($_POST["notes"] ?? "");
    
    // Check input errors before inserting
    if(empty($patient_id_err) && empty($doctor_id_err) && empty($appointment_date_err) && 
       empty($start_time_err) && empty($end_time_err) && empty($status_err)){
        try {
            $result = dbQuery(
                "INSERT INTO appointments (patient_id, doctor_id, appointment_date, start_time, end_time, status, notes, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                [$patient_id, $doctor_id, $appointment_date, $start_time, $end_time, $status, $notes],
                'iisssss'
            );
            
            if ($result !== false) {
                header("location: appointments.php?success=Appointment created successfully");
                exit();
    } else {
                $error_message = "Error creating appointment.";
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get all appointments
try {
        $appointments = dbQuery(
            "SELECT a.*, 
                    COALESCE(CONCAT(p.first_name, ' ', p.last_name), p.username) as patient_name,
                    COALESCE(CONCAT(d.first_name, ' ', d.last_name), d.username) as doctor_name,
                DATE_FORMAT(a.appointment_date, '%b %e, %Y') as formatted_date,
                    TIME_FORMAT(a.start_time, '%h:%i %p') as formatted_start_time,
                    TIME_FORMAT(a.end_time, '%h:%i %p') as formatted_end_time
             FROM appointments a
             JOIN users p ON a.patient_id = p.id
         LEFT JOIN users d ON a.doctor_id = d.id
             ORDER BY a.appointment_date DESC, a.start_time DESC"
        );
} catch (Exception $e) {
    $error_message = "Error fetching appointments: " . $e->getMessage();
    $appointments = [];
}

// Get all patients for dropdown
try {
    $patients = dbQuery(
        "SELECT id, first_name, last_name FROM users WHERE role = 'patient' ORDER BY first_name, last_name"
    );
} catch (Exception $e) {
    $error_message = "Error fetching patients: " . $e->getMessage();
    $patients = [];
}

// Get all doctors for dropdown
try {
    $doctors = dbQuery(
        "SELECT id, first_name, last_name FROM users WHERE role = 'doctor' ORDER BY first_name, last_name"
    );
} catch (Exception $e) {
    $error_message = "Error fetching doctors: " . $e->getMessage();
    $doctors = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments Management - AabanHMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .appointments-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .appointments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .appointments-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .appointments-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn-primary { background-color: #007bff; color: white; }
        .btn-danger { background-color: #dc3545; color: white; }
        .btn-success { background-color: #28a745; color: white; }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .text-danger { color: #dc3545; }
    </style>
</head>
<body>
    <div class="appointments-container">
        <div class="appointments-header">
            <h1><i class="fas fa-calendar-check"></i> Appointments Management</h1>
            <a href="admin/dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Add New Appointment Form -->
        <div class="appointments-form">
            <h3><i class="fas fa-plus"></i> Add New Appointment</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_id">Patient *</label>
                        <select name="patient_id" id="patient_id" class="form-control" required>
                            <option value="">Select Patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>">
                                    <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($patient_id_err)): ?>
                            <span class="text-danger"><?php echo $patient_id_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="doctor_id">Doctor *</label>
                        <select name="doctor_id" id="doctor_id" class="form-control" required>
                            <option value="">Select Doctor</option>
                            <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['id']; ?>">
                                    <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($doctor_id_err)): ?>
                            <span class="text-danger"><?php echo $doctor_id_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="appointment_date">Appointment Date *</label>
                        <input type="date" name="appointment_date" id="appointment_date" class="form-control" required>
                        <?php if (!empty($appointment_date_err)): ?>
                            <span class="text-danger"><?php echo $appointment_date_err; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_time">Start Time *</label>
                        <input type="time" name="start_time" id="start_time" class="form-control" required>
                        <?php if (!empty($start_time_err)): ?>
                            <span class="text-danger"><?php echo $start_time_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_time">End Time *</label>
                        <input type="time" name="end_time" id="end_time" class="form-control" required>
                        <?php if (!empty($end_time_err)): ?>
                            <span class="text-danger"><?php echo $end_time_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="no_show">No Show</option>
                        </select>
                        <?php if (!empty($status_err)): ?>
                            <span class="text-danger"><?php echo $status_err; ?></span>
                        <?php endif; ?>
                                </div>
                            </div>
                
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="notes" class="form-control" rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Appointment
                </button>
            </form>
                        </div>
        
        <!-- Appointments Table -->
        <div class="appointments-table">
            <h3><i class="fas fa-list"></i> All Appointments</h3>
            <?php if (!empty($appointments)): ?>
                            <div class="table-responsive">
                    <table class="table">
                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Patient</th>
                                            <th>Doctor</th>
                                            <th>Date</th>
                                            <th>Start Time</th>
                                            <th>End Time</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                            $counter = 1;
                            foreach ($appointments as $appointment): 
                            ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['doctor_name'] ?? 'Not assigned'); ?></td>
                                    <td><?php echo $appointment['formatted_date']; ?></td>
                                    <td><?php echo $appointment['formatted_start_time']; ?></td>
                                    <td><?php echo $appointment['formatted_end_time']; ?></td>
                                    <td><?php echo ucwords(str_replace('_', ' ', $appointment['status'])); ?></td>
                                    <td>
                                        <a href="edit_appointment.php?id=<?php echo $appointment['id']; ?>" class="btn btn-success">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $appointment['id']; ?>" class="btn btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this appointment?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                                    </tbody>
                                </table>
                </div>
            <?php else: ?>
                <p class="text-muted">No appointments found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>