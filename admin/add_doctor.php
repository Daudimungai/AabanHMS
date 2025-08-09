<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

$page_title = 'Add New Doctor';
$success_message = '';
$error_message = '';

// Initialize form data with default values
$user = [
    'username' => $_POST['username'] ?? '',
    'email' => $_POST['email'] ?? '',
    'password' => '',
    'first_name' => $_POST['first_name'] ?? '',
    'last_name' => $_POST['last_name'] ?? '',
    'phone' => $_POST['phone'] ?? '',
    'gender' => $_POST['gender'] ?? 'male',
    'is_active' => isset($_POST['is_active']) ? 1 : 1 // Default to active
];

$doctor = [
    'specialization' => $_POST['specialization'] ?? 'Cardiology',
    'qualification' => $_POST['qualification'] ?? '',
    'experience_years' => (int)($_POST['experience'] ?? 0),
    'consultation_fee' => number_format((float)($_POST['consultation_fee'] ?? 0), 2, '.', ''),
    'bio' => $_POST['bio'] ?? '',
    'status' => 'active',
    'license_number' => $_POST['license_number'] ?? ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $user['username'] = trim($_POST['username'] ?? '');
    $user['email'] = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $user['first_name'] = trim($_POST['first_name'] ?? '');
    $user['last_name'] = trim($_POST['last_name'] ?? '');
    $user['phone'] = trim($_POST['phone'] ?? '');
    $user['email'] = trim($_POST['email'] ?? '');
    $user['gender'] = $_POST['gender'] ?? 'male';
    $user['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    
    $doctor['specialization'] = trim($_POST['specialization'] ?? 'Cardiology');
    $doctor['qualification'] = trim($_POST['qualification'] ?? '');
    $doctor['experience_years'] = (int)($_POST['experience'] ?? 0);
    $doctor['consultation_fee'] = number_format((float)($_POST['consultation_fee'] ?? 0), 2, '.', '');
    $doctor['bio'] = trim($_POST['bio'] ?? '');
    $doctor['status'] = 'active';
    
    // Generate a temporary password
    $temp_password = bin2hex(random_bytes(8));
    $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
    
    // Validate required fields
    $errors = [];
    
    if (empty(trim($user['username']))) {
        $errors[] = "Username is required";
    }
    
    if (empty(trim($user['email']))) {
        $errors[] = "Email is required";
    } elseif (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty(trim($user['first_name']))) {
        $errors[] = "First name is required";
    }
    
    if (empty(trim($user['last_name']))) {
        $errors[] = "Last name is required";
    }
    
    if (empty(trim($doctor['specialization']))) {
        $errors[] = "Specialization is required";
    }
    
    if (empty(trim($doctor['license_number']))) {
        $errors[] = "Medical license number is required";
    }
    
    // If no validation errors, proceed with database operations
    if (empty($errors)) {
        try {
            // Get database connection
            $conn = getDbConnection();
            if ($conn === false) {
                throw new Exception("Database connection failed");
            }
            
            // Begin transaction
            if (!$conn->begin_transaction()) {
                throw new Exception("Could not begin transaction: " . $conn->error);
            }
            
            try {
                // Check if username or email already exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->bind_param("ss", $user['username'], $user['email']);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    throw new Exception("Username or email already exists");
                }
                $stmt->close();
                
                // Insert user account
                $stmt = $conn->prepare(
                    "INSERT INTO users (
                        username, email, password, role, 
                        first_name, last_name, phone, gender, 
                        is_active, created_at
                    ) VALUES (?, ?, ?, 'doctor', ?, ?, ?, ?, 1, NOW())"
                );
                
                // Debug: Check values
                error_log("Binding values: " . print_r([
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'password' => '[HASHED]',
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'phone' => $user['phone'],
                    'gender' => $user['gender']
                ], true));
                
                $stmt->bind_param(
                    "sssssss", // 7 parameters: username, email, password, first_name, last_name, phone, gender
                    $user['username'],
                    $user['email'],
                    $hashed_password,
                    $user['first_name'],
                    $user['last_name'],
                    $user['phone'],
                    $user['gender']
                );
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to create user account: " . $stmt->error);
                }
                
                $user_id = $stmt->insert_id;
                $stmt->close();
                
                if (!$user_id) {
                    throw new Exception("Failed to get user ID after account creation");
                }
                
                // Insert doctor profile
                $stmt = $conn->prepare(
                    "INSERT INTO doctors (
                        user_id, specialization, license_number, 
                        department, consultation_fee, bio, 
                        education, experience_years, is_available,
                        created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())"
                );
                $stmt->bind_param(
                    "isssdssi",
                    $user_id,
                    $doctor['specialization'],
                    $doctor['license_number'],
                    $doctor['specialization'], // Using specialization as department for now
                    $doctor['consultation_fee'],
                    $doctor['bio'],
                    $doctor['qualification'], // Using qualification as education
                    $doctor['experience_years']
                );
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to create doctor profile: " . $stmt->error);
                }
                
                $stmt->close();
                
                // Commit the transaction
                if (!$conn->commit()) {
                    throw new Exception("Transaction commit failed: " . $conn->error);
                }
                
                // Set success message
                $_SESSION['success_message'] = "Doctor added successfully!";
                
                // Redirect to doctors list
                header("Location: doctors.php");
                exit();
                
            } catch (Exception $e) {
                // Rollback the transaction on error
                $conn->rollback();
                throw $e; // Re-throw to be caught by outer catch
            }
            
        } catch (Exception $e) {
            $error_message = "Error adding doctor: " . $e->getMessage();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="main-container">
    <div class="content">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-user-plus"></i> Add New Doctor</h1>
                <p class="page-description">Fill in the form below to add a new doctor</p>
            </div>
            <a href="doctors.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Doctors
            </a>
        </div>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="addDoctorForm" class="needs-validation" novalidate onsubmit="return validateForm()">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user"></i> Personal Information</h3>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="first_name">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            <div class="invalid-feedback">Please enter the doctor's first name</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="last_name">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            <div class="invalid-feedback">Please enter the doctor's last name</div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="username">Username <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">@</span>
                                </div>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                <div class="invalid-feedback">Please choose a username</div>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            <div class="invalid-feedback">Please enter a valid email address</div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="date_of_birth">Date of Birth</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                       value="<?php echo isset($user['date_of_birth']) ? htmlspecialchars($user['date_of_birth']) : ''; ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Gender</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="gender_male" 
                                       value="male" <?php echo $user['gender'] === 'male' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="gender_male">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="gender_female" 
                                       value="female" <?php echo $user['gender'] === 'female' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="gender_female">Female</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="gender_other" 
                                       value="other" <?php echo $user['gender'] === 'other' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="gender_other">Other</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"><?php 
                            echo isset($user['address']) ? htmlspecialchars($user['address']) : ''; 
                        ?></textarea>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                               value="1" <?php echo $user['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">
                            Active (Doctor can log in to the system)
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h3><i class="fas fa-stethoscope"></i> Professional Information</h3>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="specialization">Specialization <span class="text-danger">*</span></label>
                            <select class="form-control" id="specialization" name="specialization" required>
                                <option value="" disabled>Select a specialization</option>
                                <option value="Cardiology" <?php echo $doctor['specialization'] === 'Cardiology' ? 'selected' : ''; ?>>Cardiology</option>
                                <option value="Neurology" <?php echo $doctor['specialization'] === 'Neurology' ? 'selected' : ''; ?>>Neurology</option>
                                <option value="Orthopedics" <?php echo $doctor['specialization'] === 'Orthopedics' ? 'selected' : ''; ?>>Orthopedics</option>
                                <option value="Pediatrics" <?php echo $doctor['specialization'] === 'Pediatrics' ? 'selected' : ''; ?>>Pediatrics</option>
                                <option value="Gynecology" <?php echo $doctor['specialization'] === 'Gynecology' ? 'selected' : ''; ?>>Gynecology</option>
                                <option value="Dermatology" <?php echo $doctor['specialization'] === 'Dermatology' ? 'selected' : ''; ?>>Dermatology</option>
                                <option value="Ophthalmology" <?php echo $doctor['specialization'] === 'Ophthalmology' ? 'selected' : ''; ?>>Ophthalmology</option>
                                <option value="ENT" <?php echo $doctor['specialization'] === 'ENT' ? 'selected' : ''; ?>>ENT</option>
                            </select>
                            <div class="invalid-feedback">Please select a specialization</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="license_number">Medical License Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="license_number" name="license_number" 
                                       value="<?php echo isset($doctor['license_number']) ? htmlspecialchars($doctor['license_number']) : ''; ?>" required>
                            <div class="invalid-feedback">Please enter the doctor's license number</div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="experience">Years of Experience</label>
                            <input type="number" class="form-control" id="experience" name="experience" 
                                       min="0" max="60" value="<?php echo isset($doctor['experience_years']) ? (int)$doctor['experience_years'] : 0; ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="consultation_fee">Consultation Fee (USD)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">$</span>
                                </div>
                                <input type="number" class="form-control" id="consultation_fee" name="consultation_fee" 
                                       min="0" step="0.01" value="<?php echo isset($doctor['consultation_fee']) ? number_format((float)$doctor['consultation_fee'], 2, '.', '') : '0.00'; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <input type="text" class="form-control" id="qualification" name="qualification" 
                                       value="<?php echo isset($doctor['qualification']) ? htmlspecialchars($doctor['qualification']) : ''; ?>" 
                                       placeholder="e.g., MD, MBBS, etc.">
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Professional Bio</label>
                        <textarea class="form-control" id="bio" name="bio" rows="4" 
                                  placeholder="Brief professional biography"><?php 
                            echo isset($doctor['bio']) ? htmlspecialchars($doctor['bio']) : ''; 
                        ?></textarea>
                    </div>
                </div>
            </div>
            
            <div class="form-actions mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Doctor
                </button>
                <button type="reset" class="btn btn-secondary">
                    <i class="fas fa-undo"></i> Reset
                </button>
                <a href="doctors.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<style>
    /* Form specific styles */
    .form-control.is-invalid {
        border-color: #dc3545;
        padding-right: calc(1.5em + 0.75rem);
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='none' stroke='%23dc3545' viewBox='0 0 12 12'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right calc(0.375em + 0.1875rem) center;
        background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    }
    
    .form-control:focus, .form-control:active {
        border-color: #3498db;
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
    }
    
    .form-check-input:checked {
        background-color: #3498db;
        border-color: #3498db;
    }
    
    .form-check-input:focus {
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.25);
    }
    
    .form-actions {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
    }
    
    .form-actions .btn {
        min-width: 120px;
    }
    
    .form-actions i {
        margin-right: 5px;
    }
    
    .card {
        margin-bottom: 20px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }
    
    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e0e0e0;
        padding: 15px 20px;
    }
    
    .card-header h3 {
        margin: 0;
        font-size: 18px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .card-body {
        padding: 20px;
    }
    
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }
    
    .page-header h1 {
        margin: 0;
        color: #2c3e50;
        font-size: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .page-description {
        color: #6c757d;
        margin: 5px 0 0 0;
        font-size: 14px;
    }
    
    .text-danger {
        color: #e74c3c;
    }
    
    .form-check {
        padding-left: 1.75rem;
    }
    
    .form-check-inline {
        display: inline-flex;
        align-items: center;
        margin-right: 1rem;
    }
    
    .form-check-input {
        margin-top: 0;
    }
    
    @media (max-width: 768px) {
        .form-actions {
            flex-direction: column;
        }
        
        .form-actions .btn {
            width: 100%;
            margin-bottom: 10px;
        }
        
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }
    }
