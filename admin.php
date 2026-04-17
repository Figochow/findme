<?php
session_start();

// Cek apakah user sudah login dan role-nya admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

// ========== AMBIL DATA STATISTIK ==========
$stats = [];

// Total barang
$total_items = $db->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
$stats['total_items'] = $total_items;

// Barang tersedia
$available_items = $db->query("SELECT COUNT(*) as total FROM items WHERE status = 'available'")->fetch_assoc()['total'];
$stats['available_items'] = $available_items;

// Barang diklaim
$claimed_items = $db->query("SELECT COUNT(*) as total FROM items WHERE status = 'claimed'")->fetch_assoc()['total'];
$stats['claimed_items'] = $claimed_items;

// Total klaim
$total_claims = $db->query("SELECT COUNT(*) as total FROM claims")->fetch_assoc()['total'];
$stats['total_claims'] = $total_claims;

// Klaim pending
$pending_claims = $db->query("SELECT COUNT(*) as total FROM claims WHERE status = 'pending'")->fetch_assoc()['total'];
$stats['pending_claims'] = $pending_claims;

// Total users
$total_users = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")->fetch_assoc()['total'];
$stats['total_users'] = $total_users;

// Ambil barang terbaru (5 item)
$recent_items = $db->query("SELECT i.*, c.name as category_name FROM items i LEFT JOIN categories c ON i.category_id = c.id ORDER BY i.created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin-style.css">
</head>
<body>  
    <?php include 'includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Dashboard Admin</h1>
            <div class="header-right">
                <div class="date">
                    <i class="far fa-calendar-alt"></i> 
                    <?php echo date('d F Y'); ?>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_items']; ?></h3>
                    <p>Total Barang</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['available_items']; ?></h3>
                    <p>Barang Tersedia</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-hand-paper"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['claimed_items']; ?></h3>
                    <p>Barang Diklaim</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending_claims']; ?></h3>
                    <p>Klaim Pending</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_claims']; ?></h3>
                    <p>Total Klaim</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Pengguna Terdaftar</p>
                </div>
            </div>
        </div>

        <!-- Recent Items -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-clock"></i> Barang Terbaru</h2>
                <a href="admin-items.php" class="btn btn-primary">
                    <i class="fas fa-arrow-right"></i> Lihat Semua
                </a>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while($item = $recent_items->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo $item['category_name'] ?? '-'; ?></td>
                            <td><?php echo htmlspecialchars($item['location_found']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($item['date_found'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $item['status']; ?>">
                                    <?php 
                                    if($item['status'] == 'available') echo 'Tersedia';
                                    elseif($item['status'] == 'claimed') echo 'Diklaim';
                                    elseif($item['status'] == 'verified') echo 'Terverifikasi';
                                    elseif($item['status'] == 'returned') echo 'Dikembalikan';
                                    ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="js/admin-script.js"></script>
</body>
</html>