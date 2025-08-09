<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing Billing Table Structure</h2>";

// Include database functions
require_once 'includes/db_functions.php';

try {
    echo "✅ Connected to database successfully<br>";
    
    // Check if billing table exists
    $result = dbQuery("SHOW TABLES LIKE 'billing'");
    if (empty($result)) {
        echo "❌ Billing table does not exist. Please run create_billing_table.php first.<br>";
        exit;
    }
    
    echo "✅ Billing table exists<br>";
    
    // Check if description column exists
    $result = dbQuery("SHOW COLUMNS FROM billing LIKE 'description'");
    if (empty($result)) {
        echo "Adding description column...<br>";
        dbQuery("ALTER TABLE billing ADD COLUMN description TEXT AFTER amount");
        echo "✅ Description column added<br>";
    } else {
        echo "✅ Description column already exists<br>";
    }
    
    // Check foreign key constraints
    $result = dbQuery("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                       WHERE TABLE_NAME = 'billing' AND CONSTRAINT_NAME LIKE 'billing_ibfk_%'");
    
    if (!empty($result)) {
        echo "Dropping old foreign key constraints...<br>";
        foreach ($result as $constraint) {
            dbQuery("ALTER TABLE billing DROP FOREIGN KEY " . $constraint['CONSTRAINT_NAME']);
        }
        echo "✅ Old foreign key constraints dropped<br>";
    }
    
    // Add new foreign key constraints
    echo "Adding new foreign key constraints...<br>";
    dbQuery("ALTER TABLE billing ADD CONSTRAINT billing_ibfk_1 FOREIGN KEY (patient_id) REFERENCES users(id)");
    dbQuery("ALTER TABLE billing ADD CONSTRAINT billing_ibfk_2 FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL");
    echo "✅ New foreign key constraints added<br>";
    
    // Make appointment_id nullable
    dbQuery("ALTER TABLE billing MODIFY appointment_id INT NULL");
    echo "✅ Appointment_id made nullable<br>";
    
    // Verify the table structure
    echo "<h3>Current Billing Table Structure:</h3>";
    $result = dbQuery("DESCRIBE billing");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach ($result as $row) {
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
    
    echo "<p style='color: green; font-weight: bold;'>✅ Billing table structure updated successfully!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='billing.php'>Test Billing Page</a></p>";
echo "<p><a href='admin/reports.php'>Test Reports Page</a></p>";
?> 