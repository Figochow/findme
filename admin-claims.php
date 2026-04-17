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

// ========== PROSES UPDATE STATUS ==========
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    $status = '';
    
    if ($action == 'approve') $status = 'approved';
    elseif ($action == 'reject') $status = 'rejected';
    elseif ($action == 'complete') $status = 'completed';
    elseif ($action == 'process') $status = 'processing';
    
    if ($status) {
        // Update status di tabel claims
        $query = "UPDATE claims SET 
                  status = ?, 
                  reviewed_by = ?, 
                  reviewed_at = NOW()
                  WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bind_param("sii", $status, $_SESSION['user_id'], $id);
        
        if ($stmt->execute()) {
            // Update status item jika klaim disetujui
            if ($status == 'approved') {
                $update_item = "UPDATE items SET status = 'claimed' WHERE id = (SELECT item_id FROM claims WHERE id = ?)";
                $item_stmt = $db->prepare($update_item);
                $item_stmt->bind_param("i", $id);
                $item_stmt->execute();
            }
            
            // Catat ke history
            $notes = "Status diubah oleh admin";
            $history = "INSERT INTO claim_history (claim_id, status, notes, changed_by, changed_at) 
                        VALUES (?, ?, ?, ?, NOW())";
            $history_stmt = $db->prepare($history);
            $history_stmt->bind_param("issi", $id, $status, $notes, $_SESSION['user_id']);
            $history_stmt->execute();
            
            header("Location: admin-claims.php?success=1");
            exit();
        }
    }
}

// ========== HAPUS KLAIM ==========
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Hapus history terlebih dahulu
    $db->query("DELETE FROM claim_history WHERE claim_id = $id");
    
    // Hapus claim
    $query = "DELETE FROM claims WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: admin-claims.php?deleted=1");
        exit();
    }
}

// ========== FILTER DAN PENCARIAN ==========
$where_clause = "1=1";
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

if ($status_filter) {
    $where_clause .= " AND c.status = '$status_filter'";
}

if ($search) {
    $search = mysqli_real_escape_string($db, $search);
    $where_clause .= " AND (c.claim_number LIKE '%$search%' 
                        OR i.name LIKE '%$search%' 
                        OR u.full_name LIKE '%$search%'
                        OR u.email LIKE '%$search%'
                        OR u.phone_number LIKE '%$search%')";
}

if ($date_from) {
    $where_clause .= " AND DATE(c.created_at) >= '$date_from'";
}

if ($date_to) {
    $where_clause .= " AND DATE(c.created_at) <= '$date_to'";
}

// ========== PAGINATION ==========
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Hitung total records
$count_query = "SELECT COUNT(*) as total FROM claims c 
                LEFT JOIN items i ON c.item_id = i.id 
                LEFT JOIN users u ON c.user_id = u.id 
                WHERE $where_clause";
$count_result = $db->query($count_query);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

// Ambil data klaim
$claims_query = "SELECT c.*, 
                        i.name as item_name,
                        i.image_url,
                        u.full_name as claimant_name,
                        u.email,
                        u.phone_number
                 FROM claims c
                 LEFT JOIN items i ON c.item_id = i.id
                 LEFT JOIN users u ON c.user_id = u.id
                 WHERE $where_clause
                 ORDER BY 
                    CASE c.status
                        WHEN 'pending' THEN 1
                        WHEN 'processing' THEN 2
                        WHEN 'approved' THEN 3
                        WHEN 'completed' THEN 4
                        WHEN 'rejected' THEN 5
                    END,
                    c.created_at DESC
                 LIMIT $start, $limit";
$claims_result = $db->query($claims_query);

