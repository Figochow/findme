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

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: admin-claims.php?error=invalid_id");
    exit();
}

// Ambil detail klaim
$query = "SELECT 
            c.*,
            i.name as item_name,
            i.description as item_description,
            i.image_url,
            i.location_found,
            i.date_found,
            i.status as item_status,
            cat.name as category_name,
            u.full_name as claimant_name,
            u.email,
            u.phone_number,
            u.username,
            u.address,
            r.full_name as reviewer_name
          FROM claims c
          LEFT JOIN items i ON c.item_id = i.id
          LEFT JOIN categories cat ON i.category_id = cat.id
          LEFT JOIN users u ON c.user_id = u.id
          LEFT JOIN users r ON c.reviewed_by = r.id
          WHERE c.id = ?";
          
$stmt = $db->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$claim = $result->fetch_assoc();

if (!$claim) {
    header("Location: admin-claims.php?error=not_found");
    exit();
}

// Ambil history klaim
$history_query = "SELECT h.*, u.full_name as changed_by_name 
                  FROM claim_history h
                  LEFT JOIN users u ON h.changed_by = u.id
                  WHERE h.claim_id = ?
                  ORDER BY h.changed_at DESC";
$history_stmt = $db->prepare($history_query);
$history_stmt->bind_param("i", $id);
$history_stmt->execute();
$history = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Klaim - CommuterLink Nusantara</title>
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

        /* ========== DETAIL CARD ========== */
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #2E5AA7;
        }

        .detail-title {
            font-size: 1.5rem;
            color: #2E5AA7;
            font-weight: 600;
        }

        .detail-title i {
            color: #86CCFF;
        }

        .status-badge {
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
        }

        .status-pending { background: #fff3e0; color: #FFCE2B; }
        .status-processing { background: #e6f0ff; color: #2E5AA7; }
        .status-approved { background: #e3fcef; color: #00b894; }
        .status-rejected { background: #fee; color: #DE1212; }
        .status-completed { background: #d1f2eb; color: #1abc9c; }

        .detail-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .detail-section h3 {
            color: #2E5AA7;
            margin-bottom: 1rem;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 2px solid #86CCFF;
            padding-bottom: 0.5rem;
        }

        .detail-section h3 i {
            color: #86CCFF;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .detail-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border-left: 3px solid #86CCFF;
        }

        .detail-item .label {
            color: #999;
            font-size: 0.85rem;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .detail-item .label i {
            color: #2E5AA7;
            width: 16px;
        }

        .detail-item .value {
            color: #333;
            font-weight: 500;
            font-size: 1rem;
        }

        .item-info {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .item-image {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(46, 90, 167, 0.2);
        }

        .item-placeholder {
            width: 200px;
            height: 200px;
            background: #f0f0f0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 3rem;
        }

        .proof-container {
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 10px;
        }

        .proof-image {
            max-width: 100%;
            max-height: 400px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(46, 90, 167, 0.2);
        }

        .history-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .history-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            border-left: 4px solid #86CCFF;
        }

        .history-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .history-date {
            color: #999;
            font-size: 0.85rem;
        }

        .history-notes {
            color: #666;
            font-size: 0.9rem;
            margin: 0.5rem 0 0 1rem;
        }

        .history-user {
            color: #999;
            font-size: 0.8rem;
            margin-top: 0.5rem;
            text-align: right;
        }

        .admin-notes-box {
            background: #fff3e0;
            padding: 1.5rem;
            border-radius: 10px;
            margin-top: 1rem;
            border-left: 4px solid #FFCE2B;
        }

        .admin-notes-box h4 {
            color: #FFCE2B;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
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
        }

        .btn-primary {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
        }

        .btn-success {
            background: #00b894;
            color: white;
        }

        .btn-danger {
            background: #DE1212;
            color: white;
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }

        .btn-secondary i {
            color: #2E5AA7;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 90, 167, 0.3);
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .item-info {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="uploads/logo/logo.png" alt="CommuterLink Nusantara" class="logo-image">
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
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-items.php" class="nav-link">
                    <i class="fas fa-box"></i>
                    <span>Barang & Kategori</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-claims.php" class="nav-link active">
                    <i class="fas fa-hand-holding-heart"></i>
                    <span>Klaim</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-reports.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-users.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    <span>Pengguna</span>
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
            <h1>Detail Klaim</h1>
            <div class="header-right">
                <div class="date">
                    <i class="far fa-calendar-alt"></i> 
                    <?php echo date('d F Y'); ?>
                </div>
            </div>
        </div>

        <div class="detail-card">
            <!-- Header -->
            <div class="detail-header">
                <div class="detail-title">
                    <i class="fas fa-file-alt"></i> 
                    Klaim #<?php echo $claim['claim_number'] ?? '#' . str_pad($claim['id'], 5, '0', STR_PAD_LEFT); ?>
                </div>
                <span class="status-badge status-<?php echo $claim['status']; ?>">
                    <?php 
                    if($claim['status'] == 'pending') echo 'Menunggu';
                    elseif($claim['status'] == 'processing') echo 'Diproses';
                    elseif($claim['status'] == 'approved') echo 'Disetujui';
                    elseif($claim['status'] == 'rejected') echo 'Ditolak';
                    elseif($claim['status'] == 'completed') echo 'Selesai';
                    ?>
                </span>
            </div>

            <!-- Informasi Barang -->
            <div class="detail-section">
                <h3><i class="fas fa-box"></i> Informasi Barang</h3>
                <div class="item-info">
                    <?php if(!empty($claim['image_url'])): ?>
                        <img src="<?php echo htmlspecialchars($claim['image_url']); ?>" alt="Barang" class="item-image">
                    <?php else: ?>
                        <div class="item-placeholder">
                            <i class="fas fa-box"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div style="flex: 1;">
                        <div class="detail-grid">
                            <div class="detail-item">
                                <div class="label"><i class="fas fa-tag"></i> Nama Barang</div>
                                <div class="value"><?php echo htmlspecialchars($claim['item_name'] ?? 'Tidak diketahui'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="label"><i class="fas fa-folder"></i> Kategori</div>
                                <div class="value"><?php echo htmlspecialchars($claim['category_name'] ?? '-'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="label"><i class="fas fa-map-marker-alt"></i> Lokasi Ditemukan</div>
                                <div class="value"><?php echo htmlspecialchars($claim['location_found'] ?? '-'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="label"><i class="far fa-calendar-alt"></i> Tanggal Ditemukan</div>
                                <div class="value"><?php echo $claim['date_found'] ? date('d/m/Y', strtotime($claim['date_found'])) : '-'; ?></div>
                            </div>
                        </div>
                        
                        <?php if(!empty($claim['item_description'])): ?>
                        <div style="margin-top: 1rem; background: white; padding: 1rem; border-radius: 8px; border-left: 3px solid #86CCFF;">
                            <strong><i class="fas fa-align-left" style="color: #2E5AA7;"></i> Deskripsi Barang:</strong>
                            <p style="color: #666; margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($claim['item_description'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Informasi Pengklaim -->
            <div class="detail-section">
                <h3><i class="fas fa-user-circle"></i> Informasi Pengklaim</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-user"></i> Nama Lengkap</div>
                        <div class="value"><?php echo htmlspecialchars($claim['claimant_name'] ?? '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-at"></i> Username</div>
                        <div class="value">@<?php echo htmlspecialchars($claim['username'] ?? '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-envelope"></i> Email</div>
                        <div class="value"><?php echo htmlspecialchars($claim['email'] ?? '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-phone"></i> Nomor Telepon</div>
                        <div class="value"><?php echo htmlspecialchars($claim['phone_number'] ?? '-'); ?></div>
                    </div>
                    <?php if(!empty($claim['address'])): ?>
                    <div class="detail-item" style="grid-column: span 2;">
                        <div class="label"><i class="fas fa-map-marker-alt"></i> Alamat</div>
                        <div class="value"><?php echo nl2br(htmlspecialchars($claim['address'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Informasi Klaim -->
            <div class="detail-section">
                <h3><i class="fas fa-file-alt"></i> Informasi Klaim</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-calendar-alt"></i> Tanggal Pengajuan</div>
                        <div class="value"><?php echo date('d/m/Y H:i', strtotime($claim['created_at'])); ?></div>
                    </div>
                    <?php if(!empty($claim['found_date'])): ?>
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-calendar"></i> Tanggal Kehilangan</div>
                        <div class="value">
                            <?php echo date('d/m/Y', strtotime($claim['found_date'])); ?>
                            <?php if(!empty($claim['found_time'])): ?> pukul <?php echo $claim['found_time']; ?><?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($claim['station'])): ?>
                    <div class="detail-item">
                        <div class="label"><i class="fas fa-train"></i> Stasiun</div>
                        <div class="value"><?php echo htmlspecialchars($claim['station']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($claim['reviewer_name'])): ?>
                    <div class="detail-item" style="grid-column: span 2;">
                        <div class="label"><i class="fas fa-check-circle"></i> Direview oleh</div>
                        <div class="value">
                            <i class="fas fa-user-shield" style="color: #2E5AA7;"></i> <?php echo htmlspecialchars($claim['reviewer_name']); ?> 
                            pada <?php echo date('d/m/Y H:i', strtotime($claim['reviewed_at'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if(!empty($claim['description'])): ?>
                <div style="margin-top: 1rem; background: white; padding: 1rem; border-radius: 8px; border-left: 3px solid #86CCFF;">
                    <strong><i class="fas fa-comment" style="color: #2E5AA7;"></i> Deskripsi Klaim:</strong>
                    <p style="color: #666; margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($claim['description'])); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Bukti Kepemilikan -->
            <?php if(!empty($claim['ownership_proof'])): ?>
            <div class="detail-section">
                <h3><i class="fas fa-file-image"></i> Bukti Kepemilikan</h3>
                <div class="proof-container">
                    <?php 
                    $file_ext = strtolower(pathinfo($claim['ownership_proof'], PATHINFO_EXTENSION));
                    if(in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                        <img src="<?php echo htmlspecialchars($claim['ownership_proof']); ?>" alt="Bukti Kepemilikan" class="proof-image">
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($claim['ownership_proof']); ?>" target="_blank" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> Lihat File Bukti
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Catatan Admin -->
            <?php if(!empty($claim['admin_notes'])): ?>
            <div class="admin-notes-box">
                <h4><i class="fas fa-sticky-note"></i> Catatan Admin</h4>
                <p><?php echo nl2br(htmlspecialchars($claim['admin_notes'])); ?></p>
            </div>
            <?php endif; ?>

            <!-- History Klaim -->
            <?php if($history && $history->num_rows > 0): ?>
            <div class="detail-section">
                <h3><i class="fas fa-history"></i> Riwayat Klaim</h3>
                <div class="history-list">
                    <?php while($h = $history->fetch_assoc()): ?>
                    <div class="history-item">
                        <div class="history-header">
                            <span class="status-badge status-<?php echo $h['status']; ?>" style="padding: 0.2rem 1rem; font-size: 0.8rem;">
                                <?php 
                                if($h['status'] == 'pending') echo 'Menunggu';
                                elseif($h['status'] == 'processing') echo 'Diproses';
                                elseif($h['status'] == 'approved') echo 'Disetujui';
                                elseif($h['status'] == 'rejected') echo 'Ditolak';
                                elseif($h['status'] == 'completed') echo 'Selesai';
                                ?>
                            </span>
                            <span class="history-date"><?php echo date('d/m/Y H:i', strtotime($h['changed_at'])); ?></span>
                        </div>
                        <?php if(!empty($h['notes'])): ?>
                        <div class="history-notes">
                            <i class="fas fa-comment" style="color: #86CCFF;"></i> <?php echo nl2br(htmlspecialchars($h['notes'])); ?>
                        </div>
                        <?php endif; ?>
                        <div class="history-user">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($h['changed_by_name'] ?? 'Sistem'); ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="admin-claims.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                
                <?php if(in_array($claim['status'], ['pending', 'processing'])): ?>
                    <a href="admin-claims.php?action=approve&id=<?php echo $claim['id']; ?>" class="btn btn-success" onclick="return confirm('Setujui klaim ini?')">
                        <i class="fas fa-check"></i> Setujui
                    </a>
                    <a href="admin-claims.php?action=reject&id=<?php echo $claim['id']; ?>" class="btn btn-danger" onclick="return confirm('Tolak klaim ini?')">
                        <i class="fas fa-times"></i> Tolak
                    </a>
                <?php endif; ?>
                
                <?php if($claim['status'] == 'approved'): ?>
                    <a href="admin-claims.php?action=complete&id=<?php echo $claim['id']; ?>" class="btn btn-success" onclick="return confirm('Selesaikan klaim ini?')">
                        <i class="fas fa-check-double"></i> Selesaikan
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>