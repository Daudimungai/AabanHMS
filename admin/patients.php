<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

// Include database functions
require_once 'includes/db_functions.php';

// Initialize variables
$patients = [];
$total_records = 0;
$total_pages = 1;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle search
if (!empty($search)) {
    $search_term = "%$search%";
    $where_clause = "WHERE u.role = 'patient' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    
    // Get total records for pagination with search
    $count_sql = "SELECT COUNT(*) as count FROM users u INNER JOIN patients p ON u.id = p.user_id $where_clause";
    $result = dbQuery($count_sql, [$search_term, $search_term, $search_term, $search_term], 'ssss');
    $total_records = $result[0]['count'] ?? 0;
    
    // Get patients with search and pagination
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.gender, u.date_of_birth, 
                   p.blood_type, p.height, p.weight, p.blood_pressure, p.allergies, p.medical_history,
                   p.insurance_provider, p.insurance_policy_number, p.emergency_contact_name,
                   p.emergency_contact_phone, p.emergency_contact_relation, p.created_at
            FROM users u 
            INNER JOIN patients p ON u.id = p.user_id 
            $where_clause 
            ORDER BY p.created_at DESC 
            LIMIT ? OFFSET ?";
    $params = array_merge([$search_term, $search_term, $search_term, $search_term], [$records_per_page, $offset]);
    $patients = dbQuery($sql, $params, 'ssssii');
} else {
    // Get total records for pagination without search
    $result = dbQuery("SELECT COUNT(*) as count FROM users u INNER JOIN patients p ON u.id = p.user_id WHERE u.role = 'patient'");
    $total_records = $result[0]['count'] ?? 0;
    
    // Get patients with pagination only
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.gender, u.date_of_birth, 
                   p.blood_type, p.height, p.weight, p.blood_pressure, p.allergies, p.medical_history,
                   p.insurance_provider, p.insurance_policy_number, p.emergency_contact_name,
                   p.emergency_contact_phone, p.emergency_contact_relation, p.created_at
            FROM users u 
            INNER JOIN patients p ON u.id = p.user_id 
            WHERE u.role = 'patient'
            ORDER BY p.created_at DESC 
            LIMIT ? OFFSET ?";
    $patients = dbQuery($sql, [$records_per_page, $offset], 'ii');
}

// Calculate total pages
$total_pages = max(1, ceil($total_records / $records_per_page));
$page = max(1, min($page, $total_pages));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients Management - Aadan Hospital Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .patients-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .patients-table th, .patients-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        .patients-table th {
            background-color: #219150;
            color: white;
            font-weight: 500;
        }
        .patients-table tr:hover {
            background-color: #f9f9f9;
        }
        .action-buttons a {
            display: inline-block;
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 4px;
            text-decoration: none;
            color: white;
            font-size: 12px;
        }
        .view-btn { background-color: #17a2b8; }
        .edit-btn { background-color: #ffc107; }
        .delete-btn { background-color: #dc3545; }
        .search-container {
            margin: 20px 0;
            display: flex;
            gap: 10px;
        }
        .search-container input[type="text"] {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 300px;
            max-width: 100%;
        }
        .search-container button {
            padding: 8px 15px;
            background-color: #219150;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 5px;
        }
        .pagination a, .pagination span {
            display: inline-block;
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #219150;
            border-radius: 4px;
        }
        .pagination a:hover {
            background-color: #f0f0f0;
        }
        .pagination .current {
            background-color: #219150;
            color: white;
            border-color: #219150;
        }
        .add-patient-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 15px;
            background-color: #219150;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-left: 15px;
        }
        .add-patient-btn:hover {
            background-color: #1a7a3d;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h2>Hospital MS</h2>
            <nav>
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="patients.php" class="active"><i class="fas fa-user-injured"></i> Patients</a></li>
                    <li><a href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                    <li><a href="../appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                    <li><a href="../billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                    <li><a href="medical-records.php"><i class="fas fa-notes-medical"></i> Medical Records</a></li>
                    <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                    <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                    <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>

        <div class="main-content">
            <div class="top-bar">
                <div class="welcome-message">
                    Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>
                </div>
            </div>

            <div class="content">
                <div class="page-header">
                    <h1>Patients Management</h1>
                    <a href="add_patient.php" class="add-patient-btn">
                        <i class="fas fa-plus"></i> Add New Patient
                    </a>
                </div>

                <!-- Search Form -->
                <div class="search-container">
                    <form action="" method="get">
                        <input type="text" name="search" placeholder="Search patients..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit"><i class="fas fa-search"></i> Search</button>
                        <?php if (!empty($search)): ?>
                            <a href="patients.php" class="btn btn-secondary" style="margin-left: 10px;">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (!empty($patients)): ?>
                    <div class="table-responsive">
                        <table class="patients-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Gender</th>
                                    <th>Date of Birth</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td>#<?php echo htmlspecialchars($patient['id']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                        <td><?php echo ucfirst(htmlspecialchars($patient['gender'])); ?></td>
                                        <td><?php echo !empty($patient['date_of_birth']) ? date('M d, Y', strtotime($patient['date_of_birth'])) : 'N/A'; ?></td>
                                        <td class="action-buttons">
                                            <a href="view_patient.php?id=<?php echo $patient['id']; ?>" class="view-btn" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_patient.php?id=<?php echo $patient['id']; ?>" class="edit-btn" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete_patient.php?id=<?php echo $patient['id']; ?>" class="delete-btn" 
                                               title="Delete" onclick="return confirm('Are you sure you want to delete this patient?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=1&search=<?php echo urlencode($search); ?>">First</a>
                                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            <?php endif; ?>
                            
                            <?php 
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                                <?php if ($i == $page): ?>
                                    <span class="current"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                                <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>">Last</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="no-records">
                        <p>No patients found. <?php echo !empty($search) ? 'Try a different search term.' : 'Add a new patient to get started.'; ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Add any JavaScript functionality here
        document.addEventListener('DOMContentLoaded', function() {
            // You can add any client-side interactivity here
        });
    </script>
</body>
</html>