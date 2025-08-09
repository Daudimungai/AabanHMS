<?php
session_start();
require_once 'config/database.php';

// Initialize variables
$username = $password = "";
$username_err = $password_err = $login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    
    try {
        // Prepare a select statement
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = :username");
        $stmt->bindParam(":username", $username, PDO::PARAM_STR);
        $stmt->execute();
        
        if($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(password_verify($password, $user['password'])) {
                // Password is correct, start a new session
                session_start();
                
                // Store data in session variables
                $_SESSION["loggedin"] = true;
                $_SESSION["id"] = $user['id'];
                $_SESSION["username"] = $user['username'];
                $_SESSION["role"] = $user['role'];
                
                // Redirect based on role
                switch($user['role']) {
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
            } else {
                header("location: login.php?error=1");
                exit;
            }
        } else {
            header("location: login.php?error=1");
            exit;
        }
    } catch(PDOException $e) {
        header("location: login.php?error=2");
        exit;
    }
} else {
    header("location: login.php");
    exit;
}

$conn->close();
?> 