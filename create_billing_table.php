<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Creating Billing Table</h2>";

// Database connection details
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'aabanhms';

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}
echo "✅ Connected to database successfully<br>";

// SQL to create billing table
$sql = "CREATE TABLE IF NOT EXISTS billing (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    appointment_id INT NULL,
    bill_number VARCHAR(20) UNIQUE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description TEXT,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'partially_paid', 'cancelled') DEFAULT 'pending',
    payment_date TIMESTAMP NULL,
    payment_method ENUM('cash', 'card', 'insurance', 'bank_transfer') DEFAULT 'cash',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

// Execute query
if ($conn->query($sql) === TRUE) {
    echo "✅ Billing table created successfully<br>";
    
    // Verify the table was created
    $result = $conn->query("SHOW TABLES LIKE 'billing'");
    if ($result->num_rows > 0) {
        echo "✅ Verification: Billing table exists in the database<br>";
    } else {
        echo "❌ Verification: Billing table was not created<br>";
    }
} else {
    echo "❌ Error creating billing table: " . $conn->error . "<br>";
}

// Close connection
$conn->close();

// Add link to test connection
echo "<p><a href='test_connection.php'>Test Database Connection Again</a></p>";
?>
