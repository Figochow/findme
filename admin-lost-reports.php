<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$host = "localhost";
$db_name = "lost_and_found";
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password, $db_name);
$conn->set_charset("utf8mb4");

// Proses update status laporan
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $report_id = (int)$_POST['report_id'];
    $admin_id = $_SESSION['user_id'];
    $admin_notes = mysqli_real_escape_string($conn, $_POST['admin_notes']);
    
    if ($_POST['action'] === 'mark_found') {
        $query = "UPDATE lost_reports 
                  SET status = 'found', 
                      admin_notes = '$admin_notes',
                      resolved_by = $admin_id,
                      resolved_at = NOW()
                  WHERE id = $report_id";
        
        if ($conn->query($query)) {
            // Kirim notifikasi ke user
            $get_user = $conn->query("SELECT user_id, item_name FROM lost_reports WHERE id = $report_id");
            $user = $get_user->fetch_assoc();
            
            $notif_title = "✅ Barang Anda Ditemukan!";
            $notif_message = "Admin telah mengonfirmasi bahwa barang '{$user['item_name']}' yang Anda laporkan telah ditemukan. Catatan: $admin_notes";
            $notif_message = $conn->real_escape_string($notif_message);
            
            $conn->query("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) 
                         VALUES ({$user['user_id']}, '$notif_title', '$notif_message', 'success', 0, NOW())");
            
            $success_message = "✅ Laporan berhasil ditandai sebagai ditemukan! Notifikasi telah dikirim ke pelapor.";
        } else {
            $error_message = "❌ Gagal mengupdate status: " . $conn->error;
        }
    } elseif ($_POST['action'] === 'close_report') {
        $query = "UPDATE lost_reports 
                  SET status = 'closed', 
                      admin_notes = '$admin_notes',
                      resolved_by = $admin_id,
                      resolved_at = NOW()
                  WHERE id = $report_id";
        
        if ($conn->query($query)) {
            // Kirim notifikasi ke user
            $get_user = $conn->query("SELECT user_id, item_name FROM lost_reports WHERE id = $report_id");
            $user = $get_user->fetch_assoc();
            
            $notif_title = "📋 Status Laporan Diperbarui";
            $notif_message = "Laporan kehilangan '{$user['item_name']}' Anda telah ditutup. Alasan: $admin_notes";
            $notif_message = $conn->real_escape_string($notif_message);
            
            $conn->query("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) 
                         VALUES ({$user['user_id']}, '$notif_title', '$notif_message', 'info', 0, NOW())");
            
            $success_message = "✅ Laporan berhasil ditutup! Notifikasi telah dikirim ke pelapor.";
        } else {
            $error_message = "❌ Gagal menutup laporan: " . $conn->error;
        }
    }
    
    // Refresh halaman untuk menampilkan data terbaru
    header("Location: admin-lost-reports.php?success=" . urlencode($success_message) . "&error=" . urlencode($error_message));
    exit();
}

// Ambil pesan dari URL
if (isset($_GET['success']) && $_GET['success']) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error']) && $_GET['error']) {
    $error_message = $_GET['error'];
}

// Ambil semua laporan
$reports = [];
$query = "SELECT lr.*, u.full_name as user_name, u.email,
          c.name as category_name, c.icon as category_icon,
          a.full_name as resolved_by_name
          FROM lost_reports lr
          LEFT JOIN users u ON lr.user_id = u.id
          LEFT JOIN categories c ON lr.category_id = c.id
          LEFT JOIN users a ON lr.resolved_by = a.id
          ORDER BY 
            CASE lr.status
              WHEN 'open' THEN 1
              WHEN 'found' THEN 2
              ELSE 3
            END,
            lr.created_at DESC";
$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}

