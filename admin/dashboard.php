<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

// Initialize statistics
$stats = [
    'total_patients' => 0,
    'total_doctors' => 0,
    'today_appointments' => 0,
    'total_bills' => 0,
    'recent_patients' => [],
    'recent_appointments' => []
];

try {
    // Get total patients
    $result = dbQuery("SELECT COUNT(*) as count FROM users WHERE role = 'patient'");
    $stats['total_patients'] = $result[0]['count'] ?? 0;
    
    // Get total doctors
    $result = dbQuery("SELECT COUNT(*) as count FROM users WHERE role = 'doctor'");
    $stats['total_doctors'] = $result[0]['count'] ?? 0;
    
    // Get today's appointments
    $today = date('Y-m-d');
    $result = dbQuery("SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = ?", [$today]);
    $stats['today_appointments'] = $result[0]['count'] ?? 0;
    
    // Get total bills
    $result = dbQuery("SELECT COUNT(*) as count FROM billing");
    $stats['total_bills'] = $result[0]['count'] ?? 0;
    
    // Get recent patients (last 5)
    $stats['recent_patients'] = dbQuery(
        "SELECT u.*, p.blood_type, p.emergency_contact_phone 
         FROM users u 
         INNER JOIN patients p ON u.id = p.user_id 
         WHERE u.role = 'patient' 
         ORDER BY u.created_at DESC 
         LIMIT 5"
    );
    
    // Get recent appointments (today's)
    $stats['recent_appointments'] = dbQuery(
        "SELECT a.*, 
                CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                CONCAT(d.first_name, ' ', d.last_name) as doctor_name
         FROM appointments a
         INNER JOIN users p ON a.patient_id = p.id
         LEFT JOIN users d ON a.doctor_id = d.id
         WHERE DATE(a.appointment_date) = ?
         ORDER BY a.appointment_date ASC",
        [$today]
    );
    
} catch (Exception $e) {
    error_log("Error in dashboard: " . $e->getMessage());
}

