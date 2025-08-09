<?php
require_once 'database.php';

try {
    // Test users data
    $users = [
        [
            'username' => 'admin',
            'password' => 'admin123',
            'role' => 'admin'
        ],
        [
            'username' => 'doctor',
            'password' => 'doctor123',
            'role' => 'doctor'
        ],
        [
            'username' => 'nurse',
            'password' => 'nurse123',
            'role' => 'nurse'
        ],
        [
            'username' => 'receptionist',
            'password' => 'receptionist123',
            'role' => 'receptionist'
        ]
    ];

    // Check if users table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        // Create users table
        $conn->exec("CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'doctor', 'nurse', 'receptionist') NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        echo "Users table created successfully.<br>";
    }

    // Add test users
    foreach ($users as $user) {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(":username", $user['username']);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            // Create user
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, :role)");
            $stmt->bindParam(":username", $user['username']);
            $stmt->bindParam(":password", password_hash($user['password'], PASSWORD_DEFAULT));
            $stmt->bindParam(":role", $user['role']);
            
            if ($stmt->execute()) {
                echo "User {$user['username']} created successfully.<br>";
            } else {
                echo "Error creating user {$user['username']}.<br>";
            }
        } else {
            echo "User {$user['username']} already exists.<br>";
        }
    }

    echo "<br>Test users created successfully!<br>";
    echo "<br>Login credentials:<br>";
    echo "Admin - Username: admin, Password: admin123<br>";
    echo "Doctor - Username: doctor, Password: doctor123<br>";
    echo "Nurse - Username: nurse, Password: nurse123<br>";
    echo "Receptionist - Username: receptionist, Password: receptionist123<br>";
    echo "<br><a href='../login.php'>Go to Login Page</a>";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 