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

// Update status user
if (isset($_POST['update_user_status'])) {
    $user_id = $_POST['user_id'];
    $is_active = $_POST['is_active'];
    
    $query = "UPDATE users SET is_active = ? WHERE id = ? AND role = 'user'";
    $stmt = $db->prepare($query);
    $stmt->bind_param("ii", $is_active, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Status pengguna berhasil diupdate!";
        
        // Catat ke activity log
        $log_query = "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, 'update_user_status', ?, ?)";
        $log_stmt = $db->prepare($log_query);
        $description = "Mengubah status user ID: $user_id menjadi " . ($is_active ? 'Aktif' : 'Nonaktif');
        $ip = $_SERVER['REMOTE_ADDR'];
        $log_stmt->bind_param("iss", $_SESSION['user_id'], $description, $ip);
        $log_stmt->execute();
    } else {
        $_SESSION['error'] = "Gagal mengupdate status: " . $stmt->error;
    }
    header("Location: admin-users.php");
    exit();
}

// Reset password
if (isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = password_hash('123456', PASSWORD_DEFAULT);
    
    $query = "UPDATE users SET password = ? WHERE id = ? AND role = 'user'";
    $stmt = $db->prepare($query);
    $stmt->bind_param("si", $new_password, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Password berhasil direset menjadi '123456'";
        
        // Catat ke activity log
        $log_query = "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, 'reset_password', ?, ?)";
        $log_stmt = $db->prepare($log_query);
        $description = "Merest password user ID: $user_id";
        $ip = $_SERVER['REMOTE_ADDR'];
        $log_stmt->bind_param("iss", $_SESSION['user_id'], $description, $ip);
        $log_stmt->execute();
    } else {
        $_SESSION['error'] = "Gagal mereset password: " . $stmt->error;
    }
    header("Location: admin-users.php");
    exit();
}

// Hapus user
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Cek apakah user memiliki data terkait
    $check_items = $db->query("SELECT COUNT(*) as total FROM items WHERE reported_by = $user_id")->fetch_assoc()['total'];
    $check_claims = $db->query("SELECT COUNT(*) as total FROM claims WHERE user_id = $user_id")->fetch_assoc()['total'];
    
    if ($check_items > 0 || $check_claims > 0) {
        $_SESSION['error'] = "User tidak dapat dihapus karena masih memiliki data terkait! Nonaktifkan saja.";
    } else {
        $query = "DELETE FROM users WHERE id = ? AND role = 'user'";
        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "User berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus user: " . $stmt->error;
        }
    }
    header("Location: admin-users.php");
    exit();
}

