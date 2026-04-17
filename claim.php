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

// ========== GET ITEM DETAIL ==========
$item_id = isset($_GET['item']) ? intval($_GET['item']) : 0;
$item = null;

if ($item_id > 0) {
    $query = "SELECT i.*, c.name as category_name, c.icon as category_icon
              FROM items i 
              LEFT JOIN categories c ON i.category_id = c.id 
              WHERE i.id = ? AND i.status = 'available'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
}

// If item not found, redirect to index
if (!$item) {
    $_SESSION['error'] = "Barang tidak ditemukan atau sudah diklaim";
    header("Location: index.php");
    exit();
}

// ========== PROSES PENGAJUAN KLAIM ==========
if (isset($_POST['submit_claim'])) {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $phone_number = $conn->real_escape_string($_POST['phone_number']);
    $email = $conn->real_escape_string($_POST['email']);
    $found_date = $conn->real_escape_string($_POST['found_date']);
    $found_time = $conn->real_escape_string($_POST['found_time']);
    $item_description = $conn->real_escape_string($_POST['item_description']);
    $additional_info = $conn->real_escape_string($_POST['additional_info']);
    $station = $conn->real_escape_string($_POST['station']);
    
    // Generate claim number
    $claim_number = 'CLM-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Upload bukti kepemilikan
    $ownership_proof = '';
    if (isset($_FILES['ownership_proof']) && $_FILES['ownership_proof']['error'] == 0) {
        $target_dir = "uploads/proofs/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_extension = pathinfo($_FILES['ownership_proof']['name'], PATHINFO_EXTENSION);
        $ownership_proof = $target_dir . $claim_number . '.' . $file_extension;
        move_uploaded_file($_FILES['ownership_proof']['tmp_name'], $ownership_proof);
    }
    
    // Insert ke database (tanpa carriage_number)
    $query = "INSERT INTO claims (item_id, user_id, claim_number, full_name, phone_number, email, 
              found_date, found_time, item_description, ownership_proof, additional_info, station, status) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iissssssssss", 
        $item_id, 
        $_SESSION['user_id'], 
        $claim_number, 
        $full_name, 
        $phone_number, 
        $email, 
        $found_date, 
        $found_time, 
        $item_description, 
        $ownership_proof, 
        $additional_info,
        $station
    );
    
    if ($stmt->execute()) {
        $claim_id = $stmt->insert_id;
        
        // Catat ke history
        $history_query = "INSERT INTO claim_history (claim_id, status, notes, changed_by) VALUES (?, 'pending', 'Pengajuan klaim baru', ?)";
        $history_stmt = $conn->prepare($history_query);
        $history_stmt->bind_param("ii", $claim_id, $_SESSION['user_id']);
        $history_stmt->execute();
        
        $_SESSION['success'] = "Klaim berhasil diajukan! Nomor klaim Anda: " . $claim_number;
        header("Location: profile.php?tab=claims");
        exit();
    } else {
        $error = "Gagal mengajukan klaim: " . $stmt->error;
    }
}

