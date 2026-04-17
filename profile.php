<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$host = "localhost";
$db_name = "lost_and_found";
$username = "root";
$password = "";

try {
    $conn = new mysqli($host, $username, $password, $db_name);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
} catch(Exception $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// ========== GET USER DATA ==========
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// ========== UPDATE PROFILE ==========
if (isset($_POST['update_profile'])) {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone_number = $conn->real_escape_string($_POST['phone_number']);
    $address = $conn->real_escape_string($_POST['address']);
    
    // Upload profile picture
    $profile_picture = $user['profile_picture'];
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $target_dir = "uploads/profiles/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $profile_picture = $target_dir . 'user_' . $user_id . '_' . time() . '.' . $file_extension;
        move_uploaded_file($_FILES['profile_picture']['tmp_name'], $profile_picture);
    }
    
    $query = "UPDATE users SET full_name = ?, email = ?, phone_number = ?, address = ?, profile_picture = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssssi", $full_name, $email, $phone_number, $address, $profile_picture, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['full_name'] = $full_name;
        $_SESSION['success'] = "Profil berhasil diperbarui!";
        header("Location: profile.php");
        exit();
    } else {
        $error = "Gagal memperbarui profil: " . $stmt->error;
    }
}

// ========== CHANGE PASSWORD ==========
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Password berhasil diubah!";
                header("Location: profile.php");
                exit();
            } else {
                $error = "Gagal mengubah password: " . $stmt->error;
            }
        } else {
            $error = "Password baru tidak cocok!";
        }
    } else {
        $error = "Password saat ini salah!";
    }
}

// ========== GET USER STATISTICS ==========
// Items reported
$items_query = "SELECT COUNT(*) as total FROM items WHERE reported_by = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items_reported = $stmt->get_result()->fetch_assoc()['total'];

