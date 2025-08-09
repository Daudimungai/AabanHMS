<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

// Get date range parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

try {
    // Get appointments data
    $appointments = dbQuery(
        "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.status, a.notes,
                CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                CONCAT(d.first_name, ' ', d.last_name) as doctor_name
         FROM appointments a
         JOIN users p ON a.patient_id = p.id
         LEFT JOIN users d ON a.doctor_id = d.id
         WHERE a.appointment_date BETWEEN ? AND ?
         ORDER BY a.appointment_date DESC, a.start_time DESC",
        [$start_date, $end_date]
    );
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="appointments_' . $start_date . '_to_' . $end_date . '.csv"');
    
    // Create file pointer connected to the output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for proper encoding
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add CSV headers
    fputcsv($output, [
        'Appointment ID',
        'Date',
        'Start Time',
        'End Time',
        'Patient Name',
        'Doctor Name',
        'Status',
        'Notes'
    ]);
    
    // Add data rows
    foreach ($appointments as $appointment) {
        fputcsv($output, [
            $appointment['id'],
            date('Y-m-d', strtotime($appointment['appointment_date'])),
            date('H:i', strtotime($appointment['start_time'])),
            date('H:i', strtotime($appointment['end_time'])),
            $appointment['patient_name'],
            $appointment['doctor_name'] ?? 'Not assigned',
            ucfirst($appointment['status']),
            $appointment['notes'] ?? ''
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    // If there's an error, redirect back to reports page
    header("location: reports.php?error=" . urlencode("Error exporting data: " . $e->getMessage()));
    exit;
}
?> 