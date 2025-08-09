<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

$page_title = 'Reports';

// Get date range for filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get statistics
$stats = [
    'total_patients' => 0,
    'total_doctors' => 0,
    'appointments' => 0,
    'completed_appointments' => 0,
    'total_revenue' => 0,
    'pending_payments' => 0
];

// Initialize other variables
$monthly_appointments = [];
$top_doctors = [];
$recent_appointments = [];

try {
    // Total patients
    $result = dbQuery("SELECT COUNT(*) as count FROM users WHERE role = 'patient'");
    $stats['total_patients'] = $result[0]['count'] ?? 0;
    
    // Total doctors
    $result = dbQuery("SELECT COUNT(*) as count FROM users WHERE role = 'doctor'");
    $stats['total_doctors'] = $result[0]['count'] ?? 0;
    
    // Appointments in date range
    $result = dbQuery(
        "SELECT COUNT(*) as count FROM appointments WHERE appointment_date BETWEEN ? AND ?",
        [$start_date, $end_date]
    );
    $stats['appointments'] = $result[0]['count'] ?? 0;
    
    // Completed appointments
    $result = dbQuery(
        "SELECT COUNT(*) as count FROM appointments WHERE appointment_date BETWEEN ? AND ? AND status = 'completed'",
        [$start_date, $end_date]
    );
    $stats['completed_appointments'] = $result[0]['count'] ?? 0;
    
    // Total revenue
    $result = dbQuery(
        "SELECT SUM(amount) as total FROM billing WHERE created_at BETWEEN ? AND ? AND payment_status = 'paid'",
        [$start_date, $end_date]
    );
    $stats['total_revenue'] = $result[0]['total'] ?? 0;
    
    // Pending payments
    $result = dbQuery(
        "SELECT SUM(amount) as total FROM billing WHERE created_at BETWEEN ? AND ? AND payment_status = 'pending'",
        [$start_date, $end_date]
    );
    $stats['pending_payments'] = $result[0]['total'] ?? 0;
    
    // Monthly appointments trend
    $monthly_appointments = dbQuery(
        "SELECT DATE_FORMAT(appointment_date, '%Y-%m') as month, COUNT(*) as count
         FROM appointments 
         WHERE appointment_date BETWEEN ? AND ?
         GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
         ORDER BY month",
        [$start_date, $end_date]
    );
    
    // Top doctors by appointments
    $top_doctors = dbQuery(
        "SELECT CONCAT(d.first_name, ' ', d.last_name) as doctor_name, COUNT(a.id) as appointment_count
         FROM appointments a
         JOIN users d ON a.doctor_id = d.id
         WHERE a.appointment_date BETWEEN ? AND ?
         GROUP BY a.doctor_id
         ORDER BY appointment_count DESC
         LIMIT 5",
        [$start_date, $end_date]
    );
    
    // Recent appointments
    $recent_appointments = dbQuery(
        "SELECT a.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                CONCAT(d.first_name, ' ', d.last_name) as doctor_name
         FROM appointments a
         JOIN users p ON a.patient_id = p.id
         LEFT JOIN users d ON a.doctor_id = d.id
         WHERE a.appointment_date BETWEEN ? AND ?
         ORDER BY a.appointment_date DESC, a.start_time DESC
         LIMIT 10",
        [$start_date, $end_date]
    );
    
} catch (Exception $e) {
    error_log("Error in reports: " . $e->getMessage());
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-container">
    <div class="content">
        <div class="page-header">
            <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
        </div>
        
        <!-- Date Range Filter -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calendar"></i> Date Range Filter</h3>
            </div>
            <div class="card-body">
                <form method="GET" class="date-filter-form">
                    <div class="form-row">
                        <div class="form-col">
                            <label for="start_date">Start Date:</label>
                            <input type="date" id="start_date" name="start_date" 
                                   value="<?php echo htmlspecialchars($start_date); ?>" class="form-control">
                        </div>
                        <div class="form-col">
                            <label for="end_date">End Date:</label>
                            <input type="date" id="end_date" name="end_date" 
                                   value="<?php echo htmlspecialchars($end_date); ?>" class="form-control">
                        </div>
                        <div class="form-col">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Apply Filter
                            </button>
                            <a href="reports.php" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Key Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e3f2fd;">
                    <i class="fas fa-user-injured" style="color: #1976d2;"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Patients</h3>
                    <div class="stat-number"><?php echo number_format($stats['total_patients']); ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e8f5e9;">
                    <i class="fas fa-user-md" style="color: #2e7d32;"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Doctors</h3>
                    <div class="stat-number"><?php echo number_format($stats['total_doctors']); ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fff3e0;">
                    <i class="fas fa-calendar-check" style="color: #ef6c00;"></i>
                </div>
                <div class="stat-details">
                    <h3>Appointments</h3>
                    <div class="stat-number"><?php echo number_format($stats['appointments']); ?></div>
                    <div class="stat-subtitle"><?php echo number_format($stats['completed_appointments']); ?> completed</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fce4ec;">
                    <i class="fas fa-money-bill-wave" style="color: #c2185b;"></i>
                </div>
                <div class="stat-details">
                    <h3>Revenue</h3>
                    <div class="stat-number">KES <?php echo number_format($stats['total_revenue'], 2); ?></div>
                    <div class="stat-subtitle">KES <?php echo number_format($stats['pending_payments'], 2); ?> pending</div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Detailed Reports -->
        <div class="reports-row">
            <!-- Top Doctors -->
            <div class="report-card">
                <div class="card-header">
                    <h3><i class="fas fa-user-md"></i> Top Doctors by Appointments</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($top_doctors)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Doctor</th>
                                        <th>Appointments</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_appointments = array_sum(array_column($top_doctors, 'appointment_count'));
                                    foreach ($top_doctors as $doctor): 
                                        $percentage = $total_appointments > 0 ? ($doctor['appointment_count'] / $total_appointments) * 100 : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($doctor['doctor_name']); ?></td>
                                            <td><?php echo $doctor['appointment_count']; ?></td>
                                            <td>
                                                <div class="progress-bar">
                                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                                </div>
                                                <span class="percentage"><?php echo number_format($percentage, 1); ?>%</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No appointment data available for the selected period.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Appointments -->
            <div class="report-card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-check"></i> Recent Appointments</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_appointments)): ?>
                        <div class="appointments-list">
                            <?php foreach ($recent_appointments as $appointment): ?>
                                <div class="appointment-item">
                                    <div class="appointment-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?>
                                    </div>
                                    <div class="appointment-details">
                                        <div class="patient-name">
                                            <i class="fas fa-user-injured"></i>
                                            <?php echo htmlspecialchars($appointment['patient_name']); ?>
                                        </div>
                                        <?php if (!empty($appointment['doctor_name'])): ?>
                                            <div class="doctor-name">
                                                <i class="fas fa-user-md"></i>
                                                <?php echo htmlspecialchars($appointment['doctor_name']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="appointment-time">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('h:i A', strtotime($appointment['start_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="appointment-status">
                                        <span class="badge badge-<?php echo strtolower($appointment['status']); ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No recent appointments found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Export Options -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-download"></i> Export Reports</h3>
            </div>
            <div class="card-body">
                <div class="export-options">
                    <a href="export_appointments.php?start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-file-excel"></i> Export Appointments
                    </a>
                    <a href="export_billing.php?start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>" 
                       class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Billing
                    </a>
                    <a href="export_patients.php" class="btn btn-info">
                        <i class="fas fa-file-excel"></i> Export Patients
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.date-filter-form {
    margin-bottom: 20px;
}

.form-row {
    display: flex;
    gap: 15px;
    align-items: end;
}

.form-col {
    flex: 1;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.stat-details h3 {
    margin: 0 0 5px 0;
    font-size: 14px;
    color: #6c757d;
}

.stat-number {
    font-size: 24px;
    font-weight: 600;
    color: #2c3e50;
}

.stat-subtitle {
    font-size: 12px;
    color: #6c757d;
    margin-top: 2px;
}

.reports-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.report-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.card-header {
    background: #f8f9fa;
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
}

.card-header h3 {
    margin: 0;
    font-size: 16px;
    color: #495057;
}

.card-body {
    padding: 20px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background-color: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 5px;
}

.progress-fill {
    height: 100%;
    background-color: #007bff;
    transition: width 0.3s ease;
}

.percentage {
    font-size: 12px;
    color: #6c757d;
}

.appointments-list {
    max-height: 400px;
    overflow-y: auto;
}

.appointment-item {
    display: flex;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.appointment-item:last-child {
    border-bottom: none;
}

.appointment-date {
    width: 100px;
    font-size: 12px;
    color: #6c757d;
}

.appointment-details {
    flex: 1;
    margin: 0 15px;
}

.patient-name, .doctor-name, .appointment-time {
    font-size: 14px;
    margin-bottom: 2px;
}

.patient-name {
    font-weight: 600;
    color: #2c3e50;
}

.doctor-name {
    color: #495057;
}

.appointment-time {
    color: #6c757d;
}

.appointment-status {
    margin-left: auto;
}

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.badge-scheduled { background-color: #fff3cd; color: #856404; }
.badge-completed { background-color: #d4edda; color: #155724; }
.badge-cancelled { background-color: #f8d7da; color: #721c24; }

.export-options {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
    }
    
    .reports-row {
        grid-template-columns: 1fr;
    }
    
    .export-options {
        flex-direction: column;
    }
}
</style>

<?php include 'includes/footer.php'; ?> 