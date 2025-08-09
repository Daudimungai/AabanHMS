<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');     // Default XAMPP/WAMP username
define('DB_PASSWORD', '');         // Default XAMPP/WAMP password is empty
define('DB_NAME', 'aabanhms');     // You'll need to create this database

// Application configuration
define('SITE_NAME', 'Aaban HMS');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/AabanHMS');
define('ADMIN_EMAIL', 'admin@aabanhms.com');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session configuration before starting the session
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? '1' : '0');
    
    session_start();
}

// Include the database functions
require_once __DIR__ . '/db_functions.php';

// Helper function to sanitize input
function sanitize($data) {
    $conn = getDbConnection();
    return $conn ? $conn->real_escape_string(trim($data)) : '';
}
?>
