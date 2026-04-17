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

// ========== PROSES GENERATE LAPORAN ==========
if (isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $date_range = $_POST['date_range'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $format = $_POST['format'];
    $report_name = $_POST['report_name'];
    
    // Simpan ke database
    $query = "INSERT INTO reports (report_name, report_type, date_range, start_date, end_date, generated_by, file_type) 
              VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->bind_param("sssssis", $report_name, $report_type, $date_range, $start_date, $end_date, $_SESSION['user_id'], $format);
    
    if ($stmt->execute()) {
        $report_id = $stmt->insert_id;
        $_SESSION['success'] = "Laporan berhasil digenerate!";
        
        // Redirect ke halaman lihat laporan
        header("Location: admin-reports.php?view=" . $report_id);
        exit();
    } else {
        $_SESSION['error'] = "Gagal generate laporan: " . $stmt->error;
    }
}

// ========== PROSES HAPUS LAPORAN ==========
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $query = "DELETE FROM reports WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Laporan berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus laporan: " . $stmt->error;
    }
    header("Location: admin-reports.php");
    exit();
}

// ========== AMBIL DATA UNTUK STATISTIK ==========

// Statistik umum
$total_items = $db->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
$total_claims = $db->query("SELECT COUNT(*) as total FROM claims")->fetch_assoc()['total'];
$total_users = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")->fetch_assoc()['total'];
$total_categories = $db->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'];

// Statistik hari ini
$today = date('Y-m-d');
$items_today = $db->query("SELECT COUNT(*) as total FROM items WHERE DATE(created_at) = '$today'")->fetch_assoc()['total'];
$claims_today = $db->query("SELECT COUNT(*) as total FROM claims WHERE DATE(created_at) = '$today'")->fetch_assoc()['total'];

// Statistik 7 hari terakhir
$last_week = date('Y-m-d', strtotime('-7 days'));
$items_week = $db->query("SELECT COUNT(*) as total FROM items WHERE DATE(created_at) BETWEEN '$last_week' AND '$today'")->fetch_assoc()['total'];
$claims_week = $db->query("SELECT COUNT(*) as total FROM claims WHERE DATE(created_at) BETWEEN '$last_week' AND '$today'")->fetch_assoc()['total'];

// Statistik per status
$items_by_status = $db->query("SELECT status, COUNT(*) as total FROM items GROUP BY status");
$claims_by_status = $db->query("SELECT status, COUNT(*) as total FROM claims GROUP BY status");

