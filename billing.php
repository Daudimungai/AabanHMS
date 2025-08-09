<?php
session_start();

// Check if the user is logged in and has appropriate role
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Check if user is admin, doctor, or staff
$user_role = $_SESSION['role'] ?? 'guest';
$is_admin = ($user_role === 'admin');
$is_staff = in_array($user_role, ['admin', 'doctor', 'nurse', 'receptionist']);

if (!$is_staff) {
    header("location: login.php");
    exit;
}

require_once "includes/db_functions.php";

// Process delete request
if(isset($_GET["delete"]) && !empty(trim($_GET["delete"]))){
    try {
        $bill_id = (int)$_GET["delete"];
        $result = dbQuery("DELETE FROM billing WHERE id = ?", [$bill_id], 'i');
        if ($result !== false) {
            header("location: billing.php?success=Bill deleted successfully");
            exit();
        } else {
            $error_message = "Error deleting bill.";
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

$success_message = $_GET['success'] ?? '';
$error_message = '';

// Process form submission for new bill
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $patient_id = $amount = $description = $payment_status = "";
    $patient_id_err = $amount_err = $description_err = $payment_status_err = "";
    
    // Validate patient
    if(empty(trim($_POST["patient_id"]))){
        $patient_id_err = "Please select a patient.";
    } else{
        $patient_id = trim($_POST["patient_id"]);
    }
    
    // Validate amount
    if(empty(trim($_POST["amount"]))){
        $amount_err = "Please enter the amount.";
    } elseif(!is_numeric(trim($_POST["amount"])) || trim($_POST["amount"]) <= 0){
        $amount_err = "Please enter a valid amount.";
    } else{
        $amount = trim($_POST["amount"]);
    }
    
    // Validate description
    if(empty(trim($_POST["description"]))){
        $description_err = "Please enter a description.";
    } else{
        $description = trim($_POST["description"]);
    }
    
    // Validate payment status
    if(empty(trim($_POST["payment_status"]))){
        $payment_status_err = "Please select a payment status.";
    } else{
        $payment_status = trim($_POST["payment_status"]);
    }
    
    // Check input errors before inserting
    if(empty($patient_id_err) && empty($amount_err) && empty($description_err) && empty($payment_status_err)){
        try {
            $result = dbQuery(
                "INSERT INTO billing (patient_id, amount, notes, payment_status, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$patient_id, $amount, $description, $payment_status],
                'idss'
            );
            
            if ($result !== false) {
                header("location: billing.php?success=Bill created successfully");
                exit();
            } else {
                $error_message = "Error creating bill.";
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get all bills
try {
    $bills = dbQuery(
        "SELECT b.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name
         FROM billing b 
         JOIN users p ON b.patient_id = p.id 
         WHERE p.role = 'patient'
         ORDER BY b.created_at DESC"
    );
} catch (Exception $e) {
    $error_message = "Error fetching bills: " . $e->getMessage();
    $bills = [];
}

// Get all patients for dropdown
try {
    $patients = dbQuery(
        "SELECT id, first_name, last_name FROM users WHERE role = 'patient' ORDER BY first_name, last_name"
    );
} catch (Exception $e) {
    $error_message = "Error fetching patients: " . $e->getMessage();
    $patients = [];
}

// Function to format currency in Kenyan Shillings
function formatKES($amount) {
    return 'KES ' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Management - AabanHMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .billing-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .billing-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .billing-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .bills-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn-primary { background-color: #007bff; color: white; }
        .btn-danger { background-color: #dc3545; color: white; }
        .btn-success { background-color: #28a745; color: white; }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .text-danger { color: #dc3545; }
    </style>
</head>
<body>
    <div class="billing-container">
        <div class="billing-header">
            <h1><i class="fas fa-file-invoice-dollar"></i> Billing Management</h1>
            <a href="admin/dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Add New Bill Form -->
        <div class="billing-form">
            <h3><i class="fas fa-plus"></i> Add New Bill</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_id">Patient *</label>
                        <select name="patient_id" id="patient_id" class="form-control" required>
                            <option value="">Select Patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>">
                                    <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($patient_id_err)): ?>
                            <span class="text-danger"><?php echo $patient_id_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="amount">Amount (KES) *</label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control" required>
                        <?php if (!empty($amount_err)): ?>
                            <span class="text-danger"><?php echo $amount_err; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_status">Payment Status *</label>
                        <select name="payment_status" id="payment_status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <?php if (!empty($payment_status_err)): ?>
                            <span class="text-danger"><?php echo $payment_status_err; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea name="description" id="description" class="form-control" rows="3" required></textarea>
                    <?php if (!empty($description_err)): ?>
                        <span class="text-danger"><?php echo $description_err; ?></span>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Bill
                </button>
            </form>
        </div>
        
        <!-- Bills Table -->
        <div class="bills-table">
            <h3><i class="fas fa-list"></i> All Bills</h3>
            <?php if (!empty($bills)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Bill ID</th>
                                <th>Patient</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bills as $bill): ?>
                                <tr>
                                    <td>#<?php echo $bill['id']; ?></td>
                                    <td><?php echo htmlspecialchars($bill['patient_name']); ?></td>
                                    <td><?php echo formatKES($bill['amount']); ?></td>
                                    <td><?php echo htmlspecialchars($bill['notes']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($bill['payment_status']); ?>">
                                            <?php echo ucfirst($bill['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($bill['created_at'])); ?></td>
                                    <td>
                                        <a href="edit_bill.php?id=<?php echo $bill['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $bill['id']; ?>" class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Are you sure you want to delete this bill?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">No bills found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 