<?php
// Database configuration
$host = 'localhost';
$dbname = 'aabanhms';
$username = 'root';
$password = '';

try {
    // Create connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if appointments table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'appointments'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "✅ Appointments table exists.\n\n";
        
        // Get table structure
        $stmt = $pdo->query("DESCRIBE appointments");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "📋 Table Structure:\n";
        echo str_pad("Field", 25) . str_pad("Type", 20) . str_pad("Null", 8) . str_pad("Key", 8) . "Default\n";
        echo str_repeat("-", 70) . "\n";
        
        foreach ($columns as $column) {
            echo str_pad($column['Field'], 25) . 
                 str_pad($column['Type'], 20) . 
                 str_pad($column['Null'], 8) . 
                 str_pad($column['Key'], 8) . 
                 $column['Default'] . "\n";
        }
        
        // Check for sample data
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "\n📊 Total appointments: " . $count . "\n";
        
        if ($count > 0) {
            $stmt = $pdo->query("SELECT * FROM appointments LIMIT 1");
            $sample = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "\n📝 Sample appointment data:\n";
            print_r($sample);
        }
    } else {
        echo "❌ Appointments table does not exist.\n";
    }
    
} catch(PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n🔍 Checking foreign key constraints...\n";
$required_tables = ['users'];
foreach ($required_tables as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    echo ($stmt->rowCount() > 0 ? "✅" : "❌") . " Table '$table' exists\n";
}

// Check session data
echo "\n🔐 Current session data:\n";
session_start();
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "Session is active\n";
    echo "Session variables: " . print_r($_SESSION, true) . "\n";
} else {
    echo "Session is not active\n";
}
?>
