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

// ========== PROSES CRUD ITEMS ==========

// Tambah Barang
if (isset($_POST['add_item'])) {
    $name = mysqli_real_escape_string($db, $_POST['name']);
    $category_id = mysqli_real_escape_string($db, $_POST['category_id']);
    $location = mysqli_real_escape_string($db, $_POST['location_found']);
    $date_found = mysqli_real_escape_string($db, $_POST['date_found']);
    $time_found = mysqli_real_escape_string($db, $_POST['time_found']);
    $description = mysqli_real_escape_string($db, $_POST['description']);
    
    // Upload gambar
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_url = $target_dir . time() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image_url);
    }
    
    $query = "INSERT INTO items (name, category_id, description, location_found, date_found, time_found, image_url, reported_by, status) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'available')";
    $stmt = $db->prepare($query);
    $stmt->bind_param("sisssssi", $name, $category_id, $description, $location, $date_found, $time_found, $image_url, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Barang berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan barang: " . $stmt->error;
    }
    header("Location: admin-items.php");
    exit();
}

// EDIT BARANG - Ambil data barang untuk diedit
if (isset($_POST['get_item'])) {
    $id = $_POST['item_id'];
    $query = "SELECT i.*, c.name as category_name FROM items i LEFT JOIN categories c ON i.category_id = c.id WHERE i.id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    header('Content-Type: application/json');
    echo json_encode($item);
    exit();
}

// UPDATE BARANG
if (isset($_POST['update_item'])) {
    $id = $_POST['item_id'];
    $name = mysqli_real_escape_string($db, $_POST['name']);
    $category_id = mysqli_real_escape_string($db, $_POST['category_id']);
    $location = mysqli_real_escape_string($db, $_POST['location_found']);
    $date_found = mysqli_real_escape_string($db, $_POST['date_found']);
    $time_found = mysqli_real_escape_string($db, $_POST['time_found']);
    $description = mysqli_real_escape_string($db, $_POST['description']);
    $status = mysqli_real_escape_string($db, $_POST['status']);
    
    // Cek apakah upload gambar baru
    $image_url = $_POST['existing_image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        // Hapus gambar lama jika ada
        if (!empty($image_url) && file_exists($image_url)) {
            unlink($image_url);
        }
        
        // Upload gambar baru
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_url = $target_dir . time() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image_url);
    }
    
    $query = "UPDATE items SET 
              name = ?, 
              category_id = ?, 
              description = ?, 
              location_found = ?, 
              date_found = ?, 
              time_found = ?, 
              image_url = ?,
              status = ?,
              updated_at = NOW()
              WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("sissssssi", $name, $category_id, $description, $location, $date_found, $time_found, $image_url, $status, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Barang berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal mengupdate barang: " . $stmt->error;
    }
    header("Location: admin-items.php");
    exit();
}

// Hapus Barang
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Ambil info gambar untuk dihapus
    $img_query = "SELECT image_url FROM items WHERE id = ?";
    $img_stmt = $db->prepare($img_query);
    $img_stmt->bind_param("i", $id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    $item = $img_result->fetch_assoc();
    
    // Hapus gambar jika ada
    if (!empty($item['image_url']) && file_exists($item['image_url'])) {
        unlink($item['image_url']);
    }
    
    // Hapus data
    $query = "DELETE FROM items WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Barang berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus barang: " . $stmt->error;
    }
    header("Location: admin-items.php");
    exit();
}

// ========== PROSES CRUD KATEGORI ==========

// Tambah Kategori
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($db, $_POST['cat_name']);
    $description = mysqli_real_escape_string($db, $_POST['cat_description']);
    $icon = mysqli_real_escape_string($db, $_POST['cat_icon']);
    
    $query = "INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->bind_param("sss", $name, $description, $icon);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Kategori berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan kategori: " . $stmt->error;
    }
    header("Location: admin-items.php#categories");
    exit();
}

