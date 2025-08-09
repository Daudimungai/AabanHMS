<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

// Include database functions
require_once 'includes/db_functions.php';

// Initialize variables
$success = false;
$errors = [];

// Initialize arrays for form data
$user = [
    'username' => '',
    'email' => '',
    'first_name' => '',
    'last_name' => '',
    'phone' => '',
    'address' => '',
    'date_of_birth' => '',
    'gender' => ''
];

$patient = [
    'blood_type' => '',
    'height' => '',
    'weight' => '',
    'blood_pressure' => '',
    'allergies' => '',
    'medical_history' => '',
    'insurance_provider' => '',
    'insurance_policy_number' => '',
    'emergency_contact_name' => '',
    'emergency_contact_phone' => '',
    'emergency_contact_relation' => ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize user data
    $user['username'] = trim($_POST['username'] ?? '');
    $user['email'] = trim($_POST['email'] ?? '');
    $user['first_name'] = trim($_POST['first_name'] ?? '');
    $user['last_name'] = trim($_POST['last_name'] ?? '');
    $user['phone'] = trim($_POST['phone'] ?? '');
    $user['address'] = trim($_POST['address'] ?? '');
    $user['date_of_birth'] = trim($_POST['date_of_birth'] ?? '');
    $user['gender'] = trim($_POST['gender'] ?? '');
    
    // Get and sanitize patient data
    $patient['blood_type'] = trim($_POST['blood_type'] ?? '');
    $patient['height'] = trim($_POST['height'] ?? '');
    $patient['weight'] = trim($_POST['weight'] ?? '');
    $patient['blood_pressure'] = trim($_POST['blood_pressure'] ?? '');
    $patient['allergies'] = trim($_POST['allergies'] ?? '');
    $patient['medical_history'] = trim($_POST['medical_history'] ?? '');
    $patient['insurance_provider'] = trim($_POST['insurance_provider'] ?? '');
    $patient['insurance_policy_number'] = trim($_POST['insurance_policy_number'] ?? '');
    $patient['emergency_contact_name'] = trim($_POST['emergency_contact_name'] ?? '');
    $patient['emergency_contact_phone'] = trim($_POST['emergency_contact_phone'] ?? '');
    $patient['emergency_contact_relation'] = trim($_POST['emergency_contact_relation'] ?? '');
    
    // Validate required fields
    $requiredUserFields = ['username', 'email', 'first_name', 'last_name', 'date_of_birth', 'gender'];
    foreach ($requiredUserFields as $field) {
        if (empty($user[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    
    // Validate email format
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    // If no errors, proceed with database operations
    if (empty($errors)) {
        try {
            // Start transaction
            dbQuery("START TRANSACTION");
            
            // 1. Insert into users table
            $userSql = "INSERT INTO users (
                username, email, password, role, first_name, last_name, 
                phone, address, date_of_birth, gender, is_active, created_at
            ) VALUES (?, ?, ?, 'patient', ?, ?, ?, ?, ?, ?, 1, NOW())";
            
            // Generate a random password (user will need to reset it)
            $tempPassword = bin2hex(random_bytes(8)); // Temporary password
            $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);
            
            $userParams = [
                $user['username'],
                $user['email'],
                $hashedPassword,
                $user['first_name'],
                $user['last_name'],
                $user['phone'],
                $user['address'],
                $user['date_of_birth'],
                $user['gender']
            ];
            
            $userResult = dbQuery($userSql, $userParams, 'sssssssss');
            
            if ($userResult === false) {
                throw new Exception("Failed to create user account");
            }
            
            $userId = dbLastInsertId();
            
            // 2. Insert into patients table
            $patientSql = "INSERT INTO patients (
                user_id, blood_type, height, weight, blood_pressure, allergies, 
                medical_history, insurance_provider, insurance_policy_number, 
                emergency_contact_name, emergency_contact_phone, emergency_contact_relation
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $patientParams = [
                $userId,
                $patient['blood_type'],
                $patient['height'],
                $patient['weight'],
                $patient['blood_pressure'],
                $patient['allergies'],
                $patient['medical_history'],
                $patient['insurance_provider'],
                $patient['insurance_policy_number'],
                $patient['emergency_contact_name'],
                $patient['emergency_contact_phone'],
                $patient['emergency_contact_relation']
            ];
            
            $patientResult = dbQuery($patientSql, $patientParams, 'isddssssssss');
            
            if ($patientResult === false) {
                throw new Exception("Failed to create patient record");
            }
            
            // Commit transaction
            dbQuery("COMMIT");
            
            $success = true;
            
            // Clear form on success
            $user = array_fill_keys(array_keys($user), '');
            $patient = array_fill_keys(array_keys($patient), '');
            
            // TODO: Send welcome email with temporary password
            
        } catch (Exception $e) {
            // Rollback transaction on error
            dbQuery("ROLLBACK");
            $errors[] = 'Error adding patient: ' . $e->getMessage();
            error_log("Error in add_patient.php: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Patient - AabanHMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .form-container {
            max-width: 900px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #eee;
            border-radius: 5px;
        }
        .form-section h3 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        .form-col {
            flex: 1;
            min-width: 250px;
            padding: 0 10px;
            margin-bottom: 15px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .btn {
            background-color: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn:hover {
            background-color: #2980b9;
        }
        .text-danger {
            color: #e74c3c;
        }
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
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="main-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="content">
            <div class="page-header">
                <h1><i class="fas fa-user-plus"></i> Add New Patient</h1>
                <div class="header-actions">
                    <a href="patients.php" class="btn">
                        <i class="fas fa-arrow-left"></i> Back to Patients
                    </a>
                </div>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> 
                    Patient added successfully! A temporary password has been generated and can be sent to the patient's email.
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Error:</strong>
                    <ul style="margin: 10px 0 0 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form id="patientForm" method="POST" class="form-container">
                <!-- Personal Information Section -->
                <div class="form-section">
                    <h3><i class="fas fa-user"></i> Personal Information</h3>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="first_name">First Name <span class="text-danger">*</span></label>
                                <input type="text" id="first_name" name="first_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="last_name">Last Name <span class="text-danger">*</span></label>
                                <input type="text" id="last_name" name="last_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="username">Username <span class="text-danger">*</span></label>
                                <input type="text" id="username" name="username" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="email">Email <span class="text-danger">*</span></label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['date_of_birth']); ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="gender">Gender <span class="text-danger">*</span></label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo $user['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $user['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $user['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="tel" id="phone" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="blood_type">Blood Type</label>
                                <select id="blood_type" name="blood_type" class="form-control">
                                    <option value="">Select Blood Type</option>
                                    <option value="A+" <?php echo $patient['blood_type'] === 'A+' ? 'selected' : ''; ?>>A+</option>
                                    <option value="A-" <?php echo $patient['blood_type'] === 'A-' ? 'selected' : ''; ?>>A-</option>
                                    <option value="B+" <?php echo $patient['blood_type'] === 'B+' ? 'selected' : ''; ?>>B+</option>
                                    <option value="B-" <?php echo $patient['blood_type'] === 'B-' ? 'selected' : ''; ?>>B-</option>
                                    <option value="AB+" <?php echo $patient['blood_type'] === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                    <option value="AB-" <?php echo $patient['blood_type'] === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                    <option value="O+" <?php echo $patient['blood_type'] === 'O+' ? 'selected' : ''; ?>>O+</option>
                                    <option value="O-" <?php echo $patient['blood_type'] === 'O-' ? 'selected' : ''; ?>>O-</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                </div>
                
                <!-- Medical Information Section -->
                <div class="form-section">
                    <h3><i class="fas fa-notes-medical"></i> Medical Information</h3>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="height">Height (cm)</label>
                                <input type="number" step="0.1" id="height" name="height" class="form-control" 
                                       value="<?php echo htmlspecialchars($patient['height']); ?>">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="weight">Weight (kg)</label>
                                <input type="number" step="0.1" id="weight" name="weight" class="form-control" 
                                       value="<?php echo htmlspecialchars($patient['weight']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="blood_pressure">Blood Pressure</label>
                                <input type="text" id="blood_pressure" name="blood_pressure" class="form-control" 
                                       placeholder="e.g., 120/80" value="<?php echo htmlspecialchars($patient['blood_pressure']); ?>">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="allergies">Allergies</label>
                                <input type="text" id="allergies" name="allergies" class="form-control" 
                                       placeholder="e.g., Penicillin, Peanuts" value="<?php echo htmlspecialchars($patient['allergies']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="medical_history">Medical History</label>
                        <textarea id="medical_history" name="medical_history" class="form-control" rows="3"
                                  placeholder="Any past medical conditions, surgeries, or relevant history"><?php echo htmlspecialchars($patient['medical_history']); ?></textarea>
                    </div>
                </div>
                
                <!-- Insurance Information Section -->
                <div class="form-section">
                    <h3><i class="fas fa-file-invoice"></i> Insurance Information</h3>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="insurance_provider">Insurance Provider</label>
                                <input type="text" id="insurance_provider" name="insurance_provider" class="form-control" 
                                       value="<?php echo htmlspecialchars($patient['insurance_provider']); ?>">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="insurance_policy_number">Policy Number</label>
                                <input type="text" id="insurance_policy_number" name="insurance_policy_number" class="form-control" 
                                       value="<?php echo htmlspecialchars($patient['insurance_policy_number']); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Emergency Contact Section -->
                <div class="form-section">
                    <h3><i class="fas fa-phone-alt"></i> Emergency Contact</h3>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="emergency_contact_name">Full Name</label>
                                <input type="text" id="emergency_contact_name" name="emergency_contact_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($patient['emergency_contact_name']); ?>">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="emergency_contact_relation">Relationship</label>
                                <input type="text" id="emergency_contact_relation" name="emergency_contact_relation" class="form-control" 
                                       placeholder="e.g., Spouse, Parent, Sibling" value="<?php echo htmlspecialchars($patient['emergency_contact_relation']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="emergency_contact_phone">Phone Number</label>
                        <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" class="form-control" 
                               value="<?php echo htmlspecialchars($patient['emergency_contact_phone']); ?>">
                    </div>
                </div>
                
                <div class="form-actions" style="text-align: right; margin-top: 20px;">
                    <button type="reset" class="btn" style="background-color: #95a5a6; margin-right: 10px;">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Save Patient
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Client-side validation
        document.getElementById('patientForm').addEventListener('submit', function(e) {
            const requiredFields = ['first_name', 'last_name', 'username', 'email', 'date_of_birth', 'gender'];
            let isValid = true;
            
            requiredFields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field && !field.value.trim()) {
                    field.style.borderColor = '#e74c3c';
                    isValid = false;
                } else if (field) {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields marked with *');
            }
        });
        
        // Reset form fields
        document.querySelector('button[type="reset"]').addEventListener('click', function() {
            // Reset any error highlights
            document.querySelectorAll('input, select').forEach(field => {
                field.style.borderColor = '#ddd';
            });
        });
    </script>
</body>
</html>