</style>

<script>
    // Enhanced form validation
    function validateForm() {
        'use strict';
        
        // Clear previous error messages
        document.querySelectorAll('.is-invalid').forEach(function(element) {
            element.classList.remove('is-invalid');
        });
        
        let isValid = true;
        const form = document.getElementById('addDoctorForm');
        
        // Validate first name
        const firstName = document.getElementById('first_name');
        if (!firstName.value.trim()) {
            showError(firstName, 'First name is required');
            isValid = false;
        }
        
        // Validate last name
        const lastName = document.getElementById('last_name');
        if (!lastName.value.trim()) {
            showError(lastName, 'Last name is required');
            isValid = false;
        }
        
        // Validate username
        const username = document.getElementById('username');
        if (!username.value.trim()) {
            showError(username, 'Username is required');
            isValid = false;
        }
        
        // Validate email
        const email = document.getElementById('email');
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!email.value.trim()) {
            showError(email, 'Email is required');
            isValid = false;
        } else if (!emailPattern.test(email.value)) {
            showError(email, 'Please enter a valid email address');
            isValid = false;
        }
        
        // Validate license number
        const licenseNumber = document.getElementById('license_number');
        if (!licenseNumber.value.trim()) {
            showError(licenseNumber, 'License number is required');
            isValid = false;
        }
        
        if (!isValid) {
            // Scroll to the first error
            const firstError = document.querySelector('.is-invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        
        return isValid;
    }
    
    function showError(element, message) {
        // Add error class to input
        element.classList.add('is-invalid');
        
        // Create or update error message
        let errorElement = element.nextElementSibling;
        if (!errorElement || !errorElement.classList.contains('invalid-feedback')) {
            errorElement = document.createElement('div');
            errorElement.className = 'invalid-feedback';
            element.parentNode.insertBefore(errorElement, element.nextSibling);
        }
        errorElement.textContent = message;
    }
    
    // Auto-generate email from first and last name
    function generateEmail() {
        const firstName = document.getElementById('first_name').value.trim().toLowerCase();
        const lastName = document.getElementById('last_name').value.trim().toLowerCase();
        const emailInput = document.getElementById('email');
        
        if (firstName && lastName && !emailInput.value) {
            // Generate email in format: firstname.lastname@aabanhms.com
            let email = `${firstName}.${lastName}@aabanhms.com`;
            
            // Remove any special characters and spaces
            email = email.replace(/[^a-z0-9.@]/g, '');
            
            // Set the generated email
            emailInput.value = email;
        }
    }
    
    document.getElementById('last_name').addEventListener('blur', function() {
        const firstName = document.getElementById('first_name').value.trim();
        if (firstName) {
            generateEmail();
        }
    });
    
    // Format phone number
    document.getElementById('phone').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        // Format as (123) 456-7890
        if (value.length > 0) {
            value = value.match(/(\d{0,3})(\d{0,3})(\d{0,4})/).slice(1).join('-').replace(/-*$/g, '');
            
            if (value.length > 3 && value.length <= 7) {
                value = `(${value.substring(0, 3)}) ${value.substring(4)}`;
            } else if (value.length > 7) {
                value = `(${value.substring(0, 3)}) ${value.substring(4, 7)}-${value.substring(8)}`;
            }
        }
        
        e.target.value = value;
    });
    
    // Initialize datepicker for date of birth
    $(function() {
        $("#date_of_birth").datepicker({
            changeMonth: true,
            changeYear: true,
            yearRange: "-100:+0",
            maxDate: "0",
            dateFormat: "yy-mm-dd",
            showButtonPanel: true,
            showOtherMonths: true,
            selectOtherMonths: true,
            showAnim: "fadeIn"
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
