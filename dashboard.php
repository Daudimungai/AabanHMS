<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config/database.php";

// Get counts for dashboard
$stats = [
    'patients' => 0,
    'doctors' => 0,
    'appointments' => 0,
    'revenue' => 0
];

// Get total patients
$sql = "SELECT COUNT(*) as count FROM patients";
$result = mysqli_query($conn, $sql);
if($row = mysqli_fetch_assoc($result)) {
    $stats['patients'] = $row['count'];
}

// Get total doctors
$sql = "SELECT COUNT(*) as count FROM doctors WHERE status = 'active'";
$result = mysqli_query($conn, $sql);
if($row = mysqli_fetch_assoc($result)) {
    $stats['doctors'] = $row['count'];
}

// Get today's appointments
$sql = "SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = CURDATE()";
$result = mysqli_query($conn, $sql);
if($row = mysqli_fetch_assoc($result)) {
    $stats['appointments'] = $row['count'];
}

// Get monthly revenue
$sql = "SELECT COALESCE(SUM(total_amount), 0) as total FROM billing 
        WHERE payment_status = 'paid' AND MONTH(payment_date) = MONTH(CURRENT_DATE())";
$result = mysqli_query($conn, $sql);
if($row = mysqli_fetch_assoc($result)) {
    $stats['revenue'] = number_format($row['total'], 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Aaban HMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1e40af;
            --primary-light: #3b82f6;
            --text: #1f2937;
            --text-light: #6b7280;
            --bg: #f9fafb;
            --card-bg: #ffffff;
            --border: #e5e7eb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 260px;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            color: var(--primary);
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-header span {
            color: var(--primary-light);
        }
        
        .nav-menu {
            padding: 0 10px;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: var(--text-light);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-light);
            color: white;
        }
        
        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
            background-color: var(--bg);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text);
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            cursor: pointer;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--card-bg);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .stat-card.patients { border-color: #10b981; }
        .stat-card.doctors { border-color: #3b82f6; }
        .stat-card.appointments { border-color: #f59e0b; }
        .stat-card.revenue { border-color: #8b5cf6; }
        
        .stat-card h3 {
            color: var(--text-light);
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-card .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .stat-card .number i {
            font-size: 1.5rem;
            opacity: 0.2;
        }
        
        .recent-activity {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            margin-top: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 500;
            margin-bottom: 4px;
        }
        
        .activity-time {
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-success {
            background-color: #d1fae5;
            color: #047857;
        }
        
        .badge-warning {
            background-color: #fef3c7;
            color: #b45309;
        }
        
        .badge-info {
            background-color: #dbeafe;
            color: #1e40af;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Aaban <span>HMS</span></h2>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-item">
                    <a href="/dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/patients.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'patients.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-injured"></i>
                        <span>Patients</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/doctors.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'doctors.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-md"></i>
                        <span>Doctors</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/appointments.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'appointments.php' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Appointments</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/billing.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'billing.php' ? 'active' : ''; ?>">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Billing</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/medical-records.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'medical-records.php' ? 'active' : ''; ?>">
                        <i class="fas fa-notes-medical"></i>
                        <span>Medical Records</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Reports</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <div class="page-title">
                    <h1>Dashboard</h1>
                </div>
                <div class="user-menu">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card patients">
                    <h3>Total Patients</h3>
                    <div class="number">
                        <?php echo $stats['patients']; ?>
                        <i class="fas fa-user-injured"></i>
                    </div>
                </div>
                
                <div class="stat-card doctors">
                    <h3>Active Doctors</h3>
                    <div class="number">
                        <?php echo $stats['doctors']; ?>
                        <i class="fas fa-user-md"></i>
                    </div>
                </div>
                
                <div class="stat-card appointments">
                    <h3>Today's Appointments</h3>
                    <div class="number">
                        <?php echo $stats['appointments']; ?>
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                
                <div class="stat-card revenue">
                    <h3>Monthly Revenue</h3>
                    <div class="number">
                        $<?php echo $stats['revenue']; ?>
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="recent-activity">
                <div class="section-header">
                    <h2>Recent Activity</h2>
                    <a href="#" class="btn btn-primary">View All</a>
                </div>
                
                <ul class="activity-list">
                    <li class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-title">New patient registered</div>
                            <div class="activity-time">2 minutes ago</div>
                        </div>
                        <span class="badge badge-success">New</span>
                    </li>
                    <li class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-title">Appointment scheduled with Dr. Smith</div>
                            <div class="activity-time">Today, 10:30 AM</div>
                        </div>
                        <span class="badge badge-warning">Pending</span>
                    </li>
                    <li class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-file-invoice-dollar"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-title">Payment received from John Doe</div>
                            <div class="activity-time">Today, 09:15 AM</div>
                        </div>
                        <span class="badge badge-success">Paid</span>
                    </li>
                    <li class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-title">New doctor joined - Dr. Johnson</div>
                            <div class="activity-time">Yesterday, 4:30 PM</div>
                        </div>
                        <span class="badge badge-info">Info</span>
                    </li>
                </ul>
            </div>
        </main>
    </div>

    <script>
        // Add active class to current nav item
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop() || 'dashboard.php';
            const navLinks = document.querySelectorAll('.nav-link');
            
            navLinks.forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>