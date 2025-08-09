<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Initialize variables
$patient_id = $doctor_id = $appointment_date = $appointment_time = $status = "";
$patient_id_err = $doctor_id_err = $appointment_date_err = $appointment_time_err = $status_err = "";

// Process form data when form is submitted
if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    // Get URL parameter
    $id = trim($_GET["id"]);
    
    // Prepare a select statement
    $sql = "SELECT * FROM appointments WHERE id = ?";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "i", $param_id);
        $param_id = $id;
        
        if(mysqli_stmt_execute($stmt)){
            $result = mysqli_stmt_get_result($stmt);
    
            if(mysqli_num_rows($result) == 1){
                $row = mysqli_fetch_array($result);
                
                $patient_id = $row["patient_id"];
                $doctor_id = $row["doctor_id"];
                $appointment_date = $row["appointment_date"];
                $appointment_time = $row["appointment_time"];
                $status = $row["status"];
            } else{
                header("location: error.php");
                exit();
            }
        } else{
            echo "Oops! Something went wrong. Please try again later.";
        }
        mysqli_stmt_close($stmt);
    }
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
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
    
    // Validate date
    if(empty(trim($_POST["appointment_date"]))){
        $appointment_date_err = "Please select a date.";
    } else{
        $appointment_date = trim($_POST["appointment_date"]);
    }
    
    // Validate time
    if(empty(trim($_POST["appointment_time"]))){
        $appointment_time_err = "Please select a time.";
    } else{
        $appointment_time = trim($_POST["appointment_time"]);
    }
    
    // Validate status
    if(empty(trim($_POST["status"]))){
        $status_err = "Please select a status.";
    } else{
        $status = trim($_POST["status"]);
    }
    
    // Check for scheduling conflicts (excluding current appointment)
    if(empty($patient_id_err) && empty($doctor_id_err) && empty($appointment_date_err) && empty($appointment_time_err)){
        $sql = "SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Cancelled' AND id != ?";
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "issi", $param_doctor_id, $param_date, $param_time, $param_id);
            $param_doctor_id = $doctor_id;
            $param_date = $appointment_date;
            $param_time = $appointment_time;
            $param_id = $id;
            
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                if(mysqli_stmt_num_rows($stmt) > 0){
                    $appointment_time_err = "This time slot is already booked for the selected doctor.";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    // Check input errors before updating
    if(empty($patient_id_err) && empty($doctor_id_err) && empty($appointment_date_err) && empty($appointment_time_err) && empty($status_err)){
        $sql = "UPDATE appointments SET patient_id=?, doctor_id=?, appointment_date=?, appointment_time=?, status=? WHERE id=?";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "iisssi", $param_patient_id, $param_doctor_id, $param_date, $param_time, $param_status, $param_id);
            
            $param_patient_id = $patient_id;
            $param_doctor_id = $doctor_id;
            $param_date = $appointment_date;
            $param_time = $appointment_time;
            $param_status = $status;
            $param_id = $id;
            
            if(mysqli_stmt_execute($stmt)){
                header("location: appointments.php");
                exit();
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    mysqli_close($conn);
}

// Get all patients for dropdown
$sql = "SELECT id, first_name, last_name FROM patients ORDER BY first_name, last_name";
$patients = mysqli_query($conn, $sql);

// Get all doctors for dropdown
$sql = "SELECT id, first_name, last_name, specialization FROM doctors ORDER BY first_name, last_name";
$doctors = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment - Aadan Hospital Management System</title>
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
        <div class="form-container">
            <h2>Edit Appointment</h2>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $id); ?>" method="post">
                <div class="form-group">
                    <label>Patient</label>
                    <select name="patient_id" class="form-control <?php echo (!empty($patient_id_err)) ? 'is-invalid' : ''; ?>">
                        <option value="">Select Patient</option>
                        <?php while($patient = mysqli_fetch_array($patients)): ?>
                        <option value="<?php echo $patient["id"]; ?>" <?php echo ($patient["id"] == $patient_id) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($patient["first_name"] . " " . $patient["last_name"]); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <span class="invalid-feedback"><?php echo $patient_id_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Doctor</label>
                    <select name="doctor_id" class="form-control <?php echo (!empty($doctor_id_err)) ? 'is-invalid' : ''; ?>">
                        <option value="">Select Doctor</option>
                        <?php while($doctor = mysqli_fetch_array($doctors)): ?>
                        <option value="<?php echo $doctor["id"]; ?>" <?php echo ($doctor["id"] == $doctor_id) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($doctor["first_name"] . " " . $doctor["last_name"] . " (" . $doctor["specialization"] . ")"); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <span class="invalid-feedback"><?php echo $doctor_id_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="appointment_date" class="form-control <?php echo (!empty($appointment_date_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $appointment_date; ?>" min="<?php echo date('Y-m-d'); ?>">
                    <span class="invalid-feedback"><?php echo $appointment_date_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Time</label>
                    <input type="time" name="appointment_time" class="form-control <?php echo (!empty($appointment_time_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $appointment_time; ?>">
                    <span class="invalid-feedback"><?php echo $appointment_time_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control <?php echo (!empty($status_err)) ? 'is-invalid' : ''; ?>">
                        <option value="">Select Status</option>
                        <option value="Scheduled" <?php echo ($status == "Scheduled") ? "selected" : ""; ?>>Scheduled</option>
                        <option value="Completed" <?php echo ($status == "Completed") ? "selected" : ""; ?>>Completed</option>
                        <option value="Cancelled" <?php echo ($status == "Cancelled") ? "selected" : ""; ?>>Cancelled</option>
                    </select>
                    <span class="invalid-feedback"><?php echo $status_err; ?></span>
                </div>
                
                <div class="form-group">
                    <input type="submit" class="btn btn-primary" value="Update">
                    <a href="appointments.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 