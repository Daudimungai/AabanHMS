<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

$page_title = 'Medical Records';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

// Get patients for search
$patients = [];
if (!empty($search)) {
    $search_term = "%$search%";
    $patients = dbQuery(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.gender, u.date_of_birth,
                u.created_at
         FROM users u 
         WHERE u.role = 'patient' AND 
               (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
         ORDER BY u.last_name, u.first_name
         LIMIT 20",
        [$search_term, $search_term, $search_term, $search_term],
        'ssss'
    );
}

// Get specific patient's medical records
$patient_records = [];
$selected_patient = null;
if ($patient_id > 0) {
    $selected_patient = dbQuery(
        "SELECT u.* 
         FROM users u 
         WHERE u.id = ? AND u.role = 'patient'",
        [$patient_id],
        'i'
    );
    
    if (!empty($selected_patient)) {
        $selected_patient = $selected_patient[0];
        
        // Get patient's appointments history
        $patient_records['appointments'] = dbQuery(
            "SELECT a.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name
             FROM appointments a
             LEFT JOIN users d ON a.doctor_id = d.id
             WHERE a.patient_id = ?
             ORDER BY a.appointment_date DESC, a.start_time DESC
             LIMIT 10",
            [$patient_id],
            'i'
        );
        
        // Get patient's billing history
        $patient_records['bills'] = dbQuery(
            "SELECT * FROM billing 
             WHERE patient_id = ?
             ORDER BY created_at DESC
             LIMIT 10",
            [$patient_id],
            'i'
        );
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-container">
    <div class="content">
        <div class="page-header">
            <h1><i class="fas fa-notes-medical"></i> Medical Records</h1>
        </div>
        
        <!-- Search Section -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-search"></i> Search Patient Records</h3>
            </div>
            <div class="card-body">
                <form method="GET" class="search-form">
                    <div class="form-row">
                        <div class="form-col">
                            <input type="text" name="search" placeholder="Search by name or email..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        <div class="form-col">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="medical-records.php" class="btn btn-secondary">Clear</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
                
                <?php if (!empty($patients)): ?>
                    <div class="search-results">
                        <h4>Search Results</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Gender</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($patients as $patient): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                            <td><?php echo ucfirst(htmlspecialchars($patient['gender'])); ?></td>
                                            <td>
                                                <a href="?patient_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> View Records
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php elseif (!empty($search)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No patients found matching your search criteria.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Patient Records Section -->
        <?php if ($selected_patient): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user-injured"></i> Medical Records for <?php echo htmlspecialchars($selected_patient['first_name'] . ' ' . $selected_patient['last_name']); ?></h3>
                </div>
                <div class="card-body">
                    <!-- Patient Information -->
                    <div class="patient-info">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Full Name:</label>
                                <span><?php echo htmlspecialchars($selected_patient['first_name'] . ' ' . $selected_patient['last_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Email:</label>
                                <span><?php echo htmlspecialchars($selected_patient['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Phone:</label>
                                <span><?php echo htmlspecialchars($selected_patient['phone']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Gender:</label>
                                <span><?php echo ucfirst(htmlspecialchars($selected_patient['gender'])); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Date of Birth:</label>
                                <span><?php echo !empty($selected_patient['date_of_birth']) ? date('M d, Y', strtotime($selected_patient['date_of_birth'])) : 'Not recorded'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Registration Date:</label>
                                <span><?php echo date('M d, Y', strtotime($selected_patient['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Appointments -->
                    <div class="records-section">
                        <h4><i class="fas fa-calendar-check"></i> Recent Appointments</h4>
                        <?php if (!empty($patient_records['appointments'])): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Doctor</th>
                                            <th>Status</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($patient_records['appointments'] as $appointment): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></td>
                                                <td><?php echo date('h:i A', strtotime($appointment['start_time'])); ?></td>
                                                <td><?php echo htmlspecialchars($appointment['doctor_name'] ?? 'Not assigned'); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php echo strtolower($appointment['status']); ?>">
                                                        <?php echo ucfirst($appointment['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($appointment['notes'] ?? ''); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No appointment history found.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Recent Bills -->
                    <div class="records-section">
                        <h4><i class="fas fa-file-invoice-dollar"></i> Recent Bills</h4>
                        <?php if (!empty($patient_records['bills'])): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($patient_records['bills'] as $bill): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($bill['created_at'])); ?></td>
                                                <td>KES <?php echo number_format($bill['amount'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($bill['description']); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php echo strtolower($bill['payment_status']); ?>">
                                                        <?php echo ucfirst($bill['payment_status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No billing history found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.search-form {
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

.search-results {
    margin-top: 20px;
}

.patient-info {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-item label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 5px;
}

.info-item span {
    color: #212529;
}

.records-section {
    margin-top: 30px;
}

.records-section h4 {
    margin-bottom: 15px;
    color: #495057;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 10px;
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
.badge-paid { background-color: #d4edda; color: #155724; }
.badge-pending { background-color: #fff3cd; color: #856404; }
.badge-unpaid { background-color: #f8d7da; color: #721c24; }

.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
}

.table-responsive {
    overflow-x: auto;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?> 