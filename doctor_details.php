<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Check if doctor ID is provided
if(!isset($_GET["id"]) || empty(trim($_GET["id"]))){
    header("location: doctors.php");
    exit;
}

$id = trim($_GET["id"]);

// Get doctor information
$sql = "SELECT * FROM doctors WHERE id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        if(mysqli_num_rows($result) == 1){
            $doctor = mysqli_fetch_array($result);
        } else{
            header("location: error.php");
            exit();
        }
    } else{
        echo "Oops! Something went wrong. Please try again later.";
    }
    mysqli_stmt_close($stmt);
}

// Get doctor's appointments
$sql = "SELECT a.*, p.first_name as patient_first_name, p.last_name as patient_last_name 
        FROM appointments a 
        JOIN patients p ON a.patient_id = p.id 
        WHERE a.doctor_id = ? 
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $appointments = mysqli_stmt_get_result($stmt);
    } else{
        echo "Oops! Something went wrong. Please try again later.";
    }
    mysqli_stmt_close($stmt);
}

// Get doctor's patients
$sql = "SELECT DISTINCT p.* 
        FROM patients p 
        JOIN appointments a ON p.id = a.patient_id 
        WHERE a.doctor_id = ? 
        ORDER BY p.first_name, p.last_name";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $patients = mysqli_stmt_get_result($stmt);
    } else{
        echo "Oops! Something went wrong. Please try again later.";
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Details - Aadan Hospital Management System</title>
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
        <div class="doctor-details">
            <div class="details-section">
                <h2>Doctor Information</h2>
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Name:</label>
                        <span><?php echo htmlspecialchars($doctor["first_name"] . " " . $doctor["last_name"]); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Specialization:</label>
                        <span><?php echo htmlspecialchars($doctor["specialization"]); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Qualification:</label>
                        <span><?php echo htmlspecialchars($doctor["qualification"]); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Experience:</label>
                        <span><?php echo htmlspecialchars($doctor["experience_years"]); ?> years</span>
                    </div>
                    <div class="detail-item">
                        <label>Phone:</label>
                        <span><?php echo htmlspecialchars($doctor["phone"]); ?></span>
                    </div>
                </div>
                <div class="action-buttons">
                    <a href="edit_doctor.php?id=<?php echo $id; ?>" class="btn btn-primary">Edit Information</a>
                    <a href="doctors.php" class="btn btn-secondary">Back to Doctors</a>
                </div>
            </div>

            <div class="details-section">
                <h2>Upcoming Appointments</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($appointment = mysqli_fetch_array($appointments)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($appointment["appointment_date"]); ?></td>
                                <td><?php echo htmlspecialchars($appointment["appointment_time"]); ?></td>
                                <td>
                                    <a href="patient_details.php?id=<?php echo $appointment["patient_id"]; ?>">
                                        <?php echo htmlspecialchars($appointment["patient_first_name"] . " " . $appointment["patient_last_name"]); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($appointment["status"]); ?></td>
                                <td>
                                    <a href="edit_appointment.php?id=<?php echo $appointment["id"]; ?>" class="btn btn-sm btn-primary">Edit</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="details-section">
                <h2>Patient List</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Age</th>
                                <th>Gender</th>
                                <th>Phone</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($patient = mysqli_fetch_array($patients)): ?>
                            <tr>
                                <td>
                                    <a href="patient_details.php?id=<?php echo $patient["id"]; ?>">
                                        <?php echo htmlspecialchars($patient["first_name"] . " " . $patient["last_name"]); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($patient["age"]); ?></td>
                                <td><?php echo htmlspecialchars($patient["gender"]); ?></td>
                                <td><?php echo htmlspecialchars($patient["phone"]); ?></td>
                                <td>
                                    <a href="patient_details.php?id=<?php echo $patient["id"]; ?>" class="btn btn-sm btn-primary">View Details</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 