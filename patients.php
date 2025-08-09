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
        $patient_id = (int)$_GET["delete"];
        $result = dbQuery("DELETE FROM users WHERE id = ? AND role = 'patient'", [$patient_id], 'i');
        if ($result !== false) {
            header("location: patients.php?success=Patient deleted successfully");
            exit();
        } else {
            $error_message = "Error deleting patient.";
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

$success_message = $_GET['success'] ?? '';
$error_message = '';

// Process form submission for new patient
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $first_name = $last_name = $email = $phone = $gender = $date_of_birth = $address = "";
    $first_name_err = $last_name_err = $email_err = $phone_err = $gender_err = $date_of_birth_err = "";
    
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
            
    // Validate email
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter email.";
    } else{
        $email = trim($_POST["email"]);
    }
    
    // Validate phone
    if(empty(trim($_POST["phone"]))){
        $phone_err = "Please enter phone number.";
            } else{
        $phone = trim($_POST["phone"]);
            }
            
            // Validate gender
            if(empty(trim($_POST["gender"]))){
                $gender_err = "Please select gender.";
            } else{
                $gender = trim($_POST["gender"]);
            }
            
    // Validate date of birth
    if(empty(trim($_POST["date_of_birth"]))){
        $date_of_birth_err = "Please enter date of birth.";
            } else{
        $date_of_birth = trim($_POST["date_of_birth"]);
    }
    
    // Get address
    $address = trim($_POST["address"] ?? "");
    
    // Check input errors before inserting
    if(empty($first_name_err) && empty($last_name_err) && empty($email_err) && 
       empty($phone_err) && empty($gender_err) && empty($date_of_birth_err)){
        try {
            // Generate username from email
            $username = explode('@', $email)[0];
            
            $result = dbQuery(
                "INSERT INTO users (username, email, first_name, last_name, phone, gender, date_of_birth, address, role, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'patient', NOW())",
                [$username, $email, $first_name, $last_name, $phone, $gender, $date_of_birth, $address],
                'ssssssss'
            );
            
            if ($result !== false) {
                header("location: patients.php?success=Patient created successfully");
                        exit();
            } else {
                $error_message = "Error creating patient.";
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get all patients
try {
    $patients = dbQuery(
        "SELECT id, first_name, last_name, email, phone, gender, date_of_birth, address, created_at
         FROM users 
         WHERE role = 'patient'
         ORDER BY first_name, last_name"
    );
} catch (Exception $e) {
    $error_message = "Error fetching patients: " . $e->getMessage();
    $patients = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients Management - AabanHMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .patients-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .patients-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .patients-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .patients-table {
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
    <div class="patients-container">
        <div class="patients-header">
            <h1><i class="fas fa-user-injured"></i> Patients Management</h1>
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
                
        <!-- Add New Patient Form -->
        <div class="patients-form">
            <h3><i class="fas fa-plus"></i> Add New Patient</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" name="first_name" id="first_name" class="form-control" required>
                        <?php if (!empty($first_name_err)): ?>
                            <span class="text-danger"><?php echo $first_name_err; ?></span>
                        <?php endif; ?>
                            </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" name="last_name" id="last_name" class="form-control" required>
                        <?php if (!empty($last_name_err)): ?>
                            <span class="text-danger"><?php echo $last_name_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                        <?php if (!empty($email_err)): ?>
                            <span class="text-danger"><?php echo $email_err; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone *</label>
                        <input type="tel" name="phone" id="phone" class="form-control" required>
                        <?php if (!empty($phone_err)): ?>
                            <span class="text-danger"><?php echo $phone_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select name="gender" id="gender" class="form-control" required>
                                <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                            </select>
                        <?php if (!empty($gender_err)): ?>
                            <span class="text-danger"><?php echo $gender_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth *</label>
                        <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" required>
                        <?php if (!empty($date_of_birth_err)): ?>
                            <span class="text-danger"><?php echo $date_of_birth_err; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea name="address" id="address" class="form-control" rows="3"></textarea>
                </div>
                
                    <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Patient
                    </button>
            </form>
    </div>

        <!-- Patients Table -->
        <div class="patients-table">
            <h3><i class="fas fa-list"></i> All Patients</h3>
            <?php if (!empty($patients)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Patient Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            foreach ($patients as $patient): 
                                // Calculate age from date of birth
                                $dob = new DateTime($patient['date_of_birth']);
                                $today = new DateTime();
                                $age = $dob->diff($today)->y;
                            ?>
                            <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                    <td><?php echo ucfirst($patient['gender']); ?></td>
                                <td><?php echo $age; ?> years</td>
                                <td>
                                        <a href="patient_details.php?id=<?php echo $patient['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_patient.php?id=<?php echo $patient['id']; ?>" class="btn btn-success">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $patient['id']; ?>" class="btn btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this patient?');">
                                                <i class="fas fa-trash"></i>
                                        </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">No patients found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>