// Statistik
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as total FROM lost_reports")->fetch_assoc()['total'],
    'open' => $conn->query("SELECT COUNT(*) as total FROM lost_reports WHERE status = 'open'")->fetch_assoc()['total'],
    'found' => $conn->query("SELECT COUNT(*) as total FROM lost_reports WHERE status = 'found'")->fetch_assoc()['total'],
    'closed' => $conn->query("SELECT COUNT(*) as total FROM lost_reports WHERE status = 'closed'")->fetch_assoc()['total']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kehilangan - CommuterLink Nusantara</title>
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
            width: 45px;
            height: 45px;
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

        /* ========== ALERT ========== */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease;
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            min-width: 350px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert i {
            font-size: 1.2rem;
        }

        /* ========== STATS CARDS ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 90, 167, 0.2);
        }

        .stat-card.total .stat-icon {
            background: #e6f0ff;
            color: #2E5AA7;
        }

        .stat-card.open .stat-icon {
            background: #fff3e0;
            color: #FFCE2B;
        }

        .stat-card.found .stat-icon {
            background: #e3fcef;
            color: #00b894;
        }

        .stat-card.closed .stat-icon {
            background: #e2e3e5;
            color: #7f8c8d;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-info h3 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 0.2rem;
        }

        .stat-info p {
            color: #666;
            font-size: 0.9rem;
        }

        /* ========== FILTER SECTION ========== */
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .filter-title {
            color: #2E5AA7;
            margin-bottom: 1rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.6rem 1.5rem;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            border-color: #2E5AA7;
            color: white;
        }

        /* ========== TABLE SECTION ========== */
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .table-header h2 {
            color: #2E5AA7;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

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

        tr {
            transition: background 0.3s ease;
        }

        tr:hover {
            background: #f8f9fa;
        }

        tr.open {
            border-left: 4px solid #FFCE2B;
        }

        tr.found {
            border-left: 4px solid #00b894;
        }

        tr.closed {
            border-left: 4px solid #95a5a6;
            opacity: 0.8;
        }

        .status-badge {
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-open {
            background: #fff3e0;
            color: #FFCE2B;
        }

        .status-found {
            background: #e3fcef;
            color: #00b894;
        }

        .status-closed {
            background: #e2e3e5;
            color: #7f8c8d;
        }

        .item-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .item-icon {
            width: 40px;
            height: 40px;
            background: #e6f0ff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2E5AA7;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
            color: white;
        }

        .btn-view {
            background: #86CCFF;
            color: #2E5AA7;
        }

        .btn-found {
            background: #00b894;
            color: white;
        }

        .btn-close {
            background: #DE1212;
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .btn-sm {
            padding: 0.3rem 0.8rem;
            font-size: 0.8rem;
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
            border-radius: 15px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }

        .modal-lg {
            max-width: 800px !important;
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

        /* ========== DETAIL LAPORAN STYLES ========== */
        .detail-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .detail-section h3 {
            color: #2E5AA7;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.1rem;
        }

        .detail-section h3 i {
            color: #86CCFF;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .detail-item {
            margin-bottom: 0.5rem;
        }

        .detail-item label {
            font-size: 0.8rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            margin-bottom: 0.2rem;
        }

        .detail-item label i {
            color: #2E5AA7;
        }

        .detail-item p {
            font-size: 1rem;
            color: #333;
            font-weight: 500;
        }

        .status-banner {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
        }

        .status-banner.open {
            border-left-color: #FFCE2B;
        }

        .status-banner.found {
            border-left-color: #00b894;
        }

        .status-banner.closed {
            border-left-color: #DE1212;
        }

        .admin-notes {
            margin: 1rem 0;
        }

        .admin-notes label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2E5AA7;
            font-weight: 500;
        }

        .admin-notes textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            resize: vertical;
            min-height: 100px;
        }

        .admin-notes textarea:focus {
            outline: none;
            border-color: #86CCFF;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 90, 167, 0.3);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #DE1212;
        }

        .btn-success {
            background: #00b894;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .filter-btn {
                width: 100%;
            }
            
            th {
                font-size: 0.8rem;
                padding: 0.8rem;
            }
            
            td {
                font-size: 0.8rem;
                padding: 0.8rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }

            .modal-actions {
                flex-direction: column;
            }

            .alert {
                min-width: 90%;
                right: 5%;
                top: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-text">CommuterLink<br><span style="font-size: 0.7rem;">Nusantara</span></div>
        </div>

        <div class="user-info">
            <div class="user-name">
                <i class="fas fa-user-circle"></i> 
                <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?>
            </div>
            <div class="user-role">Administrator</div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin-dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-lost-reports.php" class="nav-link active">
                    <i class="fas fa-file-alt"></i> Laporan Kehilangan
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-items.php" class="nav-link">
                    <i class="fas fa-box-open"></i> Barang Ditemukan
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-claims.php" class="nav-link">
                    <i class="fas fa-hand-paper"></i> Klaim Barang
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-users.php" class="nav-link">
                    <i class="fas fa-users"></i> Manajemen User
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-categories.php" class="nav-link">
                    <i class="fas fa-tags"></i> Kategori
                </a>
            </li>
        </ul>

        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Laporan Kehilangan</h1>
            <div class="header-right">
                <div class="date">
                    <i class="far fa-calendar-alt"></i> 
                    <?php echo date('d F Y'); ?>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card total" onclick="filterReports('all')">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Laporan</p>
                </div>
            </div>
            <div class="stat-card open" onclick="filterReports('open')">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['open']; ?></h3>
                    <p>Menunggu</p>
                </div>
            </div>
            <div class="stat-card found" onclick="filterReports('found')">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['found']; ?></h3>
                    <p>Ditemukan</p>
                </div>
            </div>
            <div class="stat-card closed" onclick="filterReports('closed')">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['closed']; ?></h3>
                    <p>Ditutup</p>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter"></i> Filter Status
            </div>
            <div class="filter-buttons">
                <button class="filter-btn active" onclick="filterReports('all')">Semua</button>
                <button class="filter-btn" onclick="filterReports('open')">Menunggu</button>
                <button class="filter-btn" onclick="filterReports('found')">Ditemukan</button>
                <button class="filter-btn" onclick="filterReports('closed')">Ditutup</button>
            </div>
        </div>

        <!-- Reports Table -->
        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-list"></i> Daftar Laporan Kehilangan</h2>
                <span>Total: <?php echo count($reports); ?> laporan</span>
            </div>

            <div class="table-responsive">
                <table id="reportsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Barang</th>
                            <th>Pelapor</th>
                            <th>Kontak</th>
                            <th>Tanggal Hilang</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($reports)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem;">
                                <i class="fas fa-box-open" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                <p style="color: #999;">Belum ada laporan kehilangan</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($reports as $report): ?>
                            <tr class="<?php echo $report['status']; ?>" data-status="<?php echo $report['status']; ?>">
                                <td>#<?php echo $report['id']; ?></td>
                                <td>
                                    <div class="item-info">
                                        <div class="item-icon">
                                            <i class="<?php echo $report['category_icon'] ?? 'fas fa-box'; ?>"></i>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($report['item_name']); ?></strong>
                                            <?php if($report['category_name']): ?>
                                            <br><small><?php echo htmlspecialchars($report['category_name']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($report['user_name']); ?></strong>
                                </td>
                                <td>
                                    <div><small><i class="fas fa-envelope" style="color: #2E5AA7;"></i> <?php echo htmlspecialchars($report['email']); ?></small></div>
                                </td>
                                <td>
                                    <div><?php echo date('d/m/Y', strtotime($report['date_lost'])); ?></div>
                                    <small><?php echo date('H:i', strtotime($report['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($report['location_lost']); ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $report['status']; ?>">
                                        <?php 
                                        if($report['status'] == 'open') echo 'Menunggu';
                                        elseif($report['status'] == 'found') echo 'Ditemukan';
                                        else echo 'Ditutup';
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-view btn-sm" onclick="showReportDetail(<?php echo $report['id']; ?>)" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if($report['status'] == 'open'): ?>
                                        <button class="btn btn-found btn-sm" onclick="markAsFound(<?php echo $report['id']; ?>)" title="Tandai Ditemukan">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button class="btn btn-close btn-sm" onclick="closeReport(<?php echo $report['id']; ?>)" title="Tutup Laporan">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal View Report Detail -->
    <div id="viewModal" class="modal">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h2><i class="fas fa-info-circle"></i> Detail Laporan</h2>
                <button class="close-btn" onclick="closeModal('viewModal')">&times;</button>
            </div>
            <div id="viewModalContent">
                <!-- Content will be loaded via JavaScript -->
            </div>
        </div>
    </div>

    <!-- Modal Mark as Found -->
    <div id="foundModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-check-circle" style="color: #00b894;"></i> Tandai sebagai Ditemukan</h2>
                <button class="close-btn" onclick="closeModal('foundModal')">&times;</button>
            </div>
            <form method="POST" action="admin-lost-reports.php">
                <input type="hidden" name="action" value="mark_found">
                <input type="hidden" name="report_id" id="foundReportId">
                
                <div class="admin-notes">
                    <label><i class="fas fa-sticky-note"></i> Catatan untuk Pelapor:</label>
                    <textarea name="admin_notes" required placeholder="Contoh: Barang ditemukan di lokasi X, silakan hubungi petugas di stasiun Y..."></textarea>
                    <small style="display: block; margin-top: 0.5rem; color: #666;">Notifikasi akan dikirim ke pelapor setelah ini disimpan</small>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-primary btn-success">
                        <i class="fas fa-check"></i> Konfirmasi Ditemukan
                    </button>
                    <button type="button" class="btn-secondary" onclick="closeModal('foundModal')">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Close Report -->
    <div id="closeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-times-circle" style="color: #DE1212;"></i> Tutup Laporan</h2>
                <button class="close-btn" onclick="closeModal('closeModal')">&times;</button>
            </div>
            <form method="POST" action="admin-lost-reports.php">
                <input type="hidden" name="action" value="close_report">
                <input type="hidden" name="report_id" id="closeReportId">
                
                <div class="admin-notes">
                    <label><i class="fas fa-sticky-note"></i> Alasan Penutupan:</label>
                    <textarea name="admin_notes" required placeholder="Contoh: Laporan sudah lebih dari 30 hari, atau barang sudah tidak relevan..."></textarea>
                    <small style="display: block; margin-top: 0.5rem; color: #666;">Notifikasi akan dikirim ke pelapor setelah ini disimpan</small>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-primary btn-danger">
                        <i class="fas fa-check"></i> Tutup Laporan
                    </button>
                    <button type="button" class="btn-secondary" onclick="closeModal('closeModal')">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Data laporan untuk detail (diambil dari PHP)
        const reportsData = <?php echo json_encode($reports); ?>;

        // Filter reports
        function filterReports(status) {
            const rows = document.querySelectorAll('#reportsTable tbody tr');
            const buttons = document.querySelectorAll('.filter-btn');
            
            buttons.forEach(btn => {
                btn.classList.remove('active');
                if (btn.textContent.toLowerCase().includes(status) || (status === 'all' && btn.textContent.includes('Semua'))) {
                    btn.classList.add('active');
                }
            });
            
            rows.forEach(row => {
                if (status === 'all' || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Show report detail
        function showReportDetail(id) {
            const report = reportsData.find(r => r.id == id);
            
            if (!report) {
                alert('Laporan tidak ditemukan');
                return;
            }

            let statusClass = '';
            let statusIcon = '';
            let statusText = '';
            let statusColor = '';

            if (report.status == 'open') {
                statusClass = 'open';
                statusIcon = 'fa-clock';
                statusText = 'Menunggu Diproses';
                statusColor = '#FFCE2B';
            } else if (report.status == 'found') {
                statusClass = 'found';
                statusIcon = 'fa-check-circle';
                statusText = 'Ditemukan';
                statusColor = '#00b894';
            } else {
                statusClass = 'closed';
                statusIcon = 'fa-times-circle';
                statusText = 'Ditutup';
                statusColor = '#DE1212';
            }

            let html = `
                <div style="padding: 0.5rem;">
                    <!-- Status Banner -->
                    <div class="status-banner ${statusClass}">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <span style="font-size: 0.9rem; color: #666;">Status Laporan</span>
                                <h3 style="margin-top: 0.3rem; font-size: 1.5rem; color: #333;">
                                    <i class="fas ${statusIcon}" style="margin-right: 0.5rem; color: ${statusColor};"></i>
                                    ${statusText}
                                </h3>
                            </div>
                            <div style="text-align: right;">
                                <span style="font-size: 0.9rem; color: #666;">ID Laporan</span>
                                <div style="font-size: 1.2rem; font-weight: 600; color: #2E5AA7;">#${report.id}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Barang -->
                    <div class="detail-section">
                        <h3><i class="fas fa-box"></i> Informasi Barang</h3>
                        
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label><i class="fas fa-tag"></i> Nama Barang</label>
                                <p>${escapeHtml(report.item_name)}</p>
                            </div>
                            
                            <div class="detail-item">
                                <label><i class="fas fa-folder"></i> Kategori</label>
                                <p><i class="${report.category_icon || 'fas fa-box'}" style="color: #2E5AA7; margin-right: 0.5rem;"></i>${escapeHtml(report.category_name || 'Tidak ada kategori')}</p>
                            </div>
                            
                            <div class="detail-item">
                                <label><i class="fas fa-calendar-alt"></i> Tanggal Kehilangan</label>
                                <p>${formatDate(report.date_lost)}</p>
                            </div>
                            
                            <div class="detail-item">
                                <label><i class="fas fa-map-marker-alt"></i> Lokasi Kehilangan</label>
                                <p>${escapeHtml(report.location_lost)}</p>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1rem;">
                            <label style="font-size: 0.85rem; color: #666; display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.3rem;">
                                <i class="fas fa-align-left"></i> Deskripsi
                            </label>
                            <p style="background: white; padding: 1rem; border-radius: 8px; color: #333; line-height: 1.6;">
                                ${escapeHtml(report.description)}
                            </p>
                        </div>
                        
                        ${report.image_url ? `
                        <div style="margin-top: 1rem;">
                            <label style="font-size: 0.85rem; color: #666; display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.3rem;">
                                <i class="fas fa-image"></i> Foto Barang
                            </label>
                            <img src="${escapeHtml(report.image_url)}" 
                                 alt="Foto Barang" 
                                 style="max-width: 100%; max-height: 300px; border-radius: 8px; box-shadow: 0 5px 15px rgba(46, 90, 167, 0.2);">
                        </div>
                        ` : ''}
                    </div>

                    <!-- Informasi Pelapor -->
                    <div class="detail-section">
                        <h3><i class="fas fa-user"></i> Informasi Pelapor</h3>
                        
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label><i class="fas fa-user-circle"></i> Nama Lengkap</label>
                                <p>${escapeHtml(report.user_name)}</p>
                            </div>
                            
                            <div class="detail-item">
                                <label><i class="fas fa-envelope"></i> Email</label>
                                <p><a href="mailto:${escapeHtml(report.email)}" style="color: #2E5AA7; text-decoration: none;">${escapeHtml(report.email)}</a></p>
                            </div>
                            
                            <div class="detail-item">
                                <label><i class="fas fa-clock"></i> Dilaporkan Pada</label>
                                <p>${formatDateTime(report.created_at)}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Resolusi -->
                    ${report.status != 'open' && report.resolved_by ? `
                    <div class="detail-section">
                        <h3><i class="fas fa-check-circle" style="color: #00b894;"></i> Informasi Penyelesaian</h3>
                        
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label><i class="fas fa-user-tie"></i> Diproses Oleh</label>
                                <p>${escapeHtml(report.resolved_by_name)}</p>
                            </div>
                            
                            <div class="detail-item">
                                <label><i class="fas fa-calendar-check"></i> Tanggal Proses</label>
                                <p>${formatDateTime(report.resolved_at)}</p>
                            </div>
                        </div>
                        
                        ${report.admin_notes ? `
                        <div style="margin-top: 1rem;">
                            <label style="font-size: 0.85rem; color: #666; display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.3rem;">
                                <i class="fas fa-sticky-note"></i> Catatan Admin
                            </label>
                            <p style="background: white; padding: 1rem; border-radius: 8px; color: #333;">
                                ${escapeHtml(report.admin_notes)}
                            </p>
                        </div>
                        ` : ''}
                    </div>
                    ` : ''}

                    <!-- Tombol Aksi -->
                    <div class="modal-actions">
                        ${report.status == 'open' ? `
                        <button onclick="markAsFoundFromDetail(${report.id})" class="btn-primary btn-success" style="flex: 1;">
                            <i class="fas fa-check-circle"></i> Tandai Ditemukan
                        </button>
                        <button onclick="closeReportFromDetail(${report.id})" class="btn-primary btn-danger" style="flex: 1;">
                            <i class="fas fa-times-circle"></i> Tutup Laporan
                        </button>
                        ` : ''}
                        <button onclick="closeModal('viewModal')" class="btn-secondary" style="flex: 0.5;">
                            <i class="fas fa-times"></i> Tutup
                        </button>
                    </div>
                </div>
            `;

            document.getElementById('viewModalContent').innerHTML = html;
            document.getElementById('viewModal').style.display = 'flex';
            document.getElementById('viewModal').classList.add('active');
        }

        // Helper function to escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Helper function to format date
        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }

        // Helper function to format date and time
        function formatDateTime(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Mark as found
        function markAsFound(id) {
            document.getElementById('foundReportId').value = id;
            document.getElementById('foundModal').style.display = 'flex';
            document.getElementById('foundModal').classList.add('active');
        }

        // Close report
        function closeReport(id) {
            document.getElementById('closeReportId').value = id;
            document.getElementById('closeModal').style.display = 'flex';
            document.getElementById('closeModal').classList.add('active');
        }

        // Mark as found from detail modal
        function markAsFoundFromDetail(id) {
            closeModal('viewModal');
            setTimeout(() => {
                markAsFound(id);
            }, 300);
        }

        // Close report from detail modal
        function closeReportFromDetail(id) {
            closeModal('viewModal');
            setTimeout(() => {
                closeReport(id);
            }, 300);
        }

        // Close modal
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.getElementById(modalId).classList.remove('active');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                event.target.classList.remove('active');
            }
        }

        // Auto hide alert after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);

        // Initialize filter buttons
        document.addEventListener('DOMContentLoaded', function() {
            filterReports('all');
        });
    </script>
</body>
</html>