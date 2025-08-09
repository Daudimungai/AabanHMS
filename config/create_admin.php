<?php
require_once 'database.php';

try {
    // Check if admin user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'admin'");
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        // Create admin user
        $username = 'admin';
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $role = 'admin';
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, :role)");
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":role", $role);
        
        if ($stmt->execute()) {
            echo "Admin user created successfully!<br>";
            echo "Username: admin<br>";
            echo "Password: admin123<br>";
            echo "<a href='../login.php'>Go to Login</a>";
        } else {
            echo "Error creating admin user.";
        }
    } else {
        echo "Admin user already exists.<br>";
        echo "<a href='../login.php'>Go to Login</a>";
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 