// Ambil semua user (non-admin) dengan statistik
$users_query = "SELECT u.*, 
                (SELECT COUNT(*) FROM items WHERE reported_by = u.id) as items_reported,
                (SELECT COUNT(*) FROM claims WHERE user_id = u.id) as claims_made,
                (SELECT created_at FROM activity_logs WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as last_activity
                FROM users u 
                WHERE u.role = 'user' 
                ORDER BY u.created_at DESC";
$users_result = $db->query($users_query);

if (!$users_result) {
    die("Error dalam query: " . $db->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f5f5f5;
        }

        /* ========== SIDEBAR ========== */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
            padding: 2rem 1.5rem;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .logo-image {
            width: 200px;
            height: 200px;
            object-fit: contain;
            border-radius: 10px;
        }

        .logo-text {
            font-size: 1.2rem;
            font-weight: 700;
            color: #F8E6A0;
        }

        .user-info {
            margin-bottom: 2rem;
            padding: 1rem;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }

        .user-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .user-role {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1rem;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(248, 230, 160, 0.2);
            transform: translateX(5px);
        }

        .nav-link i {
            width: 20px;
            font-size: 1.2rem;
        }

        .logout-btn {
            position: absolute;
            bottom: 2rem;
            left: 1.5rem;
            right: 1.5rem;
            padding: 1rem;
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .logout-btn:hover {
            background: #DE1212;
        }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .header h1 {
            color: #2E5AA7;
            font-size: 2rem;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .date {
            color: #666;
            font-size: 1rem;
        }

        /* ========== STATS CARDS ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 90, 167, 0.2);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .stat-icon.blue {
            background: #e6f0ff;
            color: #2E5AA7;
        }

        .stat-icon.green {
            background: #e3fcef;
            color: #00b894;
        }

        .stat-icon.orange {
            background: #fff3e0;
            color: #FFCE2B;
        }

        .stat-icon.red {
            background: #fee;
            color: #DE1212;
        }

        .stat-info h3 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 0.3rem;
        }

        .stat-info p {
            color: #666;
            font-size: 0.9rem;
        }

        /* ========== ALERT ========== */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #e3fcef;
            color: #00b894;
            border-left: 4px solid #00b894;
        }

        .alert-error {
            background: #fee;
            color: #DE1212;
            border-left: 4px solid #DE1212;
        }

        /* ========== SECTION CARDS ========== */
        .section-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header h2 {
            color: #2E5AA7;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .badge {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        /* ========== TABLE ========== */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            color: #2E5AA7;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            font-size: 0.9rem;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            color: #666;
            font-size: 0.9rem;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-available {
            background: #e3fcef;
            color: #00b894;
        }

        .status-claimed {
            background: #fff3e0;
            color: #FFCE2B;
        }

        .action-btns {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .edit-btn {
            background: #2E5AA7;
            color: white;
        }

        .delete-btn {
            background: #DE1212;
            color: white;
        }

        .view-btn {
            background: #86CCFF;
            color: #2E5AA7;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        /* ========== FORM ========== */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #86CCFF;
            box-shadow: 0 0 0 3px rgba(134, 204, 255, 0.1);
        }

        /* ========== MODAL ========== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #2E5AA7;
        }

        .modal-header h2 {
            color: #2E5AA7;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .close-btn {
            font-size: 1.8rem;
            cursor: pointer;
            color: #999;
            transition: color 0.3s ease;
            background: none;
            border: none;
        }

        .close-btn:hover {
            color: #DE1212;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .section-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
  <?php include 'includes/admin-sidebar.php'; ?>
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Manajemen Pengguna</h1>
            <div class="header-right">
                <div class="date">
                    <i class="far fa-calendar-alt"></i> 
                    <?php echo date('d F Y'); ?>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php 
            echo $_SESSION['success']; 
            unset($_SESSION['success']);
            ?>
        </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php 
            echo $_SESSION['error']; 
            unset($_SESSION['error']);
            ?>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $users_result->num_rows; ?></h3>
                    <p>Total Pengguna</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php 
                        $active = 0;
                        $users_result->data_seek(0);
                        while($user = $users_result->fetch_assoc()) {
                            if($user['is_active']) $active++;
                        }
                        echo $active;
                    ?></h3>
                    <p>Aktif</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $users_result->num_rows - $active; ?></h3>
                    <p>Nonaktif</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?php 
                        $users_result->data_seek(0);
                        $total_items = 0;
                        while($user = $users_result->fetch_assoc()) {
                            $total_items += $user['items_reported'];
                        }
                        echo $total_items;
                    ?></h3>
                    <p>Barang Dilaporkan</p>
                </div>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="section-card" style="margin-bottom: 20px;">
            <div class="form-row">
                <div class="form-group">
                    <input type="text" id="searchInput" placeholder="Cari nama, email, atau username..." class="form-control" onkeyup="searchTable()">
                </div>
                <div class="form-group">
                    <select id="statusFilter" class="form-control" onchange="filterByStatus()">
                        <option value="">Semua Status</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-users"></i> Daftar Pengguna Terdaftar</h2>
                <span class="badge">Total: <?php echo $users_result->num_rows; ?></span>
            </div>
            
            <div class="table-responsive">
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pengguna</th>
                            <th>Kontak</th>
                            <th>Alamat</th>
                            <th>Tanggal Daftar</th>
                            <th>Statistik</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $users_result->data_seek(0);
                        $no = 1;
                        while($user = $users_result->fetch_assoc()): 
                        ?>
                        <tr data-status="<?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>">
                            <td><?php echo $no++; ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <?php if($user['profile_picture']): ?>
                                        <img src="<?php echo $user['profile_picture']; ?>" alt="Profile" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                        <br>
                                        <small>@<?php echo htmlspecialchars($user['username']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><i class="fas fa-envelope" style="color: #2E5AA7;"></i> <?php echo htmlspecialchars($user['email']); ?></div>
                                <div><i class="fas fa-phone" style="color: #86CCFF;"></i> <?php echo htmlspecialchars($user['phone_number'] ?? '-'); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($user['address'] ?? '-'); ?></td>
                            <td>
                                <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                <br>
                                <small><?php echo date('H:i', strtotime($user['created_at'])); ?></small>
                                <?php if($user['last_login']): ?>
                                    <br><small>Login: <?php echo date('d/m/Y', strtotime($user['last_login'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><i class="fas fa-box" style="color: #2E5AA7;"></i> Lapor: <?php echo $user['items_reported']; ?></div>
                                <div><i class="fas fa-hand-paper" style="color: #86CCFF;"></i> Klaim: <?php echo $user['claims_made']; ?></div>
                                <?php if($user['last_activity']): ?>
                                    <small>Aktivitas: <?php echo date('d/m/Y', strtotime($user['last_activity'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $user['is_active'] ? 'available' : 'claimed'; ?>">
                                    <?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <?php if($user['is_active']): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Nonaktifkan user ini?')">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="is_active" value="0">
                                        <button type="submit" name="update_user_status" class="action-btn delete-btn" title="Nonaktifkan">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Aktifkan user ini?')">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="is_active" value="1">
                                        <button type="submit" name="update_user_status" class="action-btn edit-btn" title="Aktifkan">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Reset password user ini menjadi 123456?')">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="reset_password" class="action-btn view-btn" title="Reset Password">
                                            <i class="fas fa-key"></i>
                                        </button>
                                    </form>
                                    
                                    <?php if($user['items_reported'] == 0 && $user['claims_made'] == 0): ?>
                                    <button class="action-btn delete-btn" onclick="deleteUser(<?php echo $user['id']; ?>)" title="Hapus Permanen">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                    
                                    <button class="action-btn" style="background: #86CCFF; color: #2E5AA7;" onclick="viewUserDetail(<?php echo $user['id']; ?>)" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Detail User -->
    <div class="modal" id="userDetailModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-user"></i> Detail Pengguna</h2>
                <button class="close-btn" onclick="closeModal('userDetailModal')">&times;</button>
            </div>
            <div id="userDetailContent">
                <!-- Content akan diisi via JavaScript -->
                <div style="text-align: center; padding: 2rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #2E5AA7;"></i>
                    <p>Memuat data...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Search function
        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toUpperCase();
            const table = document.getElementById('usersTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const tdArray = tr[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < tdArray.length; j++) {
                    const td = tdArray[j];
                    if (td) {
                        const txtValue = td.textContent || td.innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = found ? '' : 'none';
            }
        }

        // Filter by status
        function filterByStatus() {
            const status = document.getElementById('statusFilter').value;
            const table = document.getElementById('usersTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const statusAttr = tr[i].getAttribute('data-status');
                if (status === '' || statusAttr === status) {
                    tr[i].style.display = '';
                } else {
                    tr[i].style.display = 'none';
                }
            }
        }

        // Delete user function
        function deleteUser(userId) {
            if (confirm('APAKAH ANDA YAKIN? User akan dihapus permanen! Tindakan ini tidak dapat dibatalkan.')) {
                window.location.href = 'admin-users.php?delete=' + userId;
            }
        }

        // View user detail
        function viewUserDetail(userId) {
            // Fetch user details via AJAX
            fetch('get_user_detail.php?id=' + userId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(data => {
                    document.getElementById('userDetailContent').innerHTML = data;
                    openModal('userDetailModal');
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('userDetailContent').innerHTML = `
                        <div style="text-align: center; padding: 2rem; color: #DE1212;">
                            <i class="fas fa-exclamation-circle" style="font-size: 2rem;"></i>
                            <p>Gagal memuat detail user</p>
                            <button onclick="closeModal('userDetailModal')" class="btn btn-primary" style="margin-top: 1rem;">Tutup</button>
                        </div>
                    `;
                    openModal('userDetailModal');
                });
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }

        // Auto-hide alert after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>