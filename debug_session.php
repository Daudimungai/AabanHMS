<?php
// Debug session script
session_start();

echo "<h2>Session Debug Information</h2>";
echo "<h3>Session Status: " . session_status() . " (2 = active, 1 = none, 0 = disabled)</h3>";

echo "<h3>Session ID: " . session_id() . "</h3>";

echo "<h3>Session Cookie Parameters:</h3>";
echo "<pre>";
print_r(session_get_cookie_params());
echo "</pre>";

echo "<h3>Current Session Data:</h3>";
if (empty($_SESSION)) {
    echo "<p>No session data found.</p>";
} else {
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
}

// Test database connection
require_once 'includes/config.php';
require_once 'includes/db_functions.php';

try {
    $test = dbQuery("SELECT 1 as test");
    echo "<div style='color:green;'><h3>✅ Database Connection: Successful</h3></div>";
} catch (Exception $e) {
    echo "<div style='color:red;'><h3>❌ Database Connection Failed: " . $e->getMessage() . "</h3></div>";
}

// Test if user is logged in
if (!isset($_SESSION['loggedin']) || !isset($_SESSION['user_id'])) {
    echo "<div style='color:red;'><h3>❌ User is NOT logged in (missing session variables)</h3></div>";
    
    // Check what's in the session
    echo "<h3>Available Session Variables:</h3>";
    echo "<pre>";
    var_dump($_SESSION);
    echo "</pre>";
    
    // Check if session is being destroyed somewhere
    if (isset($_SESSION['destroyed']) && $_SESSION['destroyed'] < time() - 300) {
        echo "<div style='color:orange;'><h3>⚠️ Session was destroyed</h3></div>";
    }
} else {
    echo "<div style='color:green;'><h3>✅ User is logged in</h3></div>";
    echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
    echo "<p>Username: " . ($_SESSION['username'] ?? 'Not set') . "</p>";
    echo "<p>Role: " . ($_SESSION['role'] ?? 'Not set') . "</p>";
}

// Test direct database query for appointments
try {
    $appointments = dbQuery("SELECT COUNT(*) as count FROM appointments");
    echo "<div style='color:green;'><h3>✅ Appointments Table: Found " . $appointments[0]['count'] . " records</h3></div>";
} catch (Exception $e) {
    echo "<div style='color:red;'><h3>❌ Error accessing appointments table: " . $e->getMessage() . "</h3></div>";
}

// Check for common session issues
$sessionPath = session_save_path();
if (!is_writable($sessionPath)) {
    echo "<div style='color:red;'><h3>❌ Session directory ($sessionPath) is not writable</h3></div>";
} else {
    echo "<div style='color:green;'><h3>✅ Session directory ($sessionPath) is writable</h3></div>";
}

// Output PHP info for debugging
if (isset($_GET['phpinfo'])) {
    phpinfo();
} else {
    echo "<p><a href='?phpinfo=1'>Show PHP Info</a> | <a href='login.php'>Go to Login</a> | <a href='appointments.php'>Try Appointments</a> | <a href='new_appointments.php'>Try New Appointments</a></p>";
}
?>
