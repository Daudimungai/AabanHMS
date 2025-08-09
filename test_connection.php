<?php
// Include the configuration file
require_once __DIR__ . '/includes/config.php';

// Set content type to HTML with proper encoding
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Connection Test</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .test { margin-bottom: 20px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .test h3 { margin-top: 0; }
    </style>
</head>
<body>
    <h2>Database Connection Test</h2>

    <div class='test'>
        <h3>Test 1: Checking Required Extensions</h3>
        <p>
        <?php
        $extensions = ['mysqli', 'pdo_mysql', 'session'];
        $all_loaded = true;
        
        foreach ($extensions as $ext) {
            if (extension_loaded($ext)) {
                echo "<span style='color:green;'>&#10004; $ext extension is loaded</span><br>\n";
            } else {
                echo "<span style='color:red;'>&#10060; $ext extension is NOT loaded</span><br>\n";
                $all_loaded = false;
            }
        }
        
        if (!$all_loaded) {
            echo "</p></div>";
            echo "<div class='test error'><p>Please enable the missing PHP extensions in your php.ini file.</p></div>";
            exit;
        }
        ?>
        </p>
    </div>
    
    <div class='test'>
        <h3>Test 2: Database Connection</h3>
        <?php
        // Test database connection using our config
        $conn = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        
        if ($conn->connect_error) {
            echo "<p style='color:red;'>&#10060; Connection failed: " . htmlspecialchars($conn->connect_error) . "</p>\n";
            echo "<p>Please check your database configuration in <code>includes/config.php</code></p>\n";
        } else {
            echo "<p style='color:green;'>&#10004; Successfully connected to database: " . htmlspecialchars(DB_NAME) . "</p>\n";
            echo "<p>Server version: " . htmlspecialchars($conn->server_info) . "</p>\n";
            
            // Test if we can execute a query
            $result = $conn->query("SELECT VERSION() AS version");
            if ($result) {
                $row = $result->fetch_assoc();
                echo "<p>MySQL version: " . htmlspecialchars($row['version']) . "</p>\n";
                $result->free();
            }
            
            // Check database tables
            echo "<h4>Database Tables:</h4>\n";
            $result = $conn->query("SHOW TABLES");
            if ($result) {
                if ($result->num_rows > 0) {
                    echo "<ul>\n";
                    while ($row = $result->fetch_row()) {
                        echo "<li>" . htmlspecialchars($row[0]) . "</li>\n";
                    }
                    echo "</ul>\n";
                } else {
                    echo "<p>No tables found in the database.</p>\n";
                }
                $result->free();
            } else {
                echo "<p>Could not list tables: " . htmlspecialchars($conn->error) . "</p>\n";
            }
            
            $conn->close();
        }
        ?>
    </div>
    
    <div class='test'>
        <h3>Test 3: Session Configuration</h3>
        <?php
        if (session_status() === PHP_SESSION_ACTIVE) {
            echo "<p style='color:green;'>&#10004; Session is active</p>\n";
            echo "<p>Session ID: " . session_id() . "</p>\n";
            
            // Test session variables
            if (!isset($_SESSION['test_time'])) {
                $_SESSION['test_time'] = date('Y-m-d H:i:s');
                echo "<p>Session test variable set. Refresh the page to see if it persists.</p>\n";
            } else {
                echo "<p>Session test variable value: " . htmlspecialchars($_SESSION['test_time']) . "</p>\n";
                echo "<p>Session test passed! Session data is being maintained between requests.</p>\n";
            }
        } else {
            echo "<p style='color:red;'>&#10060; Session is not active</p>\n";
        }
        ?>
    </div>
</body>
</html>
