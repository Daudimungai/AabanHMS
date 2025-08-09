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
    // Get billing data
    $bills = dbQuery(
        "SELECT b.id, b.created_at, b.amount, b.description, b.payment_status,
                CONCAT(p.first_name, ' ', p.last_name) as patient_name
         FROM billing b
         JOIN users p ON b.patient_id = p.id
         WHERE b.created_at BETWEEN ? AND ?
         ORDER BY b.created_at DESC",
        [$start_date, $end_date]
    );
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="billing_' . $start_date . '_to_' . $end_date . '.csv"');
    
    // Create file pointer connected to the output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for proper encoding
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add CSV headers
    fputcsv($output, [
        'Bill ID',
        'Date',
        'Patient Name',
        'Amount (KES)',
        'Description',
        'Payment Status'
    ]);
    
    // Add data rows
    foreach ($bills as $bill) {
        fputcsv($output, [
            $bill['id'],
            date('Y-m-d', strtotime($bill['created_at'])),
            $bill['patient_name'],
            number_format($bill['amount'], 2),
            $bill['description'],
            ucfirst($bill['payment_status'])
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    // If there's an error, redirect back to reports page
    header("location: reports.php?error=" . urlencode("Error exporting data: " . $e->getMessage()));
    exit;
}
?> 