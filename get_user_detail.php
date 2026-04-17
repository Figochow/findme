<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit();
}

require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id > 0) {
    $query = "SELECT u.*,
                     (SELECT COUNT(*) FROM items WHERE reported_by = u.id) as items_reported,
                     (SELECT COUNT(*) FROM claims WHERE user_id = u.id) as claims_made,
                     (SELECT COUNT(*) FROM claims WHERE user_id = u.id AND status = 'approved') as claims_approved,
                     (SELECT COUNT(*) FROM claims WHERE user_id = u.id AND status = 'rejected') as claims_rejected,
                     (SELECT COUNT(*) FROM claims WHERE user_id = u.id AND status = 'pending') as claims_pending
              FROM users u
              WHERE u.id = ? AND u.role = 'user'";
              
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user):
    ?>
    
    <div style="padding: 10px;">
        <!-- Profile Header -->
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 20px;">
            <?php if($user['profile_picture']): ?>
                <img src="<?php echo $user['profile_picture']; ?>" alt="Profile" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
            <?php else: ?>
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 32px;">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div>
                <h2 style="color: #333; margin-bottom: 5px;"><?php echo htmlspecialchars($user['full_name']); ?></h2>
                <p style="color: #666;">@<?php echo $user['username']; ?></p>
                <span class="status-badge status-<?php echo $user['is_active'] ? 'available' : 'claimed'; ?>">
                    <?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                </span>
            </div>
        </div>
        
        <!-- Info Kontak -->
        <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <h3 style="color: #333; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-address-card" style="color: #667eea;"></i> Informasi Kontak
            </h3>
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 8px 0; width: 120px; color: #666;">Email</td>
                    <td style="padding: 8px 0;"><?php echo $user['email']; ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0;">No. Telepon</td>
                    <td style="padding: 8px 0;"><?php echo $user['phone_number'] ?? '-'; ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0;">Alamat</td>
                    <td style="padding: 8px 0;"><?php echo $user['address'] ?? '-'; ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Info Akun -->
        <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <h3 style="color: #333; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-info-circle" style="color: #667eea;"></i> Informasi Akun
            </h3>
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 8px 0; width: 120px; color: #666;">Tanggal Daftar</td>
                    <td style="padding: 8px 0;"><?php echo date('d F Y H:i', strtotime($user['created_at'])); ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0;">Terakhir Login</td>
                    <td style="padding: 8px 0;"><?php echo $user['last_login'] ? date('d F Y H:i', strtotime($user['last_login'])) : '-'; ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0;">Terakhir Update</td>
                    <td style="padding: 8px 0;"><?php echo date('d F Y H:i', strtotime($user['updated_at'])); ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Statistik Aktivitas -->
        <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <h3 style="color: #333; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-chart-bar" style="color: #667eea;"></i> Statistik Aktivitas
            </h3>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                <div style="background: white; padding: 15px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 700; color: #667eea;"><?php echo $user['items_reported']; ?></div>
                    <div style="color: #666; font-size: 0.9rem;">Barang Dilaporkan</div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 700; color: #fdcb6e;"><?php echo $user['claims_made']; ?></div>
                    <div style="color: #666; font-size: 0.9rem;">Total Klaim</div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 700; color: #00b894;"><?php echo $user['claims_approved']; ?></div>
                    <div style="color: #666; font-size: 0.9rem;">Klaim Disetujui</div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 700; color: #ff7675;"><?php echo $user['claims_rejected']; ?></div>
                    <div style="color: #666; font-size: 0.9rem;">Klaim Ditolak</div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 700; color: #fdcb6e;"><?php echo $user['claims_pending']; ?></div>
                    <div style="color: #666; font-size: 0.9rem;">Klaim Pending</div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 700; color: #667eea;"><?php echo $user['claims_approved'] + $user['claims_rejected']; ?></div>
                    <div style="color: #666; font-size: 0.9rem;">Klaim Diproses</div>
                </div>
            </div>
        </div>
        
        <!-- Aksi Cepat -->
        <div style="display: flex; gap: 10px; justify-content: center;">
            <?php if($user['is_active']): ?>
            <form method="POST" action="admin-users.php" style="display: inline;" onsubmit="return confirm('Nonaktifkan user ini?')">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                <input type="hidden" name="is_active" value="0">
                <button type="submit" name="update_user_status" class="btn btn-danger">
                    <i class="fas fa-ban"></i> Nonaktifkan
                </button>
            </form>
            <?php else: ?>
            <form method="POST" action="admin-users.php" style="display: inline;" onsubmit="return confirm('Aktifkan user ini?')">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                <input type="hidden" name="is_active" value="1">
                <button type="submit" name="update_user_status" class="btn btn-success">
                    <i class="fas fa-check"></i> Aktifkan
                </button>
            </form>
            <?php endif; ?>
            
            <form method="POST" action="admin-users.php" style="display: inline;" onsubmit="return confirm('Reset password user ini menjadi password123?')">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                <button type="submit" name="reset_password" class="btn btn-primary">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </form>
        </div>
    </div>
    
    <?php
    else:
        echo "<p style='text-align: center; padding: 20px; color: #999;'>User tidak ditemukan</p>";
    endif;
} else {
    echo "<p style='text-align: center; padding: 20px; color: #999;'>ID user tidak valid</p>";
}
?>