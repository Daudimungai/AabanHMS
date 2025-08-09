<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

try {
    // Get patients data
    $patients = dbQuery(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.gender, u.date_of_birth,
                p.blood_type, p.height, p.weight, p.blood_pressure, p.allergies, p.medical_history,
                p.insurance_provider, p.insurance_policy_number, p.emergency_contact_name,
                p.emergency_contact_phone, p.emergency_contact_relation, u.created_at
         FROM users u
         INNER JOIN patients p ON u.id = p.user_id
         WHERE u.role = 'patient'
         ORDER BY u.last_name, u.first_name"
    );
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="patients_' . date('Y-m-d') . '.csv"');
    
    // Create file pointer connected to the output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for proper encoding
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add CSV headers
    fputcsv($output, [
        'Patient ID',
        'First Name',
        'Last Name',
        'Email',
        'Phone',
        'Gender',
        'Date of Birth',
        'Blood Type',
        'Height (cm)',
        'Weight (kg)',
        'Blood Pressure',
        'Allergies',
        'Medical History',
        'Insurance Provider',
        'Insurance Policy Number',
        'Emergency Contact Name',
        'Emergency Contact Phone',
        'Emergency Contact Relation',
        'Registration Date'
    ]);
    
    // Add data rows
    foreach ($patients as $patient) {
        fputcsv($output, [
            $patient['id'],
            $patient['first_name'],
            $patient['last_name'],
            $patient['email'],
            $patient['phone'],
            ucfirst($patient['gender']),
            $patient['date_of_birth'] ? date('Y-m-d', strtotime($patient['date_of_birth'])) : '',
            $patient['blood_type'] ?? '',
            $patient['height'] ?? '',
            $patient['weight'] ?? '',
            $patient['blood_pressure'] ?? '',
            $patient['allergies'] ?? '',
            $patient['medical_history'] ?? '',
            $patient['insurance_provider'] ?? '',
            $patient['insurance_policy_number'] ?? '',
            $patient['emergency_contact_name'] ?? '',
            $patient['emergency_contact_phone'] ?? '',
            $patient['emergency_contact_relation'] ?? '',
            date('Y-m-d', strtotime($patient['created_at']))
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    // If there's an error, redirect back to reports page
    header("location: reports.php?error=" . urlencode("Error exporting data: " . $e->getMessage()));
    exit;
}
?> 