// Claims made
$claims_query = "SELECT COUNT(*) as total FROM claims WHERE user_id = ?";
$stmt = $conn->prepare($claims_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$claims_made = $stmt->get_result()->fetch_assoc()['total'];

// Claims by status
$claims_status_query = "SELECT status, COUNT(*) as total FROM claims WHERE user_id = ? GROUP BY status";
$stmt = $conn->prepare($claims_status_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$claims_status = $stmt->get_result();

$claims_pending = 0;
$claims_approved = 0;
$claims_rejected = 0;
$claims_completed = 0;

while($row = $claims_status->fetch_assoc()) {
    if($row['status'] == 'pending') $claims_pending = $row['total'];
    if($row['status'] == 'approved') $claims_approved = $row['total'];
    if($row['status'] == 'rejected') $claims_rejected = $row['total'];
    if($row['status'] == 'completed') $claims_completed = $row['total'];
}

// ========== GET USER CLAIMS ==========
$claims_list_query = "SELECT c.*, i.name as item_name, i.image_url as item_image
                      FROM claims c
                      LEFT JOIN items i ON c.item_id = i.id
                      WHERE c.user_id = ?
                      ORDER BY c.created_at DESC
                      LIMIT 10";
$stmt = $conn->prepare($claims_list_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$claims_list = $stmt->get_result();

// ========== GET USER ITEMS ==========
$items_list_query = "SELECT i.*, c.name as category_name, c.icon as category_icon
                     FROM items i
                     LEFT JOIN categories c ON i.category_id = c.id
                     WHERE i.reported_by = ?
                     ORDER BY i.created_at DESC
                     LIMIT 10";
$stmt = $conn->prepare($items_list_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items_list = $stmt->get_result();

// Get active tab from URL
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'profile';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
        }
        
        .profile-header {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            overflow: hidden;
            position: relative;
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-avatar.no-image::before {
            content: '👤';
            font-size: 5rem;
            opacity: 0.5;
            position: absolute;
        }
        
        .profile-info {
            flex: 1;
        }
        
        .profile-info h1 {
            color: #333;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .profile-info .profile-email {
            color: #666;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .profile-info .profile-email i {
            color: #667eea;
        }
        
        .profile-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            background: #e6f0ff;
            color: #667eea;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 15px;
        }
        
        .stat-item h3 {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 0.3rem;
        }
        
        .stat-item p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .profile-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid rgba(255,255,255,0.2);
            padding-bottom: 0.5rem;
        }
        
        .profile-tab {
            padding: 0.8rem 1.5rem;
            background: rgba(255,255,255,0.1);
            color: white;
            border: none;
            border-radius: 10px 10px 0 0;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .profile-tab:hover,
        .profile-tab.active {
            background: white;
            color: #667eea;
        }
        
        .profile-tab i {
            font-size: 1rem;
        }
        
        .profile-content {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .tab-pane {
            display: none;
        }
        
        .tab-pane.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group label i {
            color: #667eea;
            margin-right: 0.5rem;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group input[type="file"] {
            padding: 0.5rem;
            border: 2px dashed #eee;
        }
        
        .form-group input[type="file"]:hover {
            border-color: #667eea;
        }
        
        .btn-save {
            padding: 1rem 2rem;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .claims-table,
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .claims-table th,
        .items-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            color: #333;
            font-weight: 600;
        }
        
        .claims-table td,
        .items-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            color: #666;
        }
        
        .claims-table tr:hover,
        .items-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: #fff3e0;
            color: #fdcb6e;
        }
        
        .status-approved {
            background: #e3fcef;
            color: #00b894;
        }
        
        .status-rejected {
            background: #fee;
            color: #ff7675;
        }
        
        .status-completed {
            background: #d1f2eb;
            color: #1abc9c;
        }
        
        .status-available {
            background: #e3fcef;
            color: #00b894;
        }
        
        .status-claimed {
            background: #fff3e0;
            color: #fdcb6e;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #999;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .claim-number {
            font-weight: 600;
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .profile-tabs {
                flex-wrap: wrap;
            }
            
            .claims-table,
            .items-table {
                font-size: 0.9rem;
            }
            
            .claims-table th,
            .items-table th,
            .claims-table td,
            .items-table td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="logo">
            <img src="uploads/logo/logo.png" alt="CommuterLink Nusantara" class="logo-image">
        </div>
        <div class="nav-links">
            <a href="index.php">Beranda</a>
            <a href="info.php">Info & Bantuan</a>
            <a href="report_lost.php">Lapor Kehilangan</a>
            
            <div class="user-info">
                <span class="user-name">
                    <i class="fas fa-user-circle"></i>
                    <?php echo $_SESSION['full_name']; ?>
                </span>
                <a href="profile.php" class="admin-btn" style="background: #667eea;">
                    <i class="fas fa-user"></i> Profil
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container profile-container">
        <!-- Alert Messages -->
        <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success" style="background: #e3fcef; color: #00b894; padding: 1rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-check-circle"></i>
            <?php 
            echo $_SESSION['success']; 
            unset($_SESSION['success']);
            ?>
        </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
        <div class="alert alert-error" style="background: #fee; color: #ff7675; padding: 1rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar <?php echo $user['profile_picture'] ? '' : 'no-image'; ?>">
                <?php if($user['profile_picture']): ?>
                    <img src="<?php echo $user['profile_picture']; ?>" alt="Profile Picture">
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
                <div class="profile-email">
                    <i class="fas fa-envelope"></i> <?php echo $user['email']; ?>
                </div>
                <?php if($user['phone_number']): ?>
                <div class="profile-email">
                    <i class="fas fa-phone"></i> <?php echo $user['phone_number']; ?>
                </div>
                <?php endif; ?>
                <span class="profile-badge">
                    <i class="fas fa-calendar-alt"></i> Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                </span>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <h3><?php echo $items_reported; ?></h3>
                        <p>Barang Dilaporkan</p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo $claims_made; ?></h3>
                        <p>Total Klaim</p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo $claims_approved + $claims_completed; ?></h3>
                        <p>Klaim Berhasil</p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo $claims_pending; ?></h3>
                        <p>Klaim Pending</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Tabs -->
        <div class="profile-tabs">
            <a href="?tab=profile" class="profile-tab <?php echo $active_tab == 'profile' ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i> Profil Saya
            </a>
            <a href="?tab=claims" class="profile-tab <?php echo $active_tab == 'claims' ? 'active' : ''; ?>">
                <i class="fas fa-hand-paper"></i> Riwayat Klaim
            </a>
            <a href="?tab=items" class="profile-tab <?php echo $active_tab == 'items' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> Barang Saya
            </a>
            <a href="?tab=security" class="profile-tab <?php echo $active_tab == 'security' ? 'active' : ''; ?>">
                <i class="fas fa-shield-alt"></i> Keamanan
            </a>
        </div>

        <!-- Profile Content -->
        <div class="profile-content">
            <!-- Tab: Profile -->
            <div class="tab-pane <?php echo $active_tab == 'profile' ? 'active' : ''; ?>" id="profile">
                <h2 style="color: #333; margin-bottom: 2rem;">Edit Profil</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?php echo $user['email']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Nomor Telepon</label>
                        <input type="tel" name="phone_number" value="<?php echo $user['phone_number'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Alamat</label>
                        <textarea name="address" rows="3"><?php echo $user['address'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-camera"></i> Foto Profil</label>
                        <input type="file" name="profile_picture" accept="image/*">
                        <small style="color: #999;">Format: JPG, PNG. Maks 2MB</small>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-save">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </form>
            </div>

            <!-- Tab: Claims History -->
            <div class="tab-pane <?php echo $active_tab == 'claims' ? 'active' : ''; ?>" id="claims">
                <h2 style="color: #333; margin-bottom: 2rem;">Riwayat Klaim Saya</h2>
                
                <?php if($claims_list->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="claims-table">
                        <thead>
                            <tr>
                                <th>No. Klaim</th>
                                <th>Barang</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($claim = $claims_list->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="claim-number"><?php echo $claim['claim_number'] ?? '#' . str_pad($claim['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td>
                                    <?php if($claim['item_name']): ?>
                                        <?php echo htmlspecialchars($claim['item_name']); ?>
                                    <?php else: ?>
                                        <em style="color: #999;">Barang telah dihapus</em>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($claim['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $claim['status']; ?>">
                                        <?php 
                                        if($claim['status'] == 'pending') echo 'Pending';
                                        elseif($claim['status'] == 'approved') echo 'Disetujui';
                                        elseif($claim['status'] == 'rejected') echo 'Ditolak';
                                        elseif($claim['status'] == 'completed') echo 'Selesai';
                                        ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Belum Ada Klaim</h3>
                    <p>Anda belum mengajukan klaim barang apapun</p>
                    <a href="index.php" class="btn-save" style="margin-top: 1rem;">
                        <i class="fas fa-search"></i> Cari Barang
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Tab: My Items -->
            <div class="tab-pane <?php echo $active_tab == 'items' ? 'active' : ''; ?>" id="items">
                <h2 style="color: #333; margin-bottom: 2rem;">Barang yang Saya Laporkan</h2>
                
                <?php if($items_list->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = $items_list->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td>
                                    <?php if($item['category_icon']): ?>
                                        <i class="<?php echo $item['category_icon']; ?>" style="color: #667eea;"></i>
                                    <?php endif; ?>
                                    <?php echo $item['category_name'] ?? '-'; ?>
                                </td>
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
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>Belum Ada Barang</h3>
                    <p>Anda belum melaporkan barang apapun</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Tab: Security -->
            <div class="tab-pane <?php echo $active_tab == 'security' ? 'active' : ''; ?>" id="security">
                <h2 style="color: #333; margin-bottom: 2rem;">Ubah Password</h2>
                
                <form method="POST" style="max-width: 400px;">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password Saat Ini</label>
                        <input type="password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Password Baru</label>
                        <input type="password" name="new_password" required minlength="6">
                        <small style="color: #999;">Minimal 6 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-check-circle"></i> Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" required minlength="6">
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-save">
                        <i class="fas fa-save"></i> Ubah Password
                    </button>
                </form>
                
                <hr style="margin: 2rem 0; border: none; border-top: 2px solid #f0f0f0;">
                
                <h2 style="color: #333; margin-bottom: 1rem;">Aktivitas Akun</h2>
                <p style="color: #666; margin-bottom: 0.5rem;"><i class="fas fa-clock" style="color: #667eea;"></i> Terakhir login: <?php echo $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Belum pernah'; ?></p>
                <p style="color: #666; margin-bottom: 0.5rem;"><i class="fas fa-calendar-check" style="color: #667eea;"></i> Tanggal daftar: <?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div style="margin-bottom: 1rem;">
            <i class="fas fa-envelope"></i> support@lostandfound.com &nbsp; | &nbsp;
            <i class="fas fa-phone"></i> (021) 1234-5678
        </div>
        <div>
            &copy; 2024 CommuterLink Nusantara. All rights reserved.
        </div>
    </div>
</body>
</html>