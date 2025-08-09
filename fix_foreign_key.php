<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing Foreign Key Constraint</h2>";

// Include database functions
require_once 'includes/db_functions.php';

try {
    echo "✅ Connected to database successfully<br>";
    
    // Check if billing table exists
    $result = dbQuery("SHOW TABLES LIKE 'billing'");
    if (empty($result)) {
        echo "❌ Billing table does not exist.<br>";
        exit;
    }
    
    echo "✅ Billing table exists<br>";
    
    // Get current foreign key constraints
    $constraints = dbQuery("
        SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_NAME = 'billing' 
        AND CONSTRAINT_NAME LIKE 'billing_ibfk_%'
    ");
    
    echo "<h3>Current Foreign Key Constraints:</h3>";
    if (!empty($constraints)) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Constraint Name</th><th>Column</th><th>References Table</th><th>References Column</th></tr>";
        foreach ($constraints as $constraint) {
            echo "<tr>";
            echo "<td>" . $constraint['CONSTRAINT_NAME'] . "</td>";
            echo "<td>" . $constraint['COLUMN_NAME'] . "</td>";
            echo "<td>" . $constraint['REFERENCED_TABLE_NAME'] . "</td>";
            echo "<td>" . $constraint['REFERENCED_COLUMN_NAME'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Drop all existing foreign key constraints
        echo "<br>Dropping existing foreign key constraints...<br>";
        foreach ($constraints as $constraint) {
            $dropQuery = "ALTER TABLE billing DROP FOREIGN KEY " . $constraint['CONSTRAINT_NAME'];
            dbQuery($dropQuery);
            echo "✅ Dropped constraint: " . $constraint['CONSTRAINT_NAME'] . "<br>";
        }
    } else {
        echo "No foreign key constraints found.<br>";
    }
    
    // Add new foreign key constraints
    echo "<br>Adding new foreign key constraints...<br>";
    
    // Add constraint for patient_id -> users(id)
    dbQuery("ALTER TABLE billing ADD CONSTRAINT billing_ibfk_1 FOREIGN KEY (patient_id) REFERENCES users(id)");
    echo "✅ Added constraint: patient_id -> users(id)<br>";
    
    // Add constraint for appointment_id -> appointments(id) if appointments table exists
    $appointmentsExists = dbQuery("SHOW TABLES LIKE 'appointments'");
    if (!empty($appointmentsExists)) {
        dbQuery("ALTER TABLE billing ADD CONSTRAINT billing_ibfk_2 FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL");
        echo "✅ Added constraint: appointment_id -> appointments(id)<br>";
    } else {
        echo "⚠️ Appointments table not found, skipping appointment_id constraint<br>";
    }
    
    // Verify the new constraints
    echo "<h3>Updated Foreign Key Constraints:</h3>";
    $newConstraints = dbQuery("
        SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_NAME = 'billing' 
        AND CONSTRAINT_NAME LIKE 'billing_ibfk_%'
    ");
    
    if (!empty($newConstraints)) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Constraint Name</th><th>Column</th><th>References Table</th><th>References Column</th></tr>";
        foreach ($newConstraints as $constraint) {
            echo "<tr>";
            echo "<td>" . $constraint['CONSTRAINT_NAME'] . "</td>";
            echo "<td>" . $constraint['COLUMN_NAME'] . "</td>";
            echo "<td>" . $constraint['REFERENCED_TABLE_NAME'] . "</td>";
            echo "<td>" . $constraint['REFERENCED_COLUMN_NAME'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No foreign key constraints found after update.<br>";
    }
    
    echo "<p style='color: green; font-weight: bold;'>✅ Foreign key constraints updated successfully!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='billing.php'>Test Billing Page</a></p>";
echo "<p><a href='admin/reports.php'>Test Reports Page</a></p>";
?> 