// Hapus Kategori
if (isset($_GET['delete_category'])) {
    $id = $_GET['delete_category'];
    
    // Cek apakah kategori masih digunakan
    $check = $db->query("SELECT COUNT(*) as total FROM items WHERE category_id = $id");
    $used = $check->fetch_assoc()['total'];
    
    if ($used > 0) {
        $_SESSION['error'] = "Kategori tidak dapat dihapus karena masih digunakan oleh $used barang!";
    } else {
        $query = "DELETE FROM categories WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Kategori berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus kategori: " . $stmt->error;
        }
    }
    header("Location: admin-items.php#categories");
    exit();
}

// Update Kategori
if (isset($_POST['update_category'])) {
    $id = $_POST['cat_id'];
    $name = mysqli_real_escape_string($db, $_POST['cat_name']);
    $description = mysqli_real_escape_string($db, $_POST['cat_description']);
    $icon = mysqli_real_escape_string($db, $_POST['cat_icon']);
    
    $query = "UPDATE categories SET name = ?, description = ?, icon = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("sssi", $name, $description, $icon, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Kategori berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal mengupdate kategori: " . $stmt->error;
    }
    header("Location: admin-items.php#categories");
    exit();
}

// ========== AMBIL DATA ==========

// Ambil semua barang
$items_query = "SELECT i.*, c.name as category_name, c.icon as category_icon, u.full_name as reporter_name 
                FROM items i 
                LEFT JOIN categories c ON i.category_id = c.id 
                LEFT JOIN users u ON i.reported_by = u.id 
                ORDER BY i.created_at DESC";
$items_result = $db->query($items_query);

// Ambil semua kategori
$categories_query = "SELECT c.*, COUNT(i.id) as item_count 
                     FROM categories c 
                     LEFT JOIN items i ON c.id = i.category_id 
                     GROUP BY c.id 
                     ORDER BY c.name";
