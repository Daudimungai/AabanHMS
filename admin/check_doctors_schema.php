<?php
require_once 'includes/db_functions.php';

try {
    // Get the table structure
    $result = dbQuery("SHOW COLUMNS FROM doctors");
    echo "<h2>Doctors Table Structure</h2>";
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
    // Get the first row to see sample data
    $sample = dbQuery("SELECT * FROM doctors LIMIT 1");
    echo "<h2>Sample Data</h2>";
    echo "<pre>";
    print_r($sample);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
