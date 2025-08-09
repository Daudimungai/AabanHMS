<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

$page_title = "Reports";
include 'includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Reports Dashboard</h2>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="report-card">
                            <i class="fas fa-calendar-alt"></i>
                            <h3>Appointments</h3>
                            <p>View and manage appointment reports</p>
                            <a href="#" class="btn btn-primary">View Report</a>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="report-card">
                            <i class="fas fa-file-invoice-dollar"></i>
                            <h3>Billing</h3>
                            <p>Financial reports and revenue analysis</p>
                            <a href="#" class="btn btn-primary">View Report</a>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="report-card">
                            <i class="fas fa-user-md"></i>
                            <h3>Doctor Performance</h3>
                            <p>Doctor-wise patient statistics</p>
                            <a href="#" class="btn btn-primary">View Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.report-card {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    text-align: center;
    height: 100%;
    transition: transform 0.3s ease;
}
.report-card:hover {
    transform: translateY(-5px);
}
.report-card i {
    font-size: 2.5rem;
    color: #219150;
    margin-bottom: 15px;
}
.report-card h3 {
    color: #333;
    margin-bottom: 10px;
}
.report-card p {
    color: #666;
    margin-bottom: 15px;
}
</style>

<?php include 'includes/footer.php'; ?>
