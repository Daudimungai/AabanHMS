<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Updating Billing Table Structure</h2>";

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

// Check if billing table exists
$result = $conn->query("SHOW TABLES LIKE 'billing'");
if ($result->num_rows == 0) {
    echo "❌ Billing table does not exist. Please run create_billing_table.php first.<br>";
    exit;
}

echo "✅ Billing table exists<br>";

// Update billing table structure
$alterQueries = [
    "ALTER TABLE billing MODIFY appointment_id INT NULL",
    "ALTER TABLE billing ADD COLUMN description TEXT AFTER amount",
    "ALTER TABLE billing DROP FOREIGN KEY IF EXISTS billing_ibfk_1",
    "ALTER TABLE billing DROP FOREIGN KEY IF EXISTS billing_ibfk_2",
    "ALTER TABLE billing ADD CONSTRAINT billing_ibfk_1 FOREIGN KEY (patient_id) REFERENCES users(id)",
    "ALTER TABLE billing ADD CONSTRAINT billing_ibfk_2 FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL"
];

foreach ($alterQueries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "✅ Executed: " . substr($query, 0, 50) . "...<br>";
    } else {
        echo "❌ Error executing query: " . $conn->error . "<br>";
        echo "Query: " . $query . "<br>";
    }
}

// Verify the table structure
echo "<h3>Current Billing Table Structure:</h3>";
$result = $conn->query("DESCRIBE billing");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Close connection
$conn->close();

echo "<p><a href='billing.php'>Test Billing Page</a></p>";
echo "<p><a href='admin/reports.php'>Test Reports Page</a></p>";
?> 