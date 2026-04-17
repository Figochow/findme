<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    exit();
}

$host = "localhost";
$db_name = "lost_and_found";
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password, $db_name);
$conn->set_charset("utf8mb4");

$report_id = (int)$_GET['id'];

// Query tanpa phone dan address dulu
$query = "SELECT lr.*, u.full_name, u.email,
          c.name as category_name
          FROM lost_reports lr
          LEFT JOIN users u ON lr.user_id = u.id
          LEFT JOIN categories c ON lr.category_id = c.id
          WHERE lr.id = $report_id";
$result = $conn->query($query);
$report = $result->fetch_assoc();
?>

<div style="padding: 1rem;">
    <div class="report-detail">
        <label>ID Laporan</label>
        <p>#<?php echo $report['id']; ?></p>
    </div>

    <div class="report-detail">
        <label>Nama Barang</label>
        <p><?php echo htmlspecialchars($report['item_name']); ?></p>
    </div>

    <div class="report-detail">
        <label>Kategori</label>
        <p><?php echo htmlspecialchars($report['category_name'] ?? 'Tidak ada'); ?></p>
    </div>

    <div class="report-detail">
        <label>Tanggal Kehilangan</label>
        <p><?php echo date('d F Y', strtotime($report['date_lost'])); ?></p>
    </div>

    <div class="report-detail">
        <label>Lokasi Kehilangan</label>
        <p><?php echo htmlspecialchars($report['location_lost']); ?></p>
    </div>

    <div class="report-detail">
        <label>Deskripsi</label>
        <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
    </div>

    <div class="report-detail">
        <label>Status</label>
        <p>
            <span class="status-badge status-<?php echo $report['status']; ?>">
                <?php 
                if($report['status'] == 'open') echo 'Menunggu';
                elseif($report['status'] == 'found') echo 'Ditemukan';
                else echo 'Ditutup';
                ?>
            </span>
        </p>
    </div>

    <?php if($report['image_url']): ?>
    <div class="report-detail">
        <label>Foto Barang</label>
        <p>
            <img src="<?php echo $report['image_url']; ?>" style="max-width: 300px; border-radius: 10px;" 
                 onerror="this.src='assets/no-image.png'">
        </p>
    </div>
    <?php endif; ?>

    <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid #e0e0e0;">

    <h3 style="margin-bottom: 1rem;">Informasi Pelapor</h3>

    <div class="report-detail">
        <label>Nama Lengkap</label>
        <p><?php echo htmlspecialchars($report['full_name']); ?></p>
    </div>

    <div class="report-detail">
        <label>Email</label>
        <p><?php echo htmlspecialchars($report['email']); ?></p>
    </div>

    <?php if($report['admin_notes']): ?>
    <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid #e0e0e0;">
    
    <div class="report-detail">
        <label>Catatan Admin</label>
        <p><?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?></p>
    </div>
    <?php endif; ?>

    <div style="margin-top: 1.5rem; text-align: right;">
        <small style="color: #999;">
            Dilaporkan pada: <?php echo date('d F Y H:i', strtotime($report['created_at'])); ?>
        </small>
    </div>
</div>