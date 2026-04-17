<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit();
}

require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($item_id > 0) {
    $query = "SELECT i.*, 
                     c.name as category_name, 
                     c.icon as category_icon,
                     u.full_name as reporter_name,
                     u.email as reporter_email,
                     u.phone_number as reporter_phone
              FROM items i
              LEFT JOIN categories c ON i.category_id = c.id
              LEFT JOIN users u ON i.reported_by = u.id
              WHERE i.id = ?";
              
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    if ($item):
    ?>
    
    <div style="padding: 10px;">
        <!-- Header with image -->
        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
            <?php if($item['image_url']): ?>
                <img src="<?php echo $item['image_url']; ?>" alt="Barang" style="width: 200px; height: 200px; object-fit: cover; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <?php else: ?>
                <div style="width: 200px; height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px; display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                    <i class="fas fa-box"></i>
                </div>
            <?php endif; ?>
            
            <div style="flex: 1;">
                <h2 style="color: #333; margin-bottom: 10px;"><?php echo htmlspecialchars($item['name']); ?></h2>
                <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                    <span class="status-badge status-<?php echo $item['status']; ?>" style="font-size: 1rem;">
                        <?php 
                        if($item['status'] == 'available') echo 'Tersedia';
                        elseif($item['status'] == 'claimed') echo 'Diklaim';
                        elseif($item['status'] == 'verified') echo 'Terverifikasi';
                        elseif($item['status'] == 'returned') echo 'Dikembalikan';
                        ?>
                    </span>
                    <?php if($item['category_name']): ?>
                        <span style="background: #f0f0f0; padding: 5px 15px; border-radius: 20px; color: #666;">
                            <i class="<?php echo $item['category_icon'] ?? 'fas fa-tag'; ?>" style="margin-right: 5px;"></i>
                            <?php echo $item['category_name']; ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Detail Grid -->
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px;">
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                <h4 style="color: #667eea; margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-map-marker-alt"></i> Lokasi
                </h4>
                <p><strong>Ditemukan di:</strong> <?php echo htmlspecialchars($item['location_found']); ?></p>
            </div>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                <h4 style="color: #667eea; margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-calendar-alt"></i> Waktu
                </h4>
                <p><strong>Tanggal:</strong> <?php echo date('d F Y', strtotime($item['date_found'])); ?></p>
                <?php if($item['time_found']): ?>
                    <p><strong>Waktu:</strong> <?php echo $item['time_found']; ?></p>
                <?php endif; ?>
            </div>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                <h4 style="color: #667eea; margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-user"></i> Pelapor
                </h4>
                <p><strong>Nama:</strong> <?php echo $item['reporter_name'] ?? 'Tidak diketahui'; ?></p>
                <?php if($item['reporter_email']): ?>
                    <p><strong>Email:</strong> <?php echo $item['reporter_email']; ?></p>
                <?php endif; ?>
                <?php if($item['reporter_phone']): ?>
                    <p><strong>Telepon:</strong> <?php echo $item['reporter_phone']; ?></p>
                <?php endif; ?>
            </div>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                <h4 style="color: #667eea; margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-clock"></i> Sistem
                </h4>
                <p><strong>Dilaporkan:</strong> <?php echo date('d F Y H:i', strtotime($item['created_at'])); ?></p>
                <p><strong>Terakhir update:</strong> <?php echo date('d F Y H:i', strtotime($item['updated_at'])); ?></p>
            </div>
        </div>
        
        <!-- Description -->
        <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <h4 style="color: #667eea; margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                <i class="fas fa-align-left"></i> Deskripsi
            </h4>
            <p style="line-height: 1.6; color: #333;"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
        </div>
        
        <!-- Notes if any -->
        <?php if($item['notes']): ?>
        <div style="background: #fff3e0; padding: 15px; border-radius: 10px;">
            <h4 style="color: #fdcb6e; margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                <i class="fas fa-sticky-note"></i> Catatan
            </h4>
            <p><?php echo nl2br(htmlspecialchars($item['notes'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Action Buttons -->
        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
            <button class="btn btn-primary" onclick="editItem(<?php echo $item['id']; ?>); closeModal('viewItemModal');">
                <i class="fas fa-edit"></i> Edit Barang
            </button>
            <button class="btn btn-danger" onclick="if(confirm('Hapus barang ini?')) { window.location.href='admin-items.php?delete=<?php echo $item['id']; ?>'; }">
                <i class="fas fa-trash"></i> Hapus
            </button>
        </div>
    </div>
    
    <?php
    else:
        echo "<p style='text-align: center; padding: 20px; color: #999;'>Barang tidak ditemukan</p>";
    endif;
} else {
    echo "<p style='text-align: center; padding: 20px; color: #999;'>ID tidak valid</p>";
}
?>