$page_title = 'Dashboard';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="main-container">
    <div class="content">
        <div class="page-header">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> 
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e3f2fd;">
                    <i class="fas fa-user-injured" style="color: #1976d2;"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Patients</h3>
                    <div class="stat-number"><?php echo number_format($stats['total_patients']); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> 12% from last month
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e8f5e9;">
                    <i class="fas fa-user-md" style="color: #2e7d32;"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Doctors</h3>
                    <div class="stat-number"><?php echo number_format($stats['total_doctors']); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> 5% from last month
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fff3e0;">
                    <i class="fas fa-calendar-check" style="color: #ef6c00;"></i>
                </div>
                <div class="stat-details">
                    <h3>Today's Appointments</h3>
                    <div class="stat-number"><?php echo number_format($stats['today_appointments']); ?></div>
                    <div class="stat-change negative">
                        <i class="fas fa-arrow-down"></i> 3% from yesterday
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fce4ec;">
                    <i class="fas fa-file-invoice-dollar" style="color: #c2185b;"></i>
                </div>
                <div class="stat-details">
                    <h3>Total Bills</h3>
                    <div class="stat-number"><?php echo number_format($stats['total_bills']); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> 8% from last month
                    </div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-row">
            <!-- Recent Patients -->
            <div class="dashboard-col">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-injured"></i> Recent Patients</h3>
                        <a href="patients.php" class="btn btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($stats['recent_patients'])): ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Contact</th>
                                            <th>Blood Type</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($stats['recent_patients'] as $patient): ?>
                                            <tr>
                                                <td>
                                                    <div class="user-avatar">
                                                        <?php echo strtoupper(substr($patient['first_name'], 0, 1) . substr($patient['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <span><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></span>
                                                </td>
                                                <td>
                                                    <div class="text-muted"><?php echo htmlspecialchars($patient['phone'] ?? 'N/A'); ?></div>
                                                    <div class="text-small"><?php echo htmlspecialchars($patient['email']); ?></div>
                                                </td>
                                                <td><span class="badge"><?php echo htmlspecialchars($patient['blood_type'] ?? 'N/A'); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-user-injured"></i>
                                <p>No patients found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Today's Appointments -->
            <div class="dashboard-col">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-check"></i> Today's Appointments</h3>
                        <a href="../appointments.php" class="btn btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($stats['recent_appointments'])): ?>
                            <div class="timeline">
                                <?php foreach ($stats['recent_appointments'] as $appointment): 
                                    $time = date('h:i A', strtotime($appointment['appointment_date']));
                                    $status = strtolower($appointment['status'] ?? 'scheduled');
                                ?>
                                    <div class="timeline-item">
                                        <div class="timeline-time"><?php echo $time; ?></div>
                                        <div class="timeline-content">
                                            <div class="d-flex justify-content-between">
                                                <h4><?php echo htmlspecialchars($appointment['patient_name']); ?></h4>
                                                <span class="badge badge-<?php echo $status; ?>">
                                                    <?php echo ucfirst($status); ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($appointment['doctor_name'])): ?>
                                                <p class="text-muted">
                                                    <i class="fas fa-user-md"></i> 
                                                    <?php echo htmlspecialchars($appointment['doctor_name']); ?>
                                                </p>
                                            <?php endif; ?>
                                            <?php if (!empty($appointment['notes'])): ?>
                                                <p class="appointment-notes"><?php echo htmlspecialchars($appointment['notes']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-check"></i>
                                <p>No appointments for today</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Dashboard Specific Styles */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: #fff;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        display: flex;
        align-items: center;
        transition: transform 0.3s, box-shadow 0.3s;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        font-size: 24px;
    }
    
    .stat-details {
        flex: 1;
    }
    
    .stat-details h3 {
        margin: 0 0 5px 0;
        color: #6c757d;
        font-size: 14px;
        font-weight: 500;
    }
    
    .stat-number {
        font-size: 24px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 5px;
    }
    
    .stat-change {
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .stat-change.positive {
        color: #2ecc71;
    }
    
    .stat-change.negative {
        color: #e74c3c;
    }
    
    .dashboard-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .dashboard-col {
        flex: 1;
    }
    
    .card {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }
    
    .card-header {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .card-header h3 {
        margin: 0;
        font-size: 16px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-body {
        padding: 20px;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    .data-table th {
        font-weight: 500;
        color: #6c757d;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .data-table tr:last-child td {
        border-bottom: none;
    }
    
    .user-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background-color: #3498db;
        color: white;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 10px;
        font-weight: 500;
    }
    
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
        background-color: #f1f1f1;
        color: #555;
    }
    
    .badge-scheduled { background-color: #e3f2fd; color: #1976d2; }
    .badge-completed { background-color: #e8f5e9; color: #2e7d32; }
    .badge-cancelled { background-color: #ffebee; color: #c62828; }
    
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .timeline:before {
        content: '';
        position: absolute;
        left: 10px;
        top: 0;
        bottom: 0;
        width: 2px;
        background-color: #eee;
    }
    
    .timeline-item {
        position: relative;
        padding-bottom: 20px;
        padding-left: 20px;
    }
    
    .timeline-item:last-child {
        padding-bottom: 0;
    }
    
    .timeline-item:before {
        content: '';
        position: absolute;
        left: -30px;
        top: 5px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background-color: #3498db;
        border: 2px solid #fff;
        z-index: 1;
    }
    
    .timeline-time {
        font-size: 12px;
        color: #95a5a6;
        margin-bottom: 5px;
    }
    
    .timeline-content {
        background: #f9f9f9;
        border-radius: 6px;
        padding: 12px 15px;
    }
    
    .timeline-content h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
        color: #2c3e50;
    }
    
    .appointment-notes {
        margin: 8px 0 0 0;
        padding: 8px 0 0 0;
        border-top: 1px dashed #eee;
        color: #7f8c8d;
        font-size: 13px;
    }
    
    .empty-state {
        text-align: center;
        padding: 30px 0;
        color: #95a5a6;
    }
    
    .empty-state i {
        font-size: 48px;
        margin-bottom: 15px;
        opacity: 0.5;
    }
    
    .empty-state p {
        margin: 0;
        font-size: 14px;
    }
    
    @media (max-width: 1200px) {
        .dashboard-row {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .stat-card {
            flex-direction: column;
            text-align: center;
        }
        
        .stat-icon {
            margin: 0 0 15px 0;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>