// ========== STATISTIK ==========
$stats = [
    'total' => $db->query("SELECT COUNT(*) as total FROM claims")->fetch_assoc()['total'],
    'pending' => $db->query("SELECT COUNT(*) as total FROM claims WHERE status = 'pending'")->fetch_assoc()['total'],
    'processing' => $db->query("SELECT COUNT(*) as total FROM claims WHERE status = 'processing'")->fetch_assoc()['total'],
    'approved' => $db->query("SELECT COUNT(*) as total FROM claims WHERE status = 'approved'")->fetch_assoc()['total'],
    'completed' => $db->query("SELECT COUNT(*) as total FROM claims WHERE status = 'completed'")->fetch_assoc()['total'],
    'rejected' => $db->query("SELECT COUNT(*) as total FROM claims WHERE status = 'rejected'")->fetch_assoc()['total']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Klaim - CommuterLink Nusantara</title>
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

        /* ========== STATS CARDS ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
            text-decoration: none;
            color: inherit;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 90, 167, 0.2);
        }

        .stat-card.active {
            border: 2px solid #2E5AA7;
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

        .stat-icon.blue { background: #e6f0ff; color: #2E5AA7; }
        .stat-icon.orange { background: #fff3e0; color: #FFCE2B; }
        .stat-icon.green { background: #e3fcef; color: #00b894; }
        .stat-icon.purple { background: #e6f0ff; color: #86CCFF; }
        .stat-icon.red { background: #fee; color: #DE1212; }

        .stat-info h3 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 0.2rem;
        }

        .stat-info p {
            color: #666;
            font-size: 0.85rem;
        }

        /* ========== FILTER SECTION ========== */
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-group label {
            color: #2E5AA7;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .filter-group input,
        .filter-group select {
            padding: 0.8rem;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 0.9rem;
            font-family: 'Poppins', sans-serif;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #86CCFF;
            box-shadow: 0 0 0 3px rgba(134, 204, 255, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }

        .btn-primary:hover, .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* ========== TABLE ========== */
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

        .status-pending { background: #fff3e0; color: #FFCE2B; }
        .status-processing { background: #e6f0ff; color: #2E5AA7; }
        .status-approved { background: #e3fcef; color: #00b894; }
        .status-rejected { background: #fee; color: #DE1212; }
        .status-completed { background: #d1f2eb; color: #1abc9c; }

        .item-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .item-image {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 5px;
        }

        .item-placeholder {
            width: 40px;
            height: 40px;
            background: #f0f0f0;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
        }

        .action-btns {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .view-btn { background: #86CCFF; color: #2E5AA7; }
        .edit-btn { background: #FFCE2B; color: #2E5AA7; }
        .delete-btn { background: #DE1212; color: white; }

        .action-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        .claim-link {
            color: #2E5AA7;
            text-decoration: none;
            font-weight: 600;
        }

        .claim-link:hover {
            text-decoration: underline;
        }

        /* ========== PAGINATION ========== */
        .pagination {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .page-btn {
            width: 40px;
            height: 40px;
            border: none;
            border-radius: 8px;
            background: #f0f0f0;
            color: #666;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .page-btn:hover:not(.active) {
            background: #2E5AA7;
            color: white;
        }

        .page-btn.active {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
        }

        .page-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }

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
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<?php include 'includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Manajemen Klaim</h1>
            <div class="header-right">
                <div class="date">
                    <i class="far fa-calendar-alt"></i> 
                    <?php echo date('d F Y'); ?>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> Status klaim berhasil diupdate!
        </div>
        <?php endif; ?>

        <?php if(isset($_GET['deleted'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> Klaim berhasil dihapus!
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <a href="admin-claims.php" class="stat-card <?php echo !$status_filter ? 'active' : ''; ?>">
                <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Klaim</p>
                </div>
            </a>
            <a href="?status=pending" class="stat-card <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>Menunggu</p>
                </div>
            </a>
            <a href="?status=processing" class="stat-card <?php echo $status_filter == 'processing' ? 'active' : ''; ?>">
                <div class="stat-icon blue"><i class="fas fa-spinner"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['processing']; ?></h3>
                    <p>Diproses</p>
                </div>
            </a>
            <a href="?status=approved" class="stat-card <?php echo $status_filter == 'approved' ? 'active' : ''; ?>">
                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['approved']; ?></h3>
                    <p>Disetujui</p>
                </div>
            </a>
            <a href="?status=completed" class="stat-card <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
                <div class="stat-icon purple"><i class="fas fa-check-double"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['completed']; ?></h3>
                    <p>Selesai</p>
                </div>
            </a>
            <a href="?status=rejected" class="stat-card <?php echo $status_filter == 'rejected' ? 'active' : ''; ?>">
                <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['rejected']; ?></h3>
                    <p>Ditolak</p>
                </div>
            </a>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="admin-claims.php">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label><i class="fas fa-search"></i> Cari</label>
                        <input type="text" name="search" placeholder="No. Klaim, Nama Barang, Pengklaim..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-filter"></i> Status</label>
                        <select name="status">
                            <option value="">Semua Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                            <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-calendar"></i> Dari Tanggal</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-calendar"></i> Sampai Tanggal</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                </div>
                <div class="filter-actions">
                    <a href="admin-claims.php" class="btn btn-secondary"><i class="fas fa-undo"></i> Reset</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Terapkan Filter</button>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-list"></i> Daftar Pengajuan Klaim</h2>
                <span>Total: <?php echo $total_records; ?> klaim</span>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Klaim</th>
                            <th>Barang</th>
                            <th>Pengklaim</th>
                            <th>Kontak</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($claims_result->num_rows > 0): ?>
                            <?php $no = $start + 1; while($claim = $claims_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <a href="claim-detail.php?id=<?php echo $claim['id']; ?>" class="claim-link">
                                        <?php echo $claim['claim_number'] ?? '#' . str_pad($claim['id'], 5, '0', STR_PAD_LEFT); ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="item-info">
                                        <?php if($claim['image_url']): ?>
                                            <img src="<?php echo $claim['image_url']; ?>" alt="Item" class="item-image">
                                        <?php else: ?>
                                            <div class="item-placeholder"><i class="fas fa-box"></i></div>
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($claim['item_name'] ?? 'Tidak diketahui'); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($claim['claimant_name']); ?></td>
                                <td>
                                    <div><small><i class="fas fa-envelope" style="color: #2E5AA7;"></i> <?php echo $claim['email']; ?></small></div>
                                    <div><small><i class="fas fa-phone" style="color: #86CCFF;"></i> <?php echo $claim['phone_number']; ?></small></div>
                                </td>
                                <td>
                                    <div><?php echo date('d/m/Y', strtotime($claim['created_at'])); ?></div>
                                    <small><?php echo date('H:i', strtotime($claim['created_at'])); ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $claim['status']; ?>">
                                        <?php 
                                        if($claim['status'] == 'pending') echo 'Menunggu';
                                        elseif($claim['status'] == 'processing') echo 'Diproses';
                                        elseif($claim['status'] == 'approved') echo 'Disetujui';
                                        elseif($claim['status'] == 'rejected') echo 'Ditolak';
                                        elseif($claim['status'] == 'completed') echo 'Selesai';
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="claim-detail.php?id=<?php echo $claim['id']; ?>" class="action-btn view-btn" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if(in_array($claim['status'], ['pending', 'processing'])): ?>
                                            <a href="?action=approve&id=<?php echo $claim['id']; ?>" class="action-btn edit-btn" title="Setujui" onclick="return confirm('Setujui klaim ini?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?action=reject&id=<?php echo $claim['id']; ?>" class="action-btn delete-btn" title="Tolak" onclick="return confirm('Tolak klaim ini?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if($claim['status'] == 'approved'): ?>
                                            <a href="?action=complete&id=<?php echo $claim['id']; ?>" class="action-btn edit-btn" title="Selesaikan" onclick="return confirm('Selesaikan klaim ini?')">
                                                <i class="fas fa-check-double"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $claim['id']; ?>" class="action-btn delete-btn" title="Hapus" onclick="return confirm('Hapus klaim ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #ddd;"></i>
                                    <p style="color: #999; margin-top: 10px;">Tidak ada data klaim</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo ($page - 1); ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-btn">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php else: ?>
                    <span class="page-btn disabled"><i class="fas fa-chevron-left"></i></span>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if($i == $page): ?>
                        <span class="page-btn active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-btn">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <a href="?page=<?php echo ($page + 1); ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-btn">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="page-btn disabled"><i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>