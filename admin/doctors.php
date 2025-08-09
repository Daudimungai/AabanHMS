<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: ../login.php");
    exit;
}

require_once 'includes/db_functions.php';

$page_title = 'Manage Doctors';
$success_message = '';
$error_message = '';

// Handle doctor deletion
if (isset($_POST['delete_doctor'])) {
    $doctor_id = $_POST['doctor_id'] ?? 0;
    
    try {
        // Begin transaction
        dbQuery("START TRANSACTION");
        
        // First, get the user_id before deleting
        $user = dbQuery(
            "SELECT user_id FROM doctors WHERE id = ? LIMIT 1",
            [$doctor_id],
            'i' // integer parameter
        );
        
        if (empty($user)) {
            throw new Exception("Doctor not found");
        }
        
        $user_id = $user[0]['user_id'];
        
        // Delete from doctors table
        dbQuery(
            "DELETE FROM doctors WHERE id = ?", 
            [$doctor_id],
            'i' // integer parameter
        );
        
        // Update users table to remove doctor role
        dbQuery(
            "UPDATE users SET role = 'patient' WHERE id = ?", 
            [$user_id],
            'i' // integer parameter
        );
        
        // Commit transaction
        dbQuery("COMMIT");
        
        $success_message = "Doctor deleted successfully.";
    } catch (Exception $e) {
        // Rollback transaction on error
        dbQuery("ROLLBACK");
        $error_message = "Error deleting doctor: " . $e->getMessage();
    }
}

// Fetch all doctors with their information from both users and doctors tables
try {
    $doctors = dbQuery(
        "SELECT 
            d.id, 
            d.specialization,
            d.license_number,
            d.consultation_fee,
            d.experience_years,
            d.is_available,
            d.created_at,
            u.first_name,
            u.last_name,
            u.email,
            u.phone,
            u.is_active,
            CONCAT(u.first_name, ' ', u.last_name) as full_name
         FROM doctors d
         JOIN users u ON d.user_id = u.id
         ORDER BY u.last_name, u.first_name"
    );
} catch (Exception $e) {
    $error_message = "Error fetching doctors: " . $e->getMessage();
    $doctors = [];
}
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="main-container">
    <div class="content">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-user-md"></i> Manage Doctors</h1>
                <p class="page-description">View and manage all doctors in the system</p>
            </div>
            <a href="add_doctor.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Doctor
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
        
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> All Doctors</h3>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search doctors...">
                    <i class="fas fa-search"></i>
                </div>
            </div>
            
            <div class="card-body">
                <?php if (empty($doctors)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-md"></i>
                        <p>No doctors found</p>
                        <a href="add_doctor.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Your First Doctor
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="thead-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Specialization</th>
                                    <th>Qualification</th>
                                    <th>Experience</th>
                                    <th>Fee</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $statusBadges = [
                                    'active' => 'success',
                                    'on_leave' => 'warning',
                                    'inactive' => 'secondary'
                                ];
                                
                                $statusLabels = [
                                    'active' => 'Active',
                                    'on_leave' => 'On Leave',
                                    'inactive' => 'Inactive'
                                ];
                                
                                foreach ($doctors as $doctor): 
                                    $status = $doctor['status'] ?? 'inactive';
                                    $badgeClass = $statusBadges[$status] ?? 'secondary';
                                    $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($doctor['id']); ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle bg-primary text-white mr-2">
                                                <?php echo strtoupper(substr($doctor['first_name'] ?? '', 0, 1) . substr($doctor['last_name'] ?? '', 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="font-weight-bold"><?php echo htmlspecialchars($doctor['full_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($doctor['email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($doctor['specialization'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($doctor['qualification'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(($doctor['experience_years'] ?? 0) . ' yrs'); ?></td>
                                    <td>$<?php echo number_format($doctor['consultation_fee'] ?? 0, 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $badgeClass; ?>">
                                            <?php echo $statusLabel; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="view_doctor.php?id=<?php echo $doctor['id']; ?>" 
                                               class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_doctor.php?id=<?php echo $doctor['id']; ?>" 
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger delete-doctor" 
                                                    data-id="<?php echo $doctor['id']; ?>" 
                                                    data-name="<?php echo htmlspecialchars($doctor['full_name']); ?>"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Handle delete button click with confirmation
        $(document).on('click', '.delete-doctor', function() {
            var doctorId = $(this).data('id');
            var doctorName = $(this).data('name');
            
            Swal.fire({
                title: 'Delete Doctor?',
                html: `Are you sure you want to delete <strong>${doctorName}</strong>?<br>This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'delete_doctor.php?id=' + doctorId;
                }
            });
        });
        
        // Initialize DataTable
        if ($.fn.DataTable.isDataTable('table')) {
            $('table').DataTable().destroy();
        }
        
        $('table').DataTable({
            responsive: true,
            order: [[1, 'asc']], // Sort by name by default
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search doctors...",
                lengthMenu: "Show _MENU_ entries per page",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "No entries found",
                infoFiltered: "(filtered from _MAX_ total entries)",
                zeroRecords: "No matching records found"
            },
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            initComplete: function() {
                // Add custom search box
                $('.dataTables_filter').addClass('search-box');
            }
        });
    });
</script>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding: 15px;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }
    
    .page-header h1 {
        margin: 0;
        color: #2c3e50;
        font-size: 24px;
        font-weight: 600;
    }
    
    .page-description {
        color: #6c757d;
        margin: 5px 0 0 0;
        font-size: 14px;
    }
    
    .search-box {
        position: relative;
        width: 250px;
    }
    
    .search-box input {
        width: 100%;
        padding: 8px 12px 8px 35px;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 14px;
        transition: all 0.3s;
    }
    
    .search-box input:focus {
        border-color: #3498db;
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        outline: none;
    }
    
    .search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #95a5a6;
        font-size: 14px;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .data-table th {
        font-weight: 600;
        color: #6c757d;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background-color: #f8f9fa;
    }
    
    .data-table tr:hover {
        background-color: #f8f9fa;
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
        font-size: 12px;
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
    
    .badge-success {
        background-color: #e8f5e9;
        color: #2e7d32;
    }
    
    .badge-secondary {
        background-color: #f5f5f5;
        color: #6c757d;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
    }
    
    .btn-icon {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border-radius: 6px;
    }
    
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #95a5a6;
    }
    
    .empty-state i {
        font-size: 48px;
        margin-bottom: 15px;
        opacity: 0.5;
    }
    
    .empty-state p {
        margin: 0 0 20px 0;
        font-size: 16px;
    }
    
    @media (max-width: 992px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }
        
        .search-box {
            width: 100%;
        }
        
        .data-table {
            display: block;
            overflow-x: auto;
            white-space: nowrap;
        }
    }
    
    @media (max-width: 768px) {
        .action-buttons {
            flex-direction: column;
            gap: 5px;
        }
        
        .btn-icon {
            width: 28px;
            height: 28px;
            font-size: 12px;
        }
    }
</style>

<script>
    // Simple search functionality
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('.data-table tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
