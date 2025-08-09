<?php
require_once 'config/database.php';

// Test database connection
echo "Testing Database Connection...\n";
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "✅ Database connection successful\n\n";

// Test patient insertion
echo "Testing Patient Insertion...\n";
$test_patient = array(
    'first_name' => 'John',
    'last_name' => 'Doe',
    'email' => 'john.doe@example.com',
    'phone' => '1234567890',
    'gender' => 'Male',
    'date_of_birth' => '1990-01-01',
    'address' => '123 Test Street',
    'medical_history' => 'No significant medical history'
);

$sql = "INSERT INTO patients (first_name, last_name, email, phone, gender, date_of_birth, address, medical_history, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ssssssss", 
        $test_patient['first_name'],
        $test_patient['last_name'],
        $test_patient['email'],
        $test_patient['phone'],
        $test_patient['gender'],
        $test_patient['date_of_birth'],
        $test_patient['address'],
        $test_patient['medical_history']
    );
    
    if ($stmt->execute()) {
        echo "✅ Test patient created successfully\n";
        echo "Patient ID: " . $conn->insert_id . "\n";
    } else {
        echo "❌ Error creating test patient: " . $stmt->error . "\n";
    }
    $stmt->close();
} else {
    echo "❌ Error preparing statement: " . $conn->error . "\n";
}

// Test patient retrieval
echo "\nTesting Patient Retrieval...\n";
$sql = "SELECT * FROM patients WHERE email = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("s", $test_patient['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $patient = $result->fetch_assoc();
        echo "✅ Test patient retrieved successfully\n";
        echo "Patient Details:\n";
        echo "Name: " . $patient['first_name'] . " " . $patient['last_name'] . "\n";
        echo "Email: " . $patient['email'] . "\n";
        echo "Phone: " . $patient['phone'] . "\n";
    } else {
        echo "❌ Error: Test patient not found\n";
    }
    $stmt->close();
} else {
    echo "❌ Error preparing retrieval statement: " . $conn->error . "\n";
}

// Test patient search
echo "\nTesting Patient Search...\n";
$search_term = "John";
$sql = "SELECT * FROM patients WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ?";
if ($stmt = $conn->prepare($sql)) {
    $search_pattern = "%$search_term%";
    $stmt->bind_param("sss", $search_pattern, $search_pattern, $search_pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "✅ Search successful\n";
        echo "Found " . $result->num_rows . " matching patients\n";
    } else {
        echo "❌ No patients found matching search term\n";
    }
    $stmt->close();
} else {
    echo "❌ Error preparing search statement: " . $conn->error . "\n";
}

$conn->close();
?> 