<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Initialize variables
$first_name = $last_name = $date_of_birth = $gender = $phone = $address = $blood_group = "";
$first_name_err = $last_name_err = $date_of_birth_err = $gender_err = $phone_err = $address_err = $blood_group_err = "";

// Process form data when form is submitted
if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    // Get URL parameter
    $id = trim($_GET["id"]);
    
    // Prepare a select statement
    $sql = "SELECT * FROM patients WHERE id = ?";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "i", $param_id);
        $param_id = $id;
        
        if(mysqli_stmt_execute($stmt)){
            $result = mysqli_stmt_get_result($stmt);
    
            if(mysqli_num_rows($result) == 1){
                $row = mysqli_fetch_array($result);
                
                $first_name = $row["first_name"];
                $last_name = $row["last_name"];
                $date_of_birth = $row["date_of_birth"];
                $gender = $row["gender"];
                $phone = $row["phone"];
                $address = $row["address"];
                $blood_group = $row["blood_group"];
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
    
    // Validate date of birth
    if(empty(trim($_POST["date_of_birth"]))){
        $date_of_birth_err = "Please enter date of birth.";
    } else{
        $date_of_birth = trim($_POST["date_of_birth"]);
    }
    
    // Validate gender
    if(empty(trim($_POST["gender"]))){
        $gender_err = "Please select gender.";
    } else{
        $gender = trim($_POST["gender"]);
    }
    
    // Validate phone
    if(empty(trim($_POST["phone"]))){
        $phone_err = "Please enter phone number.";
    } else{
        $phone = trim($_POST["phone"]);
    }
    
    // Validate address
    if(empty(trim($_POST["address"]))){
        $address_err = "Please enter address.";
    } else{
        $address = trim($_POST["address"]);
    }
    
    // Validate blood group
    if(empty(trim($_POST["blood_group"]))){
        $blood_group_err = "Please enter blood group.";
    } else{
        $blood_group = trim($_POST["blood_group"]);
    }
    
    // Check input errors before updating the database
    if(empty($first_name_err) && empty($last_name_err) && empty($date_of_birth_err) && empty($gender_err) && empty($phone_err) && empty($address_err) && empty($blood_group_err)){
        $sql = "UPDATE patients SET first_name=?, last_name=?, date_of_birth=?, gender=?, phone=?, address=?, blood_group=? WHERE id=?";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "sssssssi", $param_first_name, $param_last_name, $param_date_of_birth, $param_gender, $param_phone, $param_address, $param_blood_group, $param_id);
            
            $param_first_name = $first_name;
            $param_last_name = $last_name;
            $param_date_of_birth = $date_of_birth;
            $param_gender = $gender;
            $param_phone = $phone;
            $param_address = $address;
            $param_blood_group = $blood_group;
            $param_id = $id;
            
            if(mysqli_stmt_execute($stmt)){
                header("location: patients.php");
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
    <title>Edit Patient - Aadan Hospital Management System</title>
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
            <h2>Edit Patient</h2>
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
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control <?php echo (!empty($date_of_birth_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $date_of_birth; ?>">
                    <span class="invalid-feedback"><?php echo $date_of_birth_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control <?php echo (!empty($gender_err)) ? 'is-invalid' : ''; ?>">
                        <option value="">Select Gender</option>
                        <option value="M" <?php echo ($gender == "M") ? 'selected' : ''; ?>>Male</option>
                        <option value="F" <?php echo ($gender == "F") ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo ($gender == "Other") ? 'selected' : ''; ?>>Other</option>
                    </select>
                    <span class="invalid-feedback"><?php echo $gender_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $phone; ?>">
                    <span class="invalid-feedback"><?php echo $phone_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>"><?php echo $address; ?></textarea>
                    <span class="invalid-feedback"><?php echo $address_err; ?></span>
                </div>
                
                <div class="form-group">
                    <label>Blood Group</label>
                    <input type="text" name="blood_group" class="form-control <?php echo (!empty($blood_group_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $blood_group; ?>">
                    <span class="invalid-feedback"><?php echo $blood_group_err; ?></span>
                </div>
                
                <div class="form-group">
                    <input type="submit" class="btn btn-primary" value="Update">
                    <a href="patients.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 