<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

$page_title = "Settings";
include 'includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row">
            <div class="col-md-3">
                <div class="settings-sidebar">
                    <div class="settings-header">
                        <h3>Settings</h3>
                    </div>
                    <ul class="nav flex-column settings-menu">
                        <li class="nav-item">
                            <a class="nav-link active" href="#profile" data-bs-toggle="tab">
                                <i class="fas fa-user"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#security" data-bs-toggle="tab">
                                <i class="fas fa-lock"></i> Security
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#notifications" data-bs-toggle="tab">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#system" data-bs-toggle="tab">
                                <i class="fas fa-cog"></i> System Settings
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-body">
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="profile">
                                <h4>Profile Settings</h4>
                                <form>
                                    <div class="mb-3">
                                        <label for="fullName" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="fullName" value="<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email address</label>
                                        <input type="email" class="form-control" id="email" value="user@example.com">
                                    </div>
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" value="+254 700 000000">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Profile</button>
                                </form>
                            </div>
                            <div class="tab-pane fade" id="security">
                                <h4>Security Settings</h4>
                                <form>
                                    <div class="mb-3">
                                        <label for="currentPassword" class="form-label">Current Password</label>
                                        <input type="password" class="form-control" id="currentPassword">
                                    </div>
                                    <div class="mb-3">
                                        <label for="newPassword" class="form-label">New Password</label>
                                        <input type="password" class="form-control" id="newPassword">
                                    </div>
                                    <div class="mb-3">
                                        <label for="confirmPassword" class="form-label">Confirm New Password</label>
                                        <input type="password" class="form-control" id="confirmPassword">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Change Password</button>
                                </form>
                            </div>
                            <div class="tab-pane fade" id="notifications">
                                <h4>Notification Preferences</h4>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                    <label class="form-check-label" for="emailNotifications">Email Notifications</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="smsNotifications">
                                    <label class="form-check-label" for="smsNotifications">SMS Notifications</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="appointmentReminders" checked>
                                    <label class="form-check-label" for="appointmentReminders">Appointment Reminders</label>
                                </div>
                                <button type="button" class="btn btn-primary">Save Preferences</button>
                            </div>
                            <div class="tab-pane fade" id="system">
                                <h4>System Settings</h4>
                                <form>
                                    <div class="mb-3">
                                        <label for="timezone" class="form-label">Time Zone</label>
                                        <select class="form-select" id="timezone">
                                            <option value="Africa/Nairobi" selected>Nairobi, Kenya (EAT)</option>
                                            <option value="UTC">UTC</option>
                                            <!-- Add more timezones as needed -->
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="language" class="form-label">Language</label>
                                        <select class="form-select" id="language">
                                            <option value="en" selected>English</option>
                                            <option value="sw">Kiswahili</option>
                                        </select>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="maintenanceMode">
                                        <label class="form-check-label" for="maintenanceMode">Maintenance Mode</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Save System Settings</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.settings-sidebar {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-bottom: 20px;
}
.settings-header {
    padding: 15px 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #eee;
}
.settings-header h3 {
    margin: 0;
    font-size: 1.1rem;
    color: #333;
}
.settings-menu {
    padding: 10px 0;
}
.settings-menu .nav-link {
    padding: 12px 20px;
    color: #555;
    border-left: 3px solid transparent;
    transition: all 0.3s;
}
.settings-menu .nav-link:hover,
.settings-menu .nav-link.active {
    background: #f8f9fa;
    color: #219150;
    border-left-color: #219150;
}
.settings-menu .nav-link i {
    width: 20px;
    margin-right: 10px;
    text-align: center;
}
.tab-content {
    padding: 20px 0;
}
</style>

<script>
// Initialize Bootstrap tabs
var triggerTabList = [].slice.call(document.querySelectorAll('a[data-bs-toggle="tab"]'));
triggerTabList.forEach(function (triggerEl) {
    var tabTrigger = new bootstrap.Tab(triggerEl);
    triggerEl.addEventListener('click', function (event) {
        event.preventDefault();
        tabTrigger.show();
    });
});
</script>

<?php include 'includes/footer.php'; ?>