// Statistik per kategori
$items_by_category = $db->query("SELECT c.name, COUNT(i.id) as total 
                                 FROM categories c 
                                 LEFT JOIN items i ON c.id = i.category_id 
                                 GROUP BY c.id 
                                 ORDER BY total DESC 
                                 LIMIT 5");

// Ambil daftar laporan yang tersimpan
$reports_query = "SELECT r.*, u.full_name as generator_name 
                  FROM reports r
                  LEFT JOIN users u ON r.generated_by = u.id
                  ORDER BY r.created_at DESC
                  LIMIT 20";
$reports_result = $db->query($reports_query);

// Ambil template laporan
$templates_query = "SELECT * FROM report_templates ORDER BY is_default DESC, template_name";
$templates_result = $db->query($templates_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan & Statistik - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .stat-icon.purple {
            background: #e6f0ff;
            color: #86CCFF;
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

        .stat-info small {
            color: #999;
            font-size: 0.8rem;
        }

        /* ========== SECTION CARD ========== */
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

        /* ========== BUTTONS ========== */
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 90, 167, 0.4);
        }

        /* ========== CHART SECTION ========== */
        .chart-section {
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .chart-card h3 {
            color: #2E5AA7;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 400px;
            margin: 0 auto;
        }
        
        .chart-wrapper canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
        }

        /* ========== REPORT FILTERS ========== */
        .report-filters {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .report-filters h3 {
            color: #2E5AA7;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2E5AA7;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #86CCFF;
            box-shadow: 0 0 0 3px rgba(134, 204, 255, 0.1);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .date-presets {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .preset-btn {
            padding: 0.5rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 20px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            color: #666;
        }

        .preset-btn:hover,
        .preset-btn.active {
            background: #2E5AA7;
            color: white;
            border-color: #2E5AA7;
        }

        /* ========== REPORT LIST ========== */
        .report-list {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .badge {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .report-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-block;
        }

        .badge-pdf { background: #DE1212; color: white; }
        .badge-excel { background: #00b894; color: white; }
        .badge-csv { background: #FFCE2B; color: #2E5AA7; }
        .badge-html { background: #2E5AA7; color: white; }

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

        .action-btns {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-view { background: #86CCFF; color: #2E5AA7; }
        .btn-download { background: #00b894; color: white; }
        .btn-delete { background: #DE1212; color: white; }

        .btn-icon:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        /* ========== TEMPLATE GRID ========== */
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .template-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .template-card:hover {
            transform: translateY(-5px);
            border-color: #2E5AA7;
            box-shadow: 0 10px 30px rgba(46, 90, 167, 0.2);
        }

        .template-card.default {
            border-color: #00b894;
            background: #f0fff4;
        }

        .template-icon {
            font-size: 2rem;
            color: #2E5AA7;
            margin-bottom: 1rem;
        }

        .template-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2E5AA7;
            margin-bottom: 0.3rem;
        }

        .template-desc {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }

        .template-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            background: #f0f0f0;
            border-radius: 15px;
            font-size: 0.75rem;
            color: #666;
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
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin-sidebar.php'; ?>
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-chart-bar"></i> Laporan & Statistik</h1>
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

        <!-- Statistik Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_items; ?></h3>
                    <p>Total Barang</p>
                    <small>+<?php echo $items_today; ?> hari ini</small>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-hand-paper"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_claims; ?></h3>
                    <p>Total Klaim</p>
                    <small>+<?php echo $claims_today; ?> hari ini</small>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Pengguna</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_categories; ?></h3>
                    <p>Kategori</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $items_week; ?></h3>
                    <p>Barang 7 Hari</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $claims_week; ?></h3>
                    <p>Klaim 7 Hari</p>
                </div>
            </div>
        </div>

        <!-- Chart Section -->
        <div class="chart-section">
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie" style="color: #2E5AA7;"></i> Status Barang</h3>
                <div class="chart-wrapper">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Template Laporan -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-file-alt"></i> Template Laporan</h2>
                <button class="btn btn-primary" onclick="openModal('templateModal')">
                    <i class="fas fa-plus"></i> Template Baru
                </button>
            </div>
            
            <div class="template-grid">
                <?php while($template = $templates_result->fetch_assoc()): ?>
                <div class="template-card <?php echo $template['is_default'] ? 'default' : ''; ?>" onclick="useTemplate(<?php echo htmlspecialchars(json_encode($template)); ?>)">
                    <div class="template-icon">
                        <?php 
                        if($template['report_type'] == 'items') echo '<i class="fas fa-box"></i>';
                        elseif($template['report_type'] == 'claims') echo '<i class="fas fa-hand-paper"></i>';
                        elseif($template['report_type'] == 'users') echo '<i class="fas fa-users"></i>';
                        elseif($template['report_type'] == 'categories') echo '<i class="fas fa-tags"></i>';
                        else echo '<i class="fas fa-chart-bar"></i>';
                        ?>
                    </div>
                    <div class="template-name"><?php echo htmlspecialchars($template['template_name']); ?></div>
                    <div class="template-desc"><?php echo htmlspecialchars($template['description']); ?></div>
                    <span class="template-badge">
                        <?php 
                        if($template['report_type'] == 'items') echo 'Barang';
                        elseif($template['report_type'] == 'claims') echo 'Klaim';
                        elseif($template['report_type'] == 'users') echo 'Pengguna';
                        elseif($template['report_type'] == 'categories') echo 'Kategori';
                        else echo 'Ringkasan';
                        ?>
                    </span>
                    <?php if($template['is_default']): ?>
                        <span class="template-badge" style="background: #00b894; color: white; margin-left: 5px;">Default</span>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Form Generate Laporan -->
        <div class="report-filters">
            <h3><i class="fas fa-filter"></i> Generate Laporan Baru</h3>
            
            <form method="POST" id="reportForm">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Laporan</label>
                        <input type="text" name="report_name" required placeholder="Contoh: Laporan Bulanan Januari 2024">
                    </div>
                    
                    <div class="form-group">
                        <label>Jenis Laporan</label>
                        <select name="report_type" id="report_type" required>
                            <option value="items">Laporan Barang</option>
                            <option value="claims">Laporan Klaim</option>
                            <option value="users">Laporan Pengguna</option>
                            <option value="categories">Laporan Kategori</option>
                            <option value="summary">Laporan Ringkasan</option>
                        </select>
                    </div>
                </div>
                
                <div class="date-presets">
                    <span class="preset-btn" onclick="setDateRange('today')">Hari Ini</span>
                    <span class="preset-btn" onclick="setDateRange('yesterday')">Kemarin</span>
                    <span class="preset-btn" onclick="setDateRange('this_week')">Minggu Ini</span>
                    <span class="preset-btn" onclick="setDateRange('last_week')">Minggu Lalu</span>
                    <span class="preset-btn" onclick="setDateRange('this_month')">Bulan Ini</span>
                    <span class="preset-btn" onclick="setDateRange('last_month')">Bulan Lalu</span>
                    <span class="preset-btn" onclick="setDateRange('this_year')">Tahun Ini</span>
                    <span class="preset-btn" onclick="setDateRange('all')">Semua Data</span>
                </div>
                
                <div class="filter-grid">
                    <div class="form-group">
                        <label>Rentang Waktu</label>
                        <select name="date_range" id="date_range">
                            <option value="daily">Harian</option>
                            <option value="weekly">Mingguan</option>
                            <option value="monthly">Bulanan</option>
                            <option value="yearly">Tahunan</option>
                            <option value="custom">Kustom</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Mulai</label>
                        <input type="date" name="start_date" id="start_date" value="<?php echo date('Y-m-01'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Akhir</label>
                        <input type="date" name="end_date" id="end_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Format Output</label>
                        <select name="format" required>
                            <option value="html">HTML (Lihat di Browser)</option>
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" name="generate_report" class="btn btn-primary" style="margin-top: 1.5rem; width: 100%;">
                    <i class="fas fa-file-export"></i> Generate Laporan
                </button>
            </form>
        </div>

        <!-- Daftar Laporan Tersimpan -->
        <div class="report-list">
            <div class="section-header">
                <h2><i class="fas fa-history"></i> Laporan Tersimpan</h2>
                <span class="badge">Total: <?php echo $reports_result->num_rows; ?></span>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Laporan</th>
                            <th>Jenis</th>
                            <th>Periode</th>
                            <th>Dibuat Oleh</th>
                            <th>Tanggal</th>
                            <th>Format</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($reports_result->num_rows > 0):
                            $no = 1;
                            while($report = $reports_result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($report['report_name']); ?></strong>
                            </td>
                            <td>
                                <?php 
                                if($report['report_type'] == 'items') echo '<span class="badge" style="background: #2E5AA7;">Barang</span>';
                                elseif($report['report_type'] == 'claims') echo '<span class="badge" style="background: #FFCE2B; color:#2E5AA7;">Klaim</span>';
                                elseif($report['report_type'] == 'users') echo '<span class="badge" style="background: #00b894;">Pengguna</span>';
                                elseif($report['report_type'] == 'categories') echo '<span class="badge" style="background: #86CCFF; color:#2E5AA7;">Kategori</span>';
                                else echo '<span class="badge" style="background: #DE1212;">Ringkasan</span>';
                                ?>
                            </td>
                            <td>
                                <?php 
                                echo date('d/m/Y', strtotime($report['start_date'])) . ' - ' . date('d/m/Y', strtotime($report['end_date']));
                                ?>
                            </td>
                            <td><?php echo $report['generator_name'] ?? 'Admin'; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?></td>
                            <td>
                                <span class="report-badge badge-<?php echo $report['file_type']; ?>">
                                    <?php echo strtoupper($report['file_type']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-icon btn-view" onclick="viewReport(<?php echo $report['id']; ?>)" title="Lihat">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-icon btn-download" onclick="downloadReport(<?php echo $report['id']; ?>)" title="Download">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button class="btn-icon btn-delete" onclick="deleteReport(<?php echo $report['id']; ?>)" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem;">
                                <i class="fas fa-file-alt" style="font-size: 48px; color: #ccc; margin-bottom: 10px; display: block;"></i>
                                <p style="color: #999;">Belum ada laporan tersimpan</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Template Baru -->
    <div class="modal" id="templateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Template Laporan Baru</h2>
                <button class="close-btn" onclick="closeModal('templateModal')">&times;</button>
            </div>
            
            <form method="POST" action="admin-report-templates.php">
                <div class="form-group">
                    <label>Nama Template</label>
                    <input type="text" name="template_name" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Jenis Laporan</label>
                    <select name="report_type" required>
                        <option value="items">Barang</option>
                        <option value="claims">Klaim</option>
                        <option value="users">Pengguna</option>
                        <option value="categories">Kategori</option>
                        <option value="summary">Ringkasan</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Konfigurasi (JSON)</label>
                    <textarea name="config" rows="5" placeholder='{"group_by":"month","include_categories":true}'></textarea>
                </div>
                
                <button type="submit" name="add_template" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Simpan Template
                </button>
            </form>
        </div>
    </div>

    <script>
        // Status Chart Data
        const statusData = <?php 
            $labels = [];
            $values = [];
            $colors = [];
            
            $items_by_status->data_seek(0);
            
            while($row = $items_by_status->fetch_assoc()): 
                $labels[] = ucfirst($row['status']);
                $values[] = (int)$row['total'];
                if($row['status'] == 'available') $colors[] = '#00b894';
                elseif($row['status'] == 'claimed') $colors[] = '#FFCE2B';
                elseif($row['status'] == 'verified') $colors[] = '#2E5AA7';
                elseif($row['status'] == 'returned') $colors[] = '#86CCFF';
                else $colors[] = '#DE1212';
            endwhile; 
            
            echo json_encode(['labels' => $labels, 'values' => $values, 'colors' => $colors]);
        ?>;

        // Create Status Chart
        const ctx = document.getElementById('statusChart').getContext('2d');
        
        if (window.statusChart instanceof Chart) {
            window.statusChart.destroy();
        }
        
        window.statusChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: statusData.labels,
                datasets: [{
                    data: statusData.values,
                    backgroundColor: statusData.colors,
                    borderWidth: 0,
                    hoverOffset: 7,
                    spacing: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            boxWidth: 10,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 10,
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Date range presets
        function setDateRange(range) {
            const today = new Date();
            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');
            const dateRange = document.getElementById('date_range');
            
            dateRange.value = 'custom';
            
            switch(range) {
                case 'today':
                    startDate.value = formatDate(today);
                    endDate.value = formatDate(today);
                    break;
                case 'yesterday':
                    const yesterday = new Date(today);
                    yesterday.setDate(yesterday.getDate() - 1);
                    startDate.value = formatDate(yesterday);
                    endDate.value = formatDate(yesterday);
                    break;
                case 'this_week':
                    const firstDay = new Date(today);
                    firstDay.setDate(today.getDate() - today.getDay() + (today.getDay() === 0 ? -6 : 1));
                    const lastDay = new Date(firstDay);
                    lastDay.setDate(firstDay.getDate() + 6);
                    startDate.value = formatDate(firstDay);
                    endDate.value = formatDate(lastDay);
                    break;
                case 'last_week':
                    const lastWeekStart = new Date(today);
                    lastWeekStart.setDate(today.getDate() - today.getDay() - 6);
                    const lastWeekEnd = new Date(lastWeekStart);
                    lastWeekEnd.setDate(lastWeekStart.getDate() + 6);
                    startDate.value = formatDate(lastWeekStart);
                    endDate.value = formatDate(lastWeekEnd);
                    break;
                case 'this_month':
                    startDate.value = formatDate(new Date(today.getFullYear(), today.getMonth(), 1));
                    endDate.value = formatDate(new Date(today.getFullYear(), today.getMonth() + 1, 0));
                    break;
                case 'last_month':
                    startDate.value = formatDate(new Date(today.getFullYear(), today.getMonth() - 1, 1));
                    endDate.value = formatDate(new Date(today.getFullYear(), today.getMonth(), 0));
                    break;
                case 'this_year':
                    startDate.value = formatDate(new Date(today.getFullYear(), 0, 1));
                    endDate.value = formatDate(new Date(today.getFullYear(), 11, 31));
                    break;
                case 'all':
                    startDate.value = '2020-01-01';
                    endDate.value = formatDate(new Date());
                    break;
            }
            
            // Highlight active preset
            document.querySelectorAll('.preset-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function formatDate(date) {
            const d = new Date(date);
            let month = '' + (d.getMonth() + 1);
            let day = '' + d.getDate();
            const year = d.getFullYear();

            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;

            return [year, month, day].join('-');
        }

        // Template functions
        function useTemplate(template) {
            document.querySelector('input[name="report_name"]').value = template.template_name;
            document.getElementById('report_type').value = template.report_type;
            
            alert('Template "' + template.template_name + '" diterapkan!');
        }

        // Report actions
        function viewReport(id) {
            window.open('view_report.php?id=' + id, '_blank');
        }

        function downloadReport(id) {
            window.location.href = 'download_report.php?id=' + id;
        }

        function deleteReport(id) {
            if (confirm('Hapus laporan ini?')) {
                window.location.href = 'admin-reports.php?delete=' + id;
            }
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>