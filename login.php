<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very beginning
session_start();

// Include database configuration - this creates a new $conn variable
require_once "config/database.php";

// Function to clean up any pending results
function cleanup_db_connection($conn) {
    while ($conn->more_results()) {
        $conn->next_result();
        if ($result = $conn->store_result()) {
            $result->free();
        }
    }
}

// Clean up any pending results before starting
cleanup_db_connection($conn);

// Debug: Log session data
error_log("Session data at start: " . print_r($_SESSION, true));

// Check if user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    error_log("User already logged in, redirecting...");
    // Redirect based on role
    switch($_SESSION["role"]) {
        case 'admin':
            header("location: admin/dashboard.php");
            break;
        case 'doctor':
            header("location: doctor/dashboard.php");
            break;
        case 'nurse':
            header("location: nurse/dashboard.php");
            break;
        case 'receptionist':
            header("location: receptionist/dashboard.php");
            break;
        default:
            header("location: dashboard.php");
    }
    exit;
}

// Initialize error variables
$username_err = $password_err = $login_err = "";

// Process form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    error_log("Login form submitted");
    
    // Check if username is empty
    if(empty(trim($_POST["username"]))){
        $username_err = "Please enter username.";
        error_log("Username is empty");
    } else{
        $username = trim($_POST["username"]);
        error_log("Username: $username");
    }
    
    // Check if password is empty
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
        error_log("Password is empty");
    } else{
        $password = trim($_POST["password"]);
        error_log("Password: [hidden]");
    }
    
    // Validate credentials
    if(empty($username_err) && empty($password_err)){
        // Create a new database connection for this request
        $login_conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
        
        if($login_conn->connect_error) {
            die("Connection failed: " . $login_conn->connect_error);
        }
        
        // Prepare a select statement
        $sql = "SELECT id, username, password, role FROM users WHERE username = ?";
        
        if($stmt = $login_conn->prepare($sql)){
            // Bind variables to the prepared statement as parameters
            $stmt->bind_param("s", $param_username);
            
            // Set parameters
            $param_username = $username;
            
            // Attempt to execute the prepared statement
            if($stmt->execute()){
                // Store result
                $stmt->store_result();
                
                // Check if username exists, if yes then verify password
                if($stmt->num_rows == 1){                    
                    // Bind result variables
                    $stmt->bind_result($id, $username, $hashed_password, $role);
                    if($stmt->fetch()){
                        if(password_verify($password, $hashed_password)){
                            error_log("Password verified. Starting session...");
                            // Password is correct, so start a new session
                            session_regenerate_id();
                            
                            // Store data in session variables
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["username"] = $username;                            
                            $_SESSION["role"] = $role;
                            
                            error_log("Session data set: " . print_r($_SESSION, true));
                            
                            // Close statement and connection
                            $stmt->close();
                            $login_conn->close();
                            
                            // Redirect user based on role
                            $redirect = "dashboard.php";
                            switch($role) {
                                case 'admin': $redirect = "admin/dashboard.php"; break;
                                case 'doctor': $redirect = "doctor/dashboard.php"; break;
                                case 'nurse': $redirect = "nurse/dashboard.php"; break;
                                case 'receptionist': $redirect = "receptionist/dashboard.php"; break;
                            }
                            error_log("Redirecting to: $redirect");
                            header("Location: $redirect");
                            exit();
                        } else {
                            // Password is not valid
                            error_log("Invalid password");
                            $login_err = "Invalid username or password.";
                        }
                    }
                } else {
                    // Username doesn't exist
                    error_log("No user found with username: $username");
                    $login_err = "Invalid username or password.";
                }
            } else {
                error_log("Error executing statement: " . $login_conn->error);
                $login_err = "Oops! Something went wrong. Please try again later.";
            }
            
            // Close statement
            $stmt->close();
        } else {
            error_log("Error preparing statement: " . $login_conn->error);
            $login_err = "Database error. Please try again later.";
        }
        
        // Close connection
        $login_conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aadan Hospital Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="islamic-logo" style="display:flex;flex-direction:column;align-items:center;margin-bottom:1.2em;">
            <svg width="48" height="48" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18" r="16" fill="#219150" stroke="#D4AF37" stroke-width="3"/>
                <path d="M24 18a6 6 0 1 1-12 0 6 6 0 0 1 12 0z" fill="#F8F9F5"/>
                <path d="M28 12l-2 1 1-2-1-2 2 1 2-1-1 2 1 2-2 1z" fill="#D4AF37"/>
            </svg>
            <div style="font-size:1em;color:#D4AF37;font-weight:500;margin-top:0.3em;">Care with Compassion & Faith</div>
        </div>
        <h2>Aadan Hospital Management System</h2>
        <h3>Login</h3>
        <?php if(!empty($login_err)): ?>
            <div class="alert alert-danger"><?php echo $login_err; ?></div>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo isset($username) ? $username : ''; ?>">
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Login">
            </div>
            <p>Don't have an account? <a href="register.php">Sign up here</a>.</p>
        </form>
    </div>
</body>
</html>