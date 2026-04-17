<?php
// Cek session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
?>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
         <img src="uploads/logo/logo.png" alt="CommuterLink Nusantara" class="logo-image">
    </div>
    
    <div class="user-info">
        <div class="user-name">
            <i class="fas fa-user-circle"></i> 
            <?php echo $_SESSION['full_name']; ?>
        </div>
        <div class="user-role">
            <i class="fas fa-crown"></i> Administrator
        </div>
    </div>
    
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="admin.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="admin-items.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin-items.php' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i>
                Daftar Barang
            </a>
        </li>
        <li class="nav-item">
            <a href="admin-claims.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin-claims.php' ? 'active' : ''; ?>">
                <i class="fas fa-hand-paper"></i>
                Pengajuan Klaim
            </a>
        </li>
        <li class="nav-item">
            <a href="admin-users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin-users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                Pengguna
            </a>
        </li>   
        <li class="nav-item">
            <a href="report_admin.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'report_admin.php' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i>
                Laporan User
            </a>
        </li>
        <li class="nav-item">
            <a href="admin-reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin-reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                Laporan & Statistik
            </a>
        </li>
        <li class="nav-item">
            <a href="admin-settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin-settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                Pengaturan
            </a>
        </li>
    </ul>
    
    <a href="logout.php" class="logout-btn">
        <i class="fas fa-sign-out-alt"></i>
        Logout
    </a>
</div>
