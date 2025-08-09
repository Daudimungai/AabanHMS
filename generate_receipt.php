<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";
require('fpdf/fpdf.php'); // Make sure to include the FPDF library

// Check if bill ID is provided
if(!isset($_GET["id"]) || empty(trim($_GET["id"]))){
    header("location: billing.php");
    exit;
}

$id = trim($_GET["id"]);

// Get bill information
$sql = "SELECT b.*, p.first_name as patient_first_name, p.last_name as patient_last_name, 
        p.phone as patient_phone, p.address as patient_address 
        FROM bills b 
        JOIN patients p ON b.patient_id = p.id 
        WHERE b.id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    $param_id = $id;
    
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        if(mysqli_num_rows($result) == 1){
            $bill = mysqli_fetch_array($result);
        } else{
            header("location: error.php");
            exit();
        }
    } else{
        echo "Oops! Something went wrong. Please try again later.";
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);

// Create PDF receipt
class PDF extends FPDF {
    function Header() {
        // Logo
        $this->Image('assets/images/logo.png', 10, 10, 30);
        
        // Hospital Name
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'AADAN HOSPITAL', 0, 1, 'C');
        
        // Address
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, '123 Hospital Street, Nairobi, Kenya', 0, 1, 'C');
        $this->Cell(0, 5, 'Phone: +254 123 456 789', 0, 1, 'C');
        $this->Cell(0, 5, 'Email: info@aadanhospital.com', 0, 1, 'C');
        
        // Line break
        $this->Ln(10);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// Create new PDF document
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

// Receipt Title
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 10, 'RECEIPT', 0, 1, 'C');
$pdf->Ln(5);

// Receipt Number and Date
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(60, 5, 'Receipt No: ' . str_pad($bill['id'], 6, '0', STR_PAD_LEFT), 0, 0);
$pdf->Cell(60, 5, 'Date: ' . date('d/m/Y', strtotime($bill['bill_date'])), 0, 1);

// Patient Information
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 5, 'Patient Information', 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(60, 5, 'Name: ' . $bill['patient_first_name'] . ' ' . $bill['patient_last_name'], 0, 0);
$pdf->Cell(60, 5, 'Phone: ' . $bill['patient_phone'], 0, 1);
$pdf->Cell(0, 5, 'Address: ' . $bill['patient_address'], 0, 1);

// Bill Details
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 5, 'Bill Details', 0, 1);
$pdf->SetFont('Arial', '', 10);

// Table header
$pdf->SetFillColor(240, 240, 240);
$pdf->Cell(120, 7, 'Description', 1, 0, 'L', true);
$pdf->Cell(60, 7, 'Amount (KES)', 1, 1, 'R', true);

// Table content
$pdf->Cell(120, 7, $bill['description'], 1, 0, 'L');
$pdf->Cell(60, 7, number_format($bill['amount'], 2), 1, 1, 'R');

// Total
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(120, 7, 'Total', 1, 0, 'R', true);
$pdf->Cell(60, 7, 'KES ' . number_format($bill['amount'], 2), 1, 1, 'R', true);

// Payment Status
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, 'Payment Status: ' . $bill['payment_status'], 0, 1);

// Terms and Conditions
$pdf->Ln(10);
$pdf->SetFont('Arial', 'I', 8);
$pdf->MultiCell(0, 5, 'Terms and Conditions:
1. This receipt is proof of payment for medical services rendered.
2. Please keep this receipt for your records.
3. For any queries, please contact our billing department.
4. Thank you for choosing Aadan Hospital.', 0, 'L');

// Output PDF
$pdf->Output('Receipt_' . str_pad($bill['id'], 6, '0', STR_PAD_LEFT) . '.pdf', 'I');
?> 