$categories_result = $db->query($categories_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Barang & Kategori - CommuterLink Nusantara</title>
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

        /* ========== TABS ========== */
        .tab-container {
            margin-bottom: 20px;
        }
        .tabs {
            display: flex;
            gap: 10px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-radius: 10px 10px 0 0;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .tab:hover {
            background: #f0f0f0;
        }
        .tab.active {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }

        /* ========== SECTION CARD ========== */
        .section-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-header h2 {
            color: #2E5AA7;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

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

        .btn-success {
            background: #00b894;
            color: white;
        }

        .btn-success:hover {
            background: #00a187;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.3);
        }

        .btn-danger {
            background: #DE1212;
            color: white;
        }

        .btn-danger:hover {
            background: #ff5e5e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(222, 18, 18, 0.3);
        }

        .btn-warning {
            background: #FFCE2B;
            color: #2E5AA7;
        }

        .btn-warning:hover {
            background: #f5b042;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }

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

        .status-badge {
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-available {
            background: #e3fcef;
            color: #00b894;
        }

        .status-claimed {
            background: #fff3e0;
            color: #FFCE2B;
        }

        .status-verified {
            background: #e6f0ff;
            color: #2E5AA7;
        }

        .status-returned {
            background: #e2e3e5;
            color: #7f8c8d;
        }

        .action-btns {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .edit-btn {
            background: #2E5AA7;
            color: white;
        }

        .delete-btn {
            background: #DE1212;
            color: white;
        }

        .view-btn {
            background: #86CCFF;
            color: #2E5AA7;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        /* ========== CATEGORY GRID ========== */
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .category-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            position: relative;
            border-left: 4px solid #86CCFF;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 90, 167, 0.2);
        }

        .category-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .category-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2E5AA7;
            margin-bottom: 5px;
        }

        .category-desc {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .category-stats {
            color: #999;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .category-actions {
            position: absolute;
            top: 15px;
            right: 15px;
            display: flex;
            gap: 5px;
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

        /* ========== FORM STYLES ========== */
        .form-group {
            margin-bottom: 1.5rem;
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
            font-size: 0.95rem;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #86CCFF;
            box-shadow: 0 0 0 3px rgba(134, 204, 255, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group small {
            display: block;
            color: #999;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* ========== DETAIL VIEW STYLES ========== */
        .detail-container {
            padding: 0.5rem;
        }

        .detail-header {
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .detail-header h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .detail-header .badge {
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            display: inline-block;
        }

        .detail-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .detail-section h4 {
            color: #2E5AA7;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.1rem;
        }

        .detail-section h4 i {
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
            font-size: 0.85rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            margin-bottom: 0.3rem;
        }

        .detail-item p {
            font-size: 1rem;
            color: #333;
            font-weight: 500;
        }

        .detail-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin: 1rem 0;
        }

        .detail-description {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            color: #666;
            line-height: 1.6;
            margin-top: 0.5rem;
        }

        .current-image {
            margin-bottom: 15px;
            text-align: center;
        }

        .current-image img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            flex: 1;
            min-width: 120px;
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
            
            .section-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .action-buttons {
                flex-direction: column;
            }

            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
   <?php include 'includes/admin-sidebar.php'; ?>
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Manajemen Barang & Kategori</h1>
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

        <!-- Tabs Navigation -->
        <div class="tab-container">
            <div class="tabs">
                <div class="tab active" onclick="openTab('items')">
                    <i class="fas fa-box"></i> Daftar Barang
                </div>
                <div class="tab" onclick="openTab('categories')">
                    <i class="fas fa-tags"></i> Manajemen Kategori
                </div>
            </div>
        </div>

        <!-- Tab: Items -->
        <div id="tab-items" class="tab-content active">
            <div class="section-card">
                <div class="section-header">
                    <h2><i class="fas fa-box"></i> Daftar Barang</h2>
                    <button class="btn btn-primary" onclick="openModal('addItemModal')">
                        <i class="fas fa-plus"></i> Tambah Barang
                    </button>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Tgl Ditemukan</th>
                                <th>Waktu</th>
                                <th>Pelapor</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if ($items_result->num_rows > 0):
                                $no = 1;
                                while($item = $items_result->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <?php if($item['image_url']): ?>
                                            <img src="<?php echo $item['image_url']; ?>" alt="Item" style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;">
                                        <?php else: ?>
                                            <div style="width: 40px; height: 40px; background: #f0f0f0; border-radius: 5px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-box" style="color: #999;"></i>
                                            </div>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if($item['category_icon']): ?>
                                        <i class="<?php echo $item['category_icon']; ?>" style="color: #2E5AA7; margin-right: 5px;"></i>
                                    <?php endif; ?>
                                    <?php echo $item['category_name'] ?? '-'; ?>
                                </td>
                                <td><?php echo htmlspecialchars($item['location_found']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($item['date_found'])); ?></td>
                                <td><?php echo $item['time_found'] ?? '-'; ?></td>
                                <td><?php echo $item['reporter_name'] ?? '-'; ?></td>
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
                                <td>
                                    <div class="action-btns">
                                        <button class="action-btn edit-btn" onclick="editItem(<?php echo $item['id']; ?>, this)" title="Edit Barang">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn delete-btn" onclick="deleteItem(<?php echo $item['id']; ?>)" title="Hapus Barang">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <button class="action-btn view-btn" onclick="viewItem(<?php echo $item['id']; ?>)" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 30px;">
                                    <i class="fas fa-box-open" style="font-size: 48px; color: #ccc; margin-bottom: 10px; display: block;"></i>
                                    <p style="color: #999;">Belum ada barang</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Categories -->
        <div id="tab-categories" class="tab-content">
            <div class="section-card">
                <div class="section-header">
                    <h2><i class="fas fa-tags"></i> Manajemen Kategori</h2>
                    <button class="btn btn-primary" onclick="openModal('addCategoryModal')">
                        <i class="fas fa-plus"></i> Tambah Kategori
                    </button>
                </div>
                
                <!-- Category Grid -->
                <div class="category-grid">
                    <?php 
                    $categories_result->data_seek(0);
                    while($cat = $categories_result->fetch_assoc()): 
                    ?>
                    <div class="category-card">
                        <div class="category-actions">
                            <button class="action-btn edit-btn" onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>', '<?php echo addslashes($cat['description']); ?>', '<?php echo $cat['icon']; ?>')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if($cat['item_count'] == 0): ?>
                            <button class="action-btn delete-btn" onclick="deleteCategory(<?php echo $cat['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="category-icon">
                            <i class="<?php echo $cat['icon'] ?? 'fas fa-tag'; ?>"></i>
                        </div>
                        <div class="category-name"><?php echo htmlspecialchars($cat['name']); ?></div>
                        <div class="category-desc"><?php echo htmlspecialchars($cat['description']); ?></div>
                        <div class="category-stats">
                            <i class="fas fa-box"></i> <?php echo $cat['item_count']; ?> barang
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Barang -->
    <div class="modal" id="addItemModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Tambah Barang Baru</h2>
                <button class="close-btn" onclick="closeModal('addItemModal')">&times;</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Barang</label>
                    <input type="text" name="name" required placeholder="Masukkan nama barang">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="category_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php 
                            $categories_result->data_seek(0);
                            while($cat = $categories_result->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo $cat['name']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Ditemukan</label>
                        <input type="date" name="date_found" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Waktu Ditemukan (opsional)</label>
                        <input type="time" name="time_found">
                    </div>
                    
                    <div class="form-group">
                        <label>Lokasi Ditemukan</label>
                        <input type="text" name="location_found" required placeholder="Contoh: Stasiun Gambir, Peron 3">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" rows="3" required placeholder="Jelaskan detail barang..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Foto Barang (opsional)</label>
                    <input type="file" name="image" accept="image/*">
                    <small>Format: JPG, PNG. Maks 2MB</small>
                </div>
                
                <button type="submit" name="add_item" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Simpan Barang
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Edit Barang -->
    <div class="modal" id="editItemModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Barang</h2>
                <button class="close-btn" onclick="closeModal('editItemModal')">&times;</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="editItemForm">
                <input type="hidden" name="item_id" id="edit_item_id">
                <input type="hidden" name="existing_image" id="edit_existing_image">
                
                <div class="form-group">
                    <label>Nama Barang</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="category_id" id="edit_category_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php 
                            $categories_result->data_seek(0);
                            while($cat = $categories_result->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo $cat['name']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit_status" required>
                            <option value="available">Tersedia</option>
                            <option value="claimed">Diklaim</option>
                            <option value="verified">Terverifikasi</option>
                            <option value="returned">Dikembalikan</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tanggal Ditemukan</label>
                        <input type="date" name="date_found" id="edit_date_found" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Waktu Ditemukan</label>
                        <input type="time" name="time_found" id="edit_time_found">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Lokasi Ditemukan</label>
                    <input type="text" name="location_found" id="edit_location_found" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" id="edit_description" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Foto Barang Saat Ini</label>
                    <div id="current_image_container" class="current-image">
                        <!-- Akan diisi oleh JavaScript -->
                    </div>
                    
                    <label>Ganti Foto (opsional)</label>
                    <input type="file" name="image" accept="image/*">
                    <small>Kosongkan jika tidak ingin mengubah foto</small>
                </div>
                
                <button type="submit" name="update_item" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Update Barang
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Kategori -->
    <div class="modal" id="addCategoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Tambah Kategori Baru</h2>
                <button class="close-btn" onclick="closeModal('addCategoryModal')">&times;</button>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nama Kategori</label>
                    <input type="text" name="cat_name" required placeholder="Contoh: Elektronik">
                </div>
                
                <div class="form-group">
                    <label>Ikon (Font Awesome)</label>
                    <input type="text" name="cat_icon" placeholder="Contoh: fas fa-mobile-alt">
                    <small>Ketik <a href="https://fontawesome.com/icons" target="_blank">Font Awesome</a> class</small>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="cat_description" rows="3" placeholder="Jelaskan kategori ini..."></textarea>
                </div>
                
                <button type="submit" name="add_category" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Simpan Kategori
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Edit Kategori -->
    <div class="modal" id="editCategoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Kategori</h2>
                <button class="close-btn" onclick="closeModal('editCategoryModal')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="cat_id" id="edit_cat_id">
                
                <div class="form-group">
                    <label>Nama Kategori</label>
                    <input type="text" name="cat_name" id="edit_cat_name" required>
                </div>
                
                <div class="form-group">
                    <label>Ikon (Font Awesome)</label>
                    <input type="text" name="cat_icon" id="edit_cat_icon" placeholder="Contoh: fas fa-mobile-alt">
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="cat_description" id="edit_cat_description" rows="3"></textarea>
                </div>
                
                <button type="submit" name="update_category" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Update Kategori
                </button>
            </form>
        </div>
    </div>

    <!-- Modal View Barang (DETAIL BARANG) -->
    <div class="modal" id="viewItemModal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2><i class="fas fa-eye"></i> Detail Barang</h2>
                <button class="close-btn" onclick="closeModal('viewItemModal')">&times;</button>
            </div>
            
            <div id="viewItemContent" class="detail-container">
                <!-- Content akan diisi oleh JavaScript -->
            </div>
        </div>
    </div>

    <script>
        // Data barang dari PHP untuk view detail
        const itemsData = <?php 
            $items_result->data_seek(0);
            $items_array = [];
            while($item = $items_result->fetch_assoc()) {
                $items_array[] = $item;
            }
            echo json_encode($items_array); 
        ?>;

        // Tab functionality
        function openTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.getElementById('tab-' + tabName).classList.add('active');
            
            const tabs = document.querySelectorAll('.tab');
            for (let tab of tabs) {
                if (tab.textContent.includes(tabName === 'items' ? 'Barang' : 'Kategori')) {
                    tab.classList.add('active');
                }
            }
            
            window.location.hash = tabName;
        }

        // Check URL hash on page load
        window.onload = function() {
            if (window.location.hash === '#categories') {
                openTab('categories');
            } else {
                openTab('items');
            }
            
            // Set today's date
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.querySelector('input[name="date_found"]');
            if (dateInput) {
                dateInput.value = today;
            }
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // EDIT ITEM FUNCTION
        function editItem(id, button) {
            // Tampilkan loading pada tombol
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;
            
            // Buka modal edit terlebih dahulu
            openModal('editItemModal');
            
            // Fetch data barang via AJAX
            fetch('admin-items.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'get_item=1&item_id=' + id
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Data received:', data);
                
                // Isi form dengan data yang didapat
                document.getElementById('edit_item_id').value = data.id || '';
                document.getElementById('edit_name').value = data.name || '';
                document.getElementById('edit_category_id').value = data.category_id || '';
                document.getElementById('edit_status').value = data.status || 'available';
                document.getElementById('edit_date_found').value = data.date_found || '';
                document.getElementById('edit_time_found').value = data.time_found || '';
                document.getElementById('edit_location_found').value = data.location_found || '';
                document.getElementById('edit_description').value = data.description || '';
                document.getElementById('edit_existing_image').value = data.image_url || '';
                
                // Tampilkan gambar saat ini
                const imgContainer = document.getElementById('current_image_container');
                if (data.image_url) {
                    imgContainer.innerHTML = `
                        <img src="${data.image_url}" alt="Current item" style="max-width: 200px; max-height: 200px; border-radius: 10px; margin-bottom: 10px;">
                        <p style="color: #666; font-size: 0.9rem;">Foto saat ini</p>
                    `;
                } else {
                    imgContainer.innerHTML = '<p style="color: #999;">Tidak ada foto</p>';
                }
                
                // Kembalikan tombol ke keadaan semula
                button.innerHTML = originalText;
                button.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal memuat data barang: ' + error.message);
                closeModal('editItemModal');
                
                // Kembalikan tombol ke keadaan semula
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }

        // DELETE ITEM
        function deleteItem(id) {
            if (confirm('Apakah Anda yakin ingin menghapus barang ini?')) {
                window.location.href = 'admin-items.php?delete=' + id;
            }
        }

        // VIEW ITEM DETAIL
        function viewItem(id) {
            const item = itemsData.find(i => i.id == id);
            
            if (!item) {
                alert('Data barang tidak ditemukan');
                return;
            }

            // Format status
            let statusText = '';
            let statusClass = '';
            if (item.status == 'available') {
                statusText = 'Tersedia';
                statusClass = 'status-available';
            } else if (item.status == 'claimed') {
                statusText = 'Diklaim';
                statusClass = 'status-claimed';
            } else if (item.status == 'verified') {
                statusText = 'Terverifikasi';
                statusClass = 'status-verified';
            } else if (item.status == 'returned') {
                statusText = 'Dikembalikan';
                statusClass = 'status-returned';
            }

            // Format tanggal
            const dateFound = new Date(item.date_found).toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            const dateReported = new Date(item.created_at).toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            // Buat HTML detail
            let html = `
                <div class="detail-header">
                    <h3>${escapeHtml(item.name)}</h3>
                    <span class="badge ${statusClass}">${statusText}</span>
                </div>

                <div class="detail-section">
                    <h4><i class="fas fa-info-circle"></i> Informasi Barang</h4>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label><i class="fas fa-tag"></i> Kategori</label>
                            <p><i class="${item.category_icon || 'fas fa-box'}" style="color: #2E5AA7;"></i> ${escapeHtml(item.category_name || 'Tidak ada kategori')}</p>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-calendar-alt"></i> Tanggal Ditemukan</label>
                            <p>${dateFound}</p>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-clock"></i> Waktu Ditemukan</label>
                            <p>${item.time_found || '-'}</p>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-map-marker-alt"></i> Lokasi</label>
                            <p>${escapeHtml(item.location_found)}</p>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h4><i class="fas fa-align-left"></i> Deskripsi</h4>
                    <div class="detail-description">
                        ${escapeHtml(item.description).replace(/\n/g, '<br>')}
                    </div>
                </div>

                <div class="detail-section">
                    <h4><i class="fas fa-user"></i> Informasi Pelapor</h4>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label><i class="fas fa-user-circle"></i> Nama</label>
                            <p>${escapeHtml(item.reporter_name || 'Tidak diketahui')}</p>
                        </div>
                        <div class="detail-item">
                            <label><i class="fas fa-clock"></i> Dilaporkan Pada</label>
                            <p>${dateReported}</p>
                        </div>
                    </div>
                </div>
            `;

            // Tambahkan foto jika ada
            if (item.image_url) {
                html += `
                    <div class="detail-section">
                        <h4><i class="fas fa-image"></i> Foto Barang</h4>
                        <img src="${escapeHtml(item.image_url)}" alt="Foto Barang" class="detail-image">
                    </div>
                `;
            }

            // Tambahkan tombol aksi
            html += `
                <div class="action-buttons">
                    <button onclick="editItemFromView(${item.id})" class="btn btn-success">
                        <i class="fas fa-edit"></i> Edit Barang
                    </button>
                    <button onclick="deleteItem(${item.id})" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Hapus Barang
                    </button>
                    <button onclick="closeModal('viewItemModal')" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Tutup
                    </button>
                </div>
            `;

            document.getElementById('viewItemContent').innerHTML = html;
            openModal('viewItemModal');
        }

        // Edit dari view modal
        function editItemFromView(id) {
            closeModal('viewItemModal');
            // Cari tombol edit yang sesuai di tabel
            const editButtons = document.querySelectorAll('.edit-btn');
            for (let btn of editButtons) {
                if (btn.getAttribute('onclick').includes(id)) {
                    setTimeout(() => {
                        editItem(id, btn);
                    }, 300);
                    break;
                }
            }
        }

        // Escape HTML untuk keamanan
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Category functions
        function editCategory(id, name, description, icon) {
            document.getElementById('edit_cat_id').value = id;
            document.getElementById('edit_cat_name').value = name;
            document.getElementById('edit_cat_description').value = description;
            document.getElementById('edit_cat_icon').value = icon || '';
            openModal('editCategoryModal');
        }

        function deleteCategory(id) {
            if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
                window.location.href = 'admin-items.php?delete_category=' + id + '#categories';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }

        // Preview image before upload
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        console.log('Image selected');
                    }
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });
    </script>
</body>
</html>