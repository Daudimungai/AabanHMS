<div class="sidebar">
    <div class="logo">
        <h2>AabanHMS</h2>
    </div>
    <nav>
        <ul>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : ''; ?>">
                <a href="appointments.php">
                    <i class="fas fa-calendar-check"></i>
                    <span>My Appointments</span>
                </a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'medical-records.php' ? 'active' : ''; ?>">
                <a href="medical-records.php">
                    <i class="fas fa-notes-medical"></i>
                    <span>Medical Records</span>
                </a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'billing.php' ? 'active' : ''; ?>">
                <a href="billing.php">
                    <i class="fas fa-file-invoice"></i>
                    <span>Billing</span>
                </a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                <a href="profile.php">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>
            </li>
        </ul>
    </nav>
    <div class="user-panel">
        <div class="user-info">
            <div class="user-name"><?php echo htmlspecialchars(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')); ?></div>
            <div class="user-role"><?php echo ucfirst($_SESSION['role'] ?? 'user'); ?></div>
        </div>
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<style>
.sidebar {
    width: 250px;
    background: #2c3e50;
    color: #fff;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
    transition: all 0.3s;
    z-index: 1000;
}

.sidebar .logo {
    padding: 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar .logo h2 {
    color: #fff;
    margin: 0;
    font-size: 20px;
}

.sidebar nav ul {
    list-style: none;
    padding: 0;
    margin: 20px 0;
}

.sidebar nav ul li a {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: #ecf0f1;
    text-decoration: none;
    transition: all 0.3s;
}

.sidebar nav ul li a i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
}

.sidebar nav ul li a:hover,
.sidebar nav ul li.active a {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}

.sidebar .user-panel {
    position: absolute;
    bottom: 0;
    width: 100%;
    padding: 15px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar .user-info {
    margin-bottom: 10px;
    text-align: center;
}

.sidebar .user-name {
    font-weight: 600;
    margin-bottom: 5px;
}

.sidebar .user-role {
    font-size: 12px;
    color: #95a5a6;
}

.sidebar .logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px 15px;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    transition: background 0.3s;
}

.sidebar .logout-btn:hover {
    background: #c0392b;
}

.sidebar .logout-btn i {
    margin-right: 5px;
}
</style>
