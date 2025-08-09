<?php
// Start session and check login
session_start();
if (!isset($_SESSION['loggedin']) || !isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

// Set user_id for backward compatibility
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = $_SESSION['id'];
}

// Include config and database functions
require_once 'includes/config.php';
require_once 'includes/db_functions.php';

// Get user info
$user_id = $_SESSION['id'];
$user_role = $_SESSION['role'] ?? 'guest';

// Set page title
$page_title = "Appointments | AabanHMS";

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get appointments based on user role
try {
    if ($user_role === 'patient') {
        $appointments = dbQuery(
            "SELECT a.*, d.username as doctor_name 
             FROM appointments a
             JOIN users d ON a.doctor_id = d.id
             WHERE a.patient_id = ?
             ORDER BY a.appointment_date DESC, a.start_time DESC",
            [$user_id]
        );
    } else {
        // Admin/Doctor view - show all appointments
        $appointments = dbQuery(
            "SELECT a.*, 
                    p.username as patient_name,
                    d.username as doctor_name
             FROM appointments a
             JOIN users p ON a.patient_id = p.id
             JOIN users d ON a.doctor_id = d.id
             ORDER BY a.appointment_date DESC, a.start_time DESC"
        );
    }
} catch (Exception $e) {
    $error = "Error loading appointments: " . $e->getMessage();
    error_log($error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { padding: 20px; }
        .appointment-card { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Appointments</h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row">
            <?php if (!empty($appointments)): ?>
                <?php foreach ($appointments as $appt): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card appointment-card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?>
                                    <span class="badge bg-<?php 
                                        switch($appt['status']) {
                                            case 'scheduled': echo 'primary'; break;
                                            case 'completed': echo 'success'; break;
                                            case 'cancelled': echo 'danger'; break;
                                            case 'no_show': echo 'warning'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>">
                                        <?php echo ucfirst($appt['status']); ?>
                                    </span>
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="card-text">
                                    <strong>Time:</strong> <?php echo date('g:i A', strtotime($appt['start_time'])); ?>
                                    <?php if (!empty($appt['end_time'])): ?>
                                        - <?php echo date('g:i A', strtotime($appt['end_time'])); ?>
                                    <?php endif; ?>
                                </p>
                                
                                <?php if ($user_role !== 'patient'): ?>
                                    <p class="card-text">
                                        <strong>Patient:</strong> <?php echo htmlspecialchars($appt['patient_name']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <p class="card-text">
                                    <strong>Doctor:</strong> <?php echo htmlspecialchars($appt['doctor_name']); ?>
                                </p>
                                
                                <?php if (!empty($appt['notes'])): ?>
                                    <p class="card-text">
                                        <strong>Notes:</strong> <?php echo nl2br(htmlspecialchars($appt['notes'])); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">No appointments found.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
