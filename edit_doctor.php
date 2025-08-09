<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Initialize variables
$first_name = $last_name = $specialization = $qualification = $experience_years = $phone = "";
$first_name_err = $last_name_err = $specialization_err = $qualification_err = $experience_years_err = $phone_err = "";

// Process form data when form is submitted
if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    // Get URL parameter
    $id = trim($_GET["id"]);
    
    // Prepare a select statement
    $sql = "SELECT * FROM doctors WHERE id = ?";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "i", $param_id);
        $param_id = $id;
        
        if(mysqli_stmt_execute($stmt)){
            $result = mysqli_stmt_get_result($stmt);
    
            if(mysqli_num_rows($result) == 1){
                $row = mysqli_fetch_array($result);
                
                $first_name = $row["first_name"];
                $last_name = $row["last_name"];
                $specialization = $row["specialization"];
                $qualification = $row["qualification"];
                $experience_years = $row["experience_years"];
                $phone = $row["phone"];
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
    // Validate first name
    if(empty(trim($_POST["first_name"]))){
        $first_name_err = "Please enter first name.";
    } else{
        $first_name = trim($_POST["first_name"]);
    }
    
    // Validate last name
    if(empty(trim($_POST["last_name"]))){
        $last_name_err = "Please enter last name.";
    } else{
        $last_name = trim($_POST["last_name"]);
    }
    
    // Validate specialization
    if(empty(trim($_POST["specialization"]))){
        $specialization_err = "Please enter specialization.";
    } else{
        $specialization = trim($_POST["specialization"]);
    }
    
    // Validate qualification
    if(empty(trim($_POST["qualification"]))){
        $qualification_err = "Please enter qualification.";
    } else{
        $qualification = trim($_POST["qualification"]);
    }
    
    // Validate experience years
    if(empty(trim($_POST["experience_years"]))){
        $experience_years_err = "Please enter years of experience.";
    } else{
        $experience_years = trim($_POST["experience_years"]);
    }
    
    // Validate phone
    if(empty(trim($_POST["phone"]))){
        $phone_err = "Please enter phone number.";
    } else{
        $phone = trim($_POST["phone"]);
    }
    
    // Check input errors before updating the database
    if(empty($first_name_err) && empty($last_name_err) && empty($specialization_err) && empty($qualification_err) && empty($experience_years_err) && empty($phone_err)){
        $sql = "UPDATE doctors SET first_name=?, last_name=?, specialization=?, qualification=?, experience_years=?, phone=? WHERE id=?";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "ssssssi", $param_first_name, $param_last_name, $param_specialization, $param_qualification, $param_experience_years, $param_phone, $param_id);
            
            $param_first_name = $first_name;
            $param_last_name = $last_name;
            $param_specialization = $specialization;
            $param_qualification = $qualification;
            $param_experience_years = $experience_years;
            $param_phone = $phone;
            $param_id = $id;
            
            if(mysqli_stmt_execute($stmt)){
                header("location: doctors.php");
                exit();
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Doctor - Aadan Hospital Management System</title>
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
            <h2>Edit Doctor</h2>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $id); ?>" method="post">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" class="form-control <?php echo (!empty($first_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $first_name; ?>">
                    <span class="invalid-feedback"><?php echo $first_name_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" class="form-control <?php echo (!empty($last_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $last_name; ?>">
                    <span class="invalid-feedback"><?php echo $last_name_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Specialization</label>
                    <input type="text" name="specialization" class="form-control <?php echo (!empty($specialization_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $specialization; ?>">
                    <span class="invalid-feedback"><?php echo $specialization_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Qualification</label>
                    <input type="text" name="qualification" class="form-control <?php echo (!empty($qualification_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $qualification; ?>">
                    <span class="invalid-feedback"><?php echo $qualification_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Years of Experience</label>
                    <input type="number" name="experience_years" class="form-control <?php echo (!empty($experience_years_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $experience_years; ?>">
                    <span class="invalid-feedback"><?php echo $experience_years_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $phone; ?>">
                    <span class="invalid-feedback"><?php echo $phone_err; ?></span>
                </div>
                
                <div class="form-group">
                    <input type="submit" class="btn btn-primary" value="Update">
                    <a href="doctors.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 