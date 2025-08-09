<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Patient Database</h2>";

try {
    require_once 'includes/db_functions.php';
    
    // Check if there are any patients
    $result = dbQuery("SELECT COUNT(*) as count FROM users WHERE role = 'patient'");
    $patient_count = $result[0]['count'] ?? 0;
    
    echo "<p>Current patients in database: <strong>$patient_count</strong></p>";
    
    if ($patient_count == 0) {
        echo "<p>No patients found. Creating test patients...</p>";
        
        // Create test patients
        $test_patients = [
            [
                'username' => 'john.doe',
                'email' => 'john.doe@example.com',
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'first_name' => 'John',
                'last_name' => 'Doe',
                'phone' => '1234567890',
                'gender' => 'Male',
                'date_of_birth' => '1990-01-15',
                'address' => '123 Main Street, City'
            ],
            [
                'username' => 'jane.smith',
                'email' => 'jane.smith@example.com',
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'phone' => '0987654321',
                'gender' => 'Female',
                'date_of_birth' => '1985-05-20',
                'address' => '456 Oak Avenue, Town'
            ],
            [
                'username' => 'mike.johnson',
                'email' => 'mike.johnson@example.com',
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'first_name' => 'Mike',
                'last_name' => 'Johnson',
                'phone' => '5551234567',
                'gender' => 'Male',
                'date_of_birth' => '1992-08-10',
                'address' => '789 Pine Road, Village'
            ]
        ];
        
        foreach ($test_patients as $patient) {
            $result = dbQuery(
                "INSERT INTO users (username, email, password, role, first_name, last_name, phone, gender, date_of_birth, address, created_at) 
                 VALUES (?, ?, ?, 'patient', ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $patient['username'],
                    $patient['email'],
                    $patient['password'],
                    $patient['first_name'],
                    $patient['last_name'],
                    $patient['phone'],
                    $patient['gender'],
                    $patient['date_of_birth'],
                    $patient['address']
                ],
                'sssssssss'
            );
            
            if ($result !== false) {
                echo "<p>✅ Created patient: {$patient['first_name']} {$patient['last_name']}</p>";
            } else {
                echo "<p>❌ Failed to create patient: {$patient['first_name']} {$patient['last_name']}</p>";
            }
        }
        
        // Check again
        $result = dbQuery("SELECT COUNT(*) as count FROM users WHERE role = 'patient'");
        $new_count = $result[0]['count'] ?? 0;
        echo "<p><strong>Total patients after creation: $new_count</strong></p>";
        
    } else {
        // Show existing patients
        $patients = dbQuery("SELECT id, first_name, last_name, email, phone FROM users WHERE role = 'patient' LIMIT 5");
        echo "<p>Existing patients:</p>";
        echo "<ul>";
        foreach ($patients as $patient) {
            echo "<li>{$patient['first_name']} {$patient['last_name']} ({$patient['email']})</li>";
        }
        echo "</ul>";
    }
    
    echo "<p><a href='admin/medical-records.php'>Test Medical Records Search</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?> 