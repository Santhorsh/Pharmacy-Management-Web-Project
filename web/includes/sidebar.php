<?php
// You can define $currentPage in each main page (e.g., index.php, admin_login.php)
// Example: $currentPage = "home"; // for index.php
// Example: $currentPage = "admin"; // for admin_login.php
// If not set, default to empty to avoid issues
if (!isset($currentPage)) {
    $currentPage = '';
}
?>
<div class="sidebar">
    <div class="logo">
        <h1>Admin<span>Panel</span></h1>
    </div>
    <div class="nav-menu">
        <div class="menu-heading">Main</div>
        <a href="index.php" class="nav-item <?php echo ($currentPage == 'home') ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Home</span>
        </a>
        <a href="admin_login.php" class="nav-item <?php echo ($currentPage == 'admin') ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Admin</span>
        </a>
        <a href="patient_login.php" class="nav-item <?php echo ($currentPage == 'patient') ? 'active' : ''; ?>">
            <i class="fas fa-procedures"></i>
            <span>Patient</span>
        </a>
        <a href="doctor_login.php" class="nav-item <?php echo ($currentPage == 'doctor') ? 'active' : ''; ?>">
            <i class="fas fa-user-md"></i>
            <span>Doctor</span>
        </a>
        <a href="pharmacist_login.php" class="nav-item <?php echo ($currentPage == 'pharmacist') ? 'active' : ''; ?>">
            <i class="fas fa-capsules"></i>
            <span>Pharmacist</span>
        </a>
    </div>
</div>