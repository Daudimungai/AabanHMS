<?php
require_once "config/database.php";

// Check if bills table exists
$result = $conn->query("SHOW TABLES LIKE 'bills'");
if ($result->num_rows > 0) {
    echo "The 'bills' table exists.\n";
    
    // Show table structure
    echo "\nTable structure:\n";
    $structure = $conn->query("DESCRIBE bills");
    while($row = $structure->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
} else {
    echo "The 'bills' table does not exist.\n";
    
    // Show all tables in the database
    echo "\nAvailable tables in the database:\n";
    $tables = $conn->query("SHOW TABLES");
    while($row = $tables->fetch_array()) {
        echo "- " . $row[0] . "\n";
    }
}

$conn->close();
?>
