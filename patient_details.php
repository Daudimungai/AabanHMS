<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Check if patient ID is provided
if(!isset($_GET["id"]) || empty(trim($_GET["id"]))){
    header("location: patients.php");
    exit();
}

$id = trim($_GET["id"]);

// Get patient information
$sql = "SELECT * FROM patients WHERE id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        if(mysqli_num_rows($result) == 1){
            $patient = mysqli_fetch_array($result);
        } else{
            header("location: patients.php");
            exit();
        }
    } else{
        echo "Oops! Something went wrong. Please try again later.";
    }
    mysqli_stmt_close($stmt);
}

// Get patient's appointments
$appointments = array();
$sql = "SELECT a.*, d.first_name as doctor_first_name, d.last_name as doctor_last_name 
        FROM appointments a 
        LEFT JOIN doctors d ON a.doctor_id = d.id 
        WHERE a.patient_id = ? 
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($result)){
            $appointments[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

// Get patient's medical records
$medical_records = array();
$sql = "SELECT mr.*, d.first_name as doctor_first_name, d.last_name as doctor_last_name 
        FROM medical_records mr 
        LEFT JOIN doctors d ON mr.doctor_id = d.id 
        WHERE mr.patient_id = ? 
        ORDER BY mr.record_date DESC";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($result)){
            $medical_records[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

// Get patient's billing history
$billing_history = array();
$sql = "SELECT b.*, a.appointment_date 
        FROM billing b 
        LEFT JOIN appointments a ON b.appointment_id = a.id 
        WHERE b.patient_id = ? 
        ORDER BY b.created_at DESC";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($result)){
            $billing_history[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details - Aadan Hospital Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">Aadan Hospital Management System</div>
        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="billing.php">Billing</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="patient-details">
            <h2>Patient Details</h2>
            
            <div class="details-section">
                <h3>Personal Information</h3>
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Name:</label>
                        <span><?php echo $patient['first_name'] . ' ' . $patient['last_name']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Date of Birth:</label>
                        <span><?php echo $patient['date_of_birth']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Gender:</label>
                        <span><?php echo $patient['gender']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Phone:</label>
                        <span><?php echo $patient['phone']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Address:</label>
                        <span><?php echo $patient['address']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Blood Group:</label>
                        <span><?php echo $patient['blood_group']; ?></span>
                    </div>
                </div>
            </div>

            <div class="details-section">
                <h3>Appointment History</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Doctor</th>
                                <th>Status</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($appointments as $appointment): ?>
                            <tr>
                                <td><?php echo $appointment['appointment_date']; ?></td>
                                <td><?php echo $appointment['appointment_time']; ?></td>
                                <td><?php echo $appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']; ?></td>
                                <td><?php echo $appointment['status']; ?></td>
                                <td><?php echo $appointment['reason']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="details-section">
                <h3>Medical Records</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Doctor</th>
                                <th>Diagnosis</th>
                                <th>Prescription</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($medical_records as $record): ?>
                            <tr>
                                <td><?php echo $record['record_date']; ?></td>
                                <td><?php echo $record['doctor_first_name'] . ' ' . $record['doctor_last_name']; ?></td>
                                <td><?php echo $record['diagnosis']; ?></td>
                                <td><?php echo $record['prescription']; ?></td>
                                <td><?php echo $record['notes']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="details-section">
                <h3>Billing History</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Appointment Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($billing_history as $bill): ?>
                            <tr>
                                <td><?php echo $bill['created_at']; ?></td>
                                <td><?php echo $bill['appointment_date']; ?></td>
                                <td>$<?php echo number_format($bill['amount'], 2); ?></td>
                                <td><?php echo $bill['payment_status']; ?></td>
                                <td><?php echo $bill['payment_date']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="action-buttons">
                <a href="edit_patient.php?id=<?php echo $id; ?>" class="btn btn-primary">Edit Patient</a>
                <a href="patients.php" class="btn btn-secondary">Back to Patients</a>
            </div>
        </div>
    </div>
</body>
</html> 