// Get user data for pre-filling form
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Klaim - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .claim-container {
            max-width: 800px;
            margin: 2rem auto;
        }
        
        .claim-header {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .claim-header-image {
            width: 150px;
            height: 150px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            flex-shrink: 0;
        }
        
        .claim-header-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .claim-header-image.no-image {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .claim-header-info {
            flex: 1;
        }
        
        .claim-header-info h1 {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }
        
        .claim-header-info .item-category {
            display: inline-block;
            padding: 0.3rem 1rem;
            background: #e6f0ff;
            color: #667eea;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .claim-header-info .item-detail {
            color: #666;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .claim-header-info .item-detail i {
            color: #667eea;
            width: 20px;
        }
        
        .claim-form {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .claim-form h2 {
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 15px;
        }
        
        .form-section h3 {
            color: #667eea;
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-section h3 i {
            font-size: 1.2rem;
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
            color: #333;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-group label i {
            color: #667eea;
            margin-right: 0.3rem;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group input[type="file"] {
            padding: 0.5rem;
            border: 2px dashed #ddd;
            background: #f8f9fa;
            cursor: pointer;
        }
        
        .form-group input[type="file"]:hover {
            border-color: #667eea;
            background: #e6f0ff;
        }
        
        .form-group small {
            display: block;
            color: #999;
            font-size: 0.8rem;
            margin-top: 0.3rem;
        }
        
        .required {
            color: #ff7675;
        }
        
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            margin: 1.5rem 0;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-top: 0.2rem;
            cursor: pointer;
        }
        
        .checkbox-group label {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.5;
            cursor: pointer;
        }
        
        .btn-submit {
            width: 100%;
            padding: 1.2rem;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .info-box {
            background: #e6f0ff;
            border-left: 4px solid #667eea;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .info-box i {
            color: #667eea;
            font-size: 1.5rem;
        }
        
        .info-box p {
            color: #333;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .file-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: #666;
        }
        
        .file-info i {
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .claim-header {
                flex-direction: column;
                text-align: center;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-section {
                padding: 1rem;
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
    <div class="container claim-container">
        <!-- Alert Messages -->
        <?php if(isset($error)): ?>
        <div class="alert alert-error" style="background: #fee; color: #ff7675; padding: 1rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Item Info -->
        <div class="claim-header">
            <div class="claim-header-image <?php echo $item['image_url'] ? '' : 'no-image'; ?>">
                <?php if($item['image_url']): ?>
                    <img src="<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                <?php else: ?>
                    <i class="<?php echo $item['category_icon'] ?? 'fas fa-box'; ?>"></i>
                <?php endif; ?>
            </div>
            <div class="claim-header-info">
                <h1><?php echo htmlspecialchars($item['name']); ?></h1>
                <span class="item-category">
                    <i class="<?php echo $item['category_icon'] ?? 'fas fa-tag'; ?>"></i>
                    <?php echo $item['category_name'] ?? 'Lainnya'; ?>
                </span>
                <div class="item-detail">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars($item['location_found']); ?>
                </div>
                <div class="item-detail">
                    <i class="far fa-calendar-alt"></i>
                    Ditemukan: <?php echo date('d F Y', strtotime($item['date_found'])); ?>
                </div>
                <?php if($item['description']): ?>
                <div class="item-detail">
                    <i class="fas fa-align-left"></i>
                    <?php echo substr(htmlspecialchars($item['description']), 0, 100) . '...'; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Info Box -->
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <p>Isi formulir di bawah dengan data yang lengkap dan benar. Pastikan dokumen bukti kepemilikan jelas dan dapat diverifikasi. Proses verifikasi membutuhkan waktu 1-3 hari kerja.</p>
        </div>

        <!-- Claim Form -->
        <div class="claim-form">
            <h2><i class="fas fa-hand-paper"></i> Formulir Pengajuan Klaim</h2>
            
            <form method="POST" enctype="multipart/form-data" id="claimForm">
                <!-- Data Diri -->
                <div class="form-section">
                    <h3><i class="fas fa-user-circle"></i> Data Diri</h3>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required placeholder="Masukkan nama lengkap sesuai KTP">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Nomor Telepon <span class="required">*</span></label>
                            <input type="tel" name="phone_number" value="<?php echo $user['phone_number'] ?? ''; ?>" required placeholder="08123456789">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                            <input type="email" name="email" value="<?php echo $user['email']; ?>" required placeholder="contoh@email.com">
                        </div>
                    </div>
                </div>
                
                <!-- Detail Kejadian (Tanpa Gerbong) -->
                <div class="form-section">
                    <h3><i class="fas fa-train"></i> Detail Kejadian</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Tanggal Hilang <span class="required">*</span></label>
                            <input type="date" name="found_date" id="found_date" required max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Waktu Hilang (Perkiraan)</label>
                            <input type="time" name="found_time">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Stasiun/Tempat Kejadian <span class="required">*</span></label>
                        <select name="station" required>
                            <option value="">Pilih Stasiun</option>
                            <option value="Gambir">Stasiun Gambir - Jakarta</option>
                            <option value="Bandung">Stasiun Bandung - Bandung</option>
                            <option value="Yogyakarta">Stasiun Yogyakarta - Yogyakarta</option>
                            <option value="Solo Balapan">Stasiun Solo Balapan - Solo</option>
                            <option value="Semarang Tawang">Stasiun Semarang Tawang - Semarang</option>
                            <option value="Surabaya Pasar Turi">Stasiun Surabaya Pasar Turi - Surabaya</option>
                            <option value="Malang">Stasiun Malang - Malang</option>
                            <option value="Medan">Stasiun Medan - Medan</option>
                            <option value="Palembang">Stasiun Palembang - Palembang</option>
                            <option value="Makassar">Stasiun Makassar - Makassar</option>
                            <option value="Lainnya">Stasiun Lainnya</option>
                        </select>
                    </div>
                </div>
                
                <!-- Deskripsi Barang -->
                <div class="form-section">
                    <h3><i class="fas fa-box"></i> Deskripsi Barang</h3>
                    
                    <div class="form-group">
                        <label>Deskripsi Detail Barang <span class="required">*</span></label>
                        <textarea name="item_description" rows="4" placeholder="Jelaskan ciri-ciri khusus barang Anda (warna, merek, kondisi, nomor seri, dll)" required></textarea>
                        <small>Semakin detail deskripsi, semakin mudah diverifikasi</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-file-image"></i> Bukti Kepemilikan <span class="required">*</span></label>
                        <input type="file" name="ownership_proof" id="ownership_proof" accept="image/*,.pdf" required>
                        <div class="file-info">
                            <i class="fas fa-info-circle"></i>
                            <span>Format: JPG, PNG, PDF. Maksimal 2MB. Contoh: foto barang, struk pembelian, kartu garansi, screenshot chat, dll.</span>
                        </div>
                        <div id="filePreview" style="margin-top: 1rem; display: none;"></div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-sticky-note"></i> Informasi Tambahan</label>
                        <textarea name="additional_info" rows="3" placeholder="Informasi lain yang relevan (jika ada) - misal: kontak darurat, ciri khusus yang tidak disebutkan di atas"></textarea>
                    </div>
                </div>
                
                <!-- Pernyataan -->
                <div class="checkbox-group">
                    <input type="checkbox" id="agree" required>
                    <label for="agree">Dengan ini saya menyatakan bahwa semua data yang saya isi adalah benar dan dapat dipertanggungjawabkan. Saya bersedia diproses secara hukum jika memberikan keterangan palsu atau memalsukan dokumen. <span class="required">*</span></label>
                </div>
                
                <button type="submit" name="submit_claim" class="btn-submit" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> Ajukan Klaim
                </button>
            </form>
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

    <script>
        // Set max date to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('found_date');
            if (dateInput) {
                dateInput.max = today;
            }
            
            // File preview
            const fileInput = document.getElementById('ownership_proof');
            const filePreview = document.getElementById('filePreview');
            
            fileInput.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    const fileSize = file.size / 1024 / 1024; // in MB
                    
                    if (fileSize > 2) {
                        alert('Ukuran file terlalu besar! Maksimal 2MB.');
                        this.value = '';
                        filePreview.style.display = 'none';
                        return;
                    }
                    
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            filePreview.style.display = 'block';
                            filePreview.innerHTML = `
                                <div style="background: #f8f9fa; padding: 1rem; border-radius: 10px;">
                                    <p style="margin-bottom: 0.5rem; color: #667eea;"><i class="fas fa-image"></i> Preview:</p>
                                    <img src="${e.target.result}" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                                    <p style="margin-top: 0.5rem; color: #666;"><i class="fas fa-check-circle" style="color: #00b894;"></i> File siap: ${file.name} (${(fileSize).toFixed(2)} MB)</p>
                                </div>
                            `;
                        }
                        reader.readAsDataURL(file);
                    } else {
                        filePreview.style.display = 'block';
                        filePreview.innerHTML = `
                            <div style="background: #f8f9fa; padding: 1rem; border-radius: 10px;">
                                <p style="color: #667eea;"><i class="fas fa-file-pdf"></i> File PDF: ${file.name} (${(fileSize).toFixed(2)} MB)</p>
                            </div>
                        `;
                    }
                } else {
                    filePreview.style.display = 'none';
                }
            });
            
            // Form validation
            const form = document.getElementById('claimForm');
            const submitBtn = document.getElementById('submitBtn');
            
            form.addEventListener('submit', function(e) {
                if (!document.getElementById('agree').checked) {
                    e.preventDefault();
                    alert('Anda harus menyetujui pernyataan di atas untuk mengajukan klaim!');
                }
            });
        });
    </script>
</body>
</html>