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

// Update profil admin
if (isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($db, $_POST['full_name']);
    $email = mysqli_real_escape_string($db, $_POST['email']);
    $phone = mysqli_real_escape_string($db, $_POST['phone']);
    
    $query = "UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("sssi", $full_name, $email, $phone, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['full_name'] = $full_name;
        $_SESSION['success'] = "Profil berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal mengupdate profil: " . $stmt->error;
    }
    header("Location: admin-settings.php");
    exit();
}

// Update password
if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verifikasi password saat ini
    $query = "SELECT password FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = $db->prepare($update);
            $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Password berhasil diubah!";
            } else {
                $_SESSION['error'] = "Gagal mengubah password: " . $stmt->error;
            }
        } else {
            $_SESSION['error'] = "Password baru tidak cocok!";
        }
    } else {
        $_SESSION['error'] = "Password saat ini salah!";
    }
    header("Location: admin-settings.php");
    exit();
}

// Ambil data admin
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin-style.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include 'includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Pengaturan</h1>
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

        <!-- Profile Settings -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-user-cog"></i> Profil Admin</h2>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo $admin['email']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="text" name="phone" value="<?php echo $admin['phone'] ?? ''; ?>">
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Profil
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-key"></i> Ubah Password</h2>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Password Saat Ini</label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
                
                <button type="submit" name="update_password" class="btn btn-primary">
                    <i class="fas fa-save"></i> Ubah Password
                </button>
            </form>
        </div>

        <!-- System Settings -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-cog"></i> Pengaturan Sistem</h2>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" checked> Email Notifikasi untuk Klaim Baru
                </label>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" checked> Auto-approve Klaim dari User Terverifikasi
                </label>
            </div>
            
            <div class="form-group">
                <label>Batas Waktu Klaim (hari)</label>
                <input type="number" value="30" min="1" max="90">
            </div>
            
            <button class="btn btn-primary" onclick="alert('Fitur dalam pengembangan')">
                <i class="fas fa-save"></i> Simpan Pengaturan
            </button>
        </div>
    </div>

    <script src="js/admin-script.js"></script>
</body>
</html>