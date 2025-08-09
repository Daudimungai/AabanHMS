<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Initialize variables
$patient_id = $amount = $description = $payment_status = "";
$patient_id_err = $amount_err = $description_err = $payment_status_err = "";

// Process form data when form is submitted
if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    // Get URL parameter
    $id = trim($_GET["id"]);
    
    // Prepare a select statement
    $sql = "SELECT * FROM bills WHERE id = ?";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "i", $param_id);
        $param_id = $id;
        
        if(mysqli_stmt_execute($stmt)){
            $result = mysqli_stmt_get_result($stmt);
    
            if(mysqli_num_rows($result) == 1){
                $row = mysqli_fetch_array($result);
                
                $patient_id = $row["patient_id"];
                $amount = $row["amount"];
                $description = $row["description"];
                $payment_status = $row["payment_status"];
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
    
    // Validate amount
    if(empty(trim($_POST["amount"]))){
        $amount_err = "Please enter the amount.";
    } elseif(!is_numeric(trim($_POST["amount"])) || trim($_POST["amount"]) <= 0){
        $amount_err = "Please enter a valid amount.";
    } else{
        $amount = trim($_POST["amount"]);
    }
    
    // Validate description
    if(empty(trim($_POST["description"]))){
        $description_err = "Please enter a description.";
    } else{
        $description = trim($_POST["description"]);
    }
    
    // Validate payment status
    if(empty(trim($_POST["payment_status"]))){
        $payment_status_err = "Please select a payment status.";
    } else{
        $payment_status = trim($_POST["payment_status"]);
    }
    
    // Check input errors before updating
    if(empty($patient_id_err) && empty($amount_err) && empty($description_err) && empty($payment_status_err)){
        $sql = "UPDATE bills SET patient_id=?, amount=?, description=?, payment_status=? WHERE id=?";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "idssi", $param_patient_id, $param_amount, $param_description, $param_status, $param_id);
            
            $param_patient_id = $patient_id;
            $param_amount = $amount;
            $param_description = $description;
            $param_status = $payment_status;
            $param_id = $id;
            
            if(mysqli_stmt_execute($stmt)){
                header("location: billing.php");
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Bill - Aadan Hospital Management System</title>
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
            <h2>Edit Bill</h2>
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
                    <label>Amount (KES)</label>
                    <input type="number" step="0.01" name="amount" class="form-control <?php echo (!empty($amount_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $amount; ?>" placeholder="Enter amount in KES">
                    <span class="invalid-feedback"><?php echo $amount_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" rows="3" placeholder="Enter bill description"><?php echo $description; ?></textarea>
                    <span class="invalid-feedback"><?php echo $description_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Payment Status</label>
                    <select name="payment_status" class="form-control <?php echo (!empty($payment_status_err)) ? 'is-invalid' : ''; ?>">
                        <option value="">Select Status</option>
                        <option value="Pending" <?php echo ($payment_status == "Pending") ? "selected" : ""; ?>>Pending</option>
                        <option value="Paid" <?php echo ($payment_status == "Paid") ? "selected" : ""; ?>>Paid</option>
                        <option value="Partially Paid" <?php echo ($payment_status == "Partially Paid") ? "selected" : ""; ?>>Partially Paid</option>
                    </select>
                    <span class="invalid-feedback"><?php echo $payment_status_err; ?></span>
                </div>
                
                <div class="form-group">
                    <input type="submit" class="btn btn-primary" value="Update">
                    <a href="billing.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 