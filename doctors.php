<?php
// Initialize the session
session_start();

// Check if the user is logged in, if not then redirect to login page
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Include config file
require_once "config/database.php";

// Initialize variables
$first_name = $last_name = $specialization = $qualification = $experience_years = $phone = $email = $consultation_fee = "";
$first_name_err = $last_name_err = $specialization_err = $qualification_err = $experience_years_err = $phone_err = $email_err = $consultation_fee_err = "";

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["action"])) {
        if($_POST["action"] == "add") {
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
            
            // Validate email
            if(empty(trim($_POST["email"]))){
                $email_err = "Please enter email address.";
            } else{
                $email = trim($_POST["email"]);
                // Check if email is valid
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $email_err = "Please enter a valid email address.";
                }
            }
            
            // Validate consultation fee
            if(empty(trim($_POST["consultation_fee"]))){
                $consultation_fee_err = "Please enter consultation fee.";
            } else{
                $consultation_fee = trim($_POST["consultation_fee"]);
                // Check if consultation fee is numeric
                if (!is_numeric($consultation_fee)) {
                    $consultation_fee_err = "Consultation fee must be a number.";
                }
            }
            
            // Check input errors before inserting in database
            if(empty($first_name_err) && empty($last_name_err) && empty($specialization_err) && 
               empty($qualification_err) && empty($experience_years_err) && empty($phone_err) && 
               empty($email_err) && empty($consultation_fee_err)){
                
                $sql = "INSERT INTO doctors (first_name, last_name, specialization, qualification, experience_years, phone, email, consultation_fee) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                
                if($stmt = mysqli_prepare($conn, $sql)){
                    mysqli_stmt_bind_param($stmt, "ssssssss", $param_first_name, $param_last_name, $param_specialization, 
                                          $param_qualification, $param_experience_years, $param_phone, $param_email, $param_consultation_fee);
                    
                    // Set parameters
                    $param_first_name = $first_name;
                    $param_last_name = $last_name;
                    $param_specialization = $specialization;
                    $param_qualification = $qualification;
                    $param_experience_years = $experience_years;
                    $param_phone = $phone;
                    $param_email = $email;
                    $param_consultation_fee = $consultation_fee;
                    
                    if(mysqli_stmt_execute($stmt)){
                        header("location: doctors.php");
                        exit();
                    } else{
                        echo "Oops! Something went wrong. Please try again later.";
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif($_POST["action"] == "delete" && isset($_POST["doctor_id"])) {
            $sql = "DELETE FROM doctors WHERE id = ?";
            if($stmt = mysqli_prepare($conn, $sql)){
                mysqli_stmt_bind_param($stmt, "i", $param_id);
                $param_id = trim($_POST["doctor_id"]);
                
                if(mysqli_stmt_execute($stmt)){
                    header("location: doctors.php");
                    exit();
                } else{
                    echo "Oops! Something went wrong. Please try again later.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Fetch all doctors
$doctors = array();
$sql = "SELECT * FROM doctors ORDER BY first_name, last_name";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $doctors[] = $row;
    }
    mysqli_free_result($result);
}

// Close connection
mysqli_close($conn);

// Set page title for header
$page_title = "Doctors Management";
?>

<?php include 'includes/header.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div class="header-left">
            <h1>Doctors</h1>
            <p class="page-description">Manage doctor profiles and information</p>
        </div>
        <div class="header-right">
            <button class="btn btn-primary" onclick="toggleAddDoctorForm()">
                <i class="fas fa-plus"></i> Add New Doctor
            </button>
        </div>
    </div>

    <!-- Add Doctor Form (Initially Hidden) -->
    <div class="card mb-4" id="addDoctorForm" style="display: none;">
        <div class="card-header">
            <h3>Add New Doctor</h3>
        </div>
        <div class="card-body">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="first_name">First Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-user-md"></i></span>
                            </div>
                            <input type="text" id="first_name" name="first_name" class="form-control <?php echo (!empty($first_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $first_name; ?>" required>
                            <div class="invalid-feedback"><?php echo $first_name_err ?: 'Please provide first name'; ?></div>
                        </div>
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label for="last_name">Last Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" id="last_name" name="last_name" class="form-control <?php echo (!empty($last_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $last_name; ?>" required>
                            <div class="invalid-feedback"><?php echo $last_name_err ?: 'Please provide last name'; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="specialization">Specialization <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-stethoscope"></i></span>
                            </div>
                            <input type="text" id="specialization" name="specialization" class="form-control <?php echo (!empty($specialization_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $specialization; ?>" required>
                            <div class="invalid-feedback"><?php echo $specialization_err ?: 'Please provide specialization'; ?></div>
                        </div>
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label for="qualification">Qualification <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
                            </div>
                            <input type="text" id="qualification" name="qualification" class="form-control <?php echo (!empty($qualification_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $qualification; ?>" required>
                            <div class="invalid-feedback"><?php echo $qualification_err ?: 'Please provide qualification'; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="experience_years">Experience (Years) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-briefcase"></i></span>
                            </div>
                            <input type="number" id="experience_years" name="experience_years" min="0" step="1" class="form-control <?php echo (!empty($experience_years_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $experience_years; ?>" required>
                            <div class="invalid-feedback"><?php echo $experience_years_err ?: 'Please provide years of experience'; ?></div>
                        </div>
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label for="phone">Phone <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            </div>
                            <input type="tel" id="phone" name="phone" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $phone; ?>" required>
                            <div class="invalid-feedback"><?php echo $phone_err ?: 'Please provide phone number'; ?></div>
                        </div>
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label for="consultation_fee">Consultation Fee (₹) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-rupee-sign"></i></span>
                            </div>
                            <input type="number" id="consultation_fee" name="consultation_fee" min="0" step="0.01" class="form-control <?php echo (!empty($consultation_fee_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $consultation_fee; ?>" required>
                            <div class="invalid-feedback"><?php echo $consultation_fee_err ?: 'Please provide consultation fee'; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        </div>
                        <input type="email" id="email" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>" required>
                        <div class="invalid-feedback"><?php echo $email_err ?: 'Please provide a valid email address'; ?></div>
                    </div>
                </div>
                
                <div class="form-group text-right">
                    <button type="button" class="btn btn-outline-secondary mr-2" onclick="toggleAddDoctorForm()">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Doctor
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Doctors List -->
    <div class="card">
        <div class="card-header">
            <h3>Doctor Directory</h3>
            <div class="card-actions">
                <div class="search-box">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search doctors...">
                    <i class="fas fa-search search-icon"></i>
                </div>
            </div>
        </div>
        <div class="card-body">
            <?php if(count($doctors) > 0): ?>
                <div class="row">
                    <?php foreach($doctors as $doctor): ?>
                        <div class="col-md-6 col-lg-4 mb-4 doctor-card">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="avatar avatar-lg bg-primary text-white rounded-circle mr-3">
                                            <?php echo strtoupper(substr($doctor['first_name'], 0, 1) . substr($doctor['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h5 class="card-title mb-0">Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h5>
                                            <p class="text-muted mb-0"><?php echo htmlspecialchars($doctor['specialization']); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="doctor-details">
                                        <div class="detail-item">
                                            <i class="fas fa-graduation-cap text-primary mr-2"></i>
                                            <span><?php echo htmlspecialchars($doctor['qualification']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-briefcase text-primary mr-2"></i>
                                            <span><?php echo $doctor['experience_years']; ?> years experience</span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-phone text-primary mr-2"></i>
                                            <span><?php echo !empty($doctor['phone']) ? $doctor['phone'] : 'N/A'; ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-envelope text-primary mr-2"></i>
                                            <span><?php echo !empty($doctor['email']) ? $doctor['email'] : 'N/A'; ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-rupee-sign text-primary mr-2"></i>
                                            <span>₹<?php echo number_format($doctor['consultation_fee'], 2); ?> consultation fee</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <div class="btn-group w-100">
                                        <a href="doctor_details.php?id=<?php echo $doctor['id']; ?>" class="btn btn-sm btn-outline-primary" data-toggle="tooltip" title="View Profile">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="edit_doctor.php?id=<?php echo $doctor['id']; ?>" class="btn btn-sm btn-outline-secondary" data-toggle="tooltip" title="Edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this doctor?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="doctor_id" value="<?php echo $doctor['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-toggle="tooltip" title="Delete">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="fas fa-user-md fa-4x text-muted"></i>
                    </div>
                    <h4 class="text-muted">No doctors found</h4>
                    <p class="text-muted">Add your first doctor by clicking the button below</p>
                    <button class="btn btn-primary mt-2" onclick="toggleAddDoctorForm()">
                        <i class="fas fa-plus"></i> Add Doctor
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Toggle add doctor form
function toggleAddDoctorForm() {
    const form = document.getElementById('addDoctorForm');
    if (form.style.display === 'none') {
        form.style.display = 'block';
        window.scrollTo({ top: form.offsetTop - 20, behavior: 'smooth' });
    } else {
        form.style.display = 'none';
    }
}

// Search functionality
$(document).ready(function(){
    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();
    
    // Search functionality
    $("#searchInput").on("keyup", function() {
        var value = $(this).val().toLowerCase();
        $(".doctor-card").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
    
    // Form validation
    var forms = document.getElementsByClassName('needs-validation');
    var validation = Array.prototype.filter.call(forms, function(form) {
        form.addEventListener('submit', function(event) {
            if (form.checkValidity() === false) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
});
</script>

<style>
.doctor-card .card {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    border: 1px solid #e2e8f0;
}

.doctor-card .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.avatar {
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
}

.avatar-sm {
    width: 36px;
    height: 36px;
    font-size: 14px;
}

.avatar-lg {
    width: 60px;
    height: 60px;
    font-size: 24px;
}

.doctor-details {
    margin-top: 1rem;
}

.detail-item {
    display: flex;
    align-items: center;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.detail-item i {
    width: 20px;
    text-align: center;
}

.btn-group .btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-group .btn i {
    margin-right: 5px;
}

.search-box {
    position: relative;
    max-width: 300px;
}

.search-box .form-control {
    padding-left: 2.5rem;
}

.search-box .search-icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #6b7280;
}
</style>

<?php include 'includes/footer.php'; ?>