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

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// ========== GET ITEMS FROM DATABASE ==========
$items = [];
$query = "SELECT i.*, c.name as category_name, c.icon as category_icon
          FROM items i 
          LEFT JOIN categories c ON i.category_id = c.id 
          WHERE i.status = 'available' 
          ORDER BY i.created_at DESC 
          LIMIT 12";
$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

// If no items in database, use sample data with images
if (empty($items)) {
    $items = [
        [
            'id' => 1,
            'name' => "Samsung Galaxy S23 Ultra",
            'category_name' => "Elektronik",
            'category_icon' => "fas fa-mobile-alt",
            'location_found' => "Gerbong 3 (Bisnis), Stasiun Gambir",
            'date_found' => "2024-01-15",
            'description' => "Smartphone Samsung Galaxy S23 Ultra warna hitam, dengan case transparan dan screen protector.",
            'image_url' => "https://images.samsung.com/is/image/samsung/p6pim/id/2302/gallery/id-galaxy-s23-ultra-5g-s918-sm-s918bzgdhid-535308401?$650_519_PNG$"
        ],
        [
            'id' => 2,
            'name' => "Dompet Kulit Pria",
            'category_name' => "Dompet & Aksesoris",
            'category_icon' => "fas fa-wallet",
            'location_found' => "Gerbong 5 (Ekonomi), Stasiun Bandung",
            'date_found' => "2024-01-16",
            'description' => "Dompet kulit warna coklat merek Eiger, berisi KTP a.n. Budi Santoso, kartu ATM BCA.",
            'image_url' => "https://images.tokopedia.net/img/cache/700/product-1/2020/6/11/8624808/8624808_25f67d2c-ba3f-4325-89d3-19b55b7c14d5.jpg"
        ],
        [
            'id' => 3,
            'name' => "Jaket Hoodie Supreme",
            'category_name' => "Pakaian & Perlengkapan",
            'category_icon' => "fas fa-tshirt",
            'location_found' => "Gerbong 2 (Eksekutif), Stasiun Yogyakarta",
            'date_found' => "2024-01-17",
            'description' => "Jaket hoodie warna abu-abu merek Supreme, ukuran L, ada logo di bagian depan",
            'image_url' => "https://images.unsplash.com/photo-1556821840-3a63f95609a7?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8aG9vZGllfGVufDB8fDB8fHww&w=1000&q=80"
        ]
    ];
}

// Get categories for filter
$categories = [];
$cat_query = "SELECT * FROM categories ORDER BY name";
$cat_result = $conn->query($cat_query);
if ($cat_result && $cat_result->num_rows > 0) {
    while($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CommuterLink Nusantara - Temukan Barang Hilangmu di Kereta</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Item Image Styles */
        .item-image {
            height: 200px;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .item-card:hover .item-image img {
            transform: scale(1.1);
        }
        
        .item-image.no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .item-image.no-image i {
            opacity: 0.5;
            color: #F8E6A0;
        }
        
        .item-category {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.95);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #2E5AA7;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 2;
        }
        
        .claim-btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background: linear-gradient(45deg, #2E5AA7, #86CCFF);
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            width: 100%;
            text-align: center;
            text-decoration: none;
            font-size: 0.95rem;
        }
        
        .claim-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 90, 167, 0.4);
        }
        
        .claim-btn i {
            margin-right: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .item-card:hover::after {
                white-space: normal;
                width: 90%;
                text-align: center;
                bottom: 70px;
            }
        }
        
        /* Additional CommuterLink Styles */
        .hero h1 i {
            color: #FFCE2B;
            margin-right: 0.5rem;
        }
        
        .search-container button {
            background: linear-gradient(45deg, #2E5AA7, #86CCFF);
        }
        
        .filter-btn.active {
            background: white;
            color: #2E5AA7;
            border-color: white;
        }
        
        .filter-btn:hover {
            background: white;
            color: #2E5AA7;
        }
        
        .admin-btn {
            background: #2E5AA7;
        }
        
        .admin-btn:hover {
            background: #1e3f73;
        }
        
        .logout-btn {
            background: #DE1212;
        }
        
        .logout-btn:hover {
            background: #b80f0f;
        }
        
        .prompt-login {
            background: linear-gradient(45deg, #2E5AA7, #86CCFF);
        }
        
        .prompt-register {
            color: #2E5AA7;
            border: 2px solid #2E5AA7;
        }
        
        .prompt-register:hover {
            background: #2E5AA7;
            color: white;
        }
        
        .footer a {
            color: #2E5AA7;
        }
        
        .footer a:hover {
            color: #86CCFF;
        }
        
        .user-name i {
            color: #FFCE2B;
        }

        .logo-image {
            width: 200px;
            height: 200px;
            object-fit: contain;
            display: block;
        }

    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
         <img src="uploads/logo/logo.png" alt="CommuterLink Nusantara" class="logo-image">
            </div>
        </a>
        <div class="nav-links">
            <a href="index.php" class="active">Beranda</a>
            <a href="info.php">Info & Bantuan</a>
            <a href="report_lost.php">Lapor Kehilangan</a>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="user-info">
                    <span class="user-name">
                        <i class="fas fa-user-circle"></i>
                        <?php echo $_SESSION['full_name']; ?>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            <span class="admin-badge">ADMIN</span>
                        <?php endif; ?>
                    </span>
                    
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="admin.php" class="admin-btn">
                            <i class="fas fa-cog"></i> Admin Panel
                        </a>
                    <?php else: ?>
                        <a href="profile.php" class="admin-btn" style="background: #2E5AA7;">
                            <i class="fas fa-user"></i> Profil
                        </a>
                    <?php endif; ?>
                    
                    <a href="?logout=1" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="register.php" class="btn-register">
                    <i class="fas fa-user-plus"></i> Register
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container">
        <!-- Hero Section -->
        <div class="hero" id="home">
            <h1>
                <i class="fas fa-train"></i>
                Temukan Barang Hilangmu di Kereta
            </h1>
            <p>CommuterLink Nusantara membantu menghubungkan barang-barang yang tertinggal di kereta dengan pemiliknya. Cari barang hilangmu atau bantu orang lain menemukan barangnya.</p>
            
            <!-- Search Bar -->
            <div class="search-container">
                <input type="text" placeholder="Cari barang hilang..." id="searchInput" onkeyup="searchItems()">
                <button onclick="searchItems()">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section" id="items">
            <button class="filter-btn active" onclick="filterItems('all')">
                <i class="fas fa-list"></i> Semua
            </button>
            <?php if(!empty($categories)): ?>
                <?php foreach($categories as $category): ?>
                <button class="filter-btn" onclick="filterItems('<?php echo strtolower($category['name']); ?>')">
                    <i class="<?php echo $category['icon'] ?? 'fas fa-tag'; ?>"></i> 
                    <?php echo $category['name']; ?>
                </button>
                <?php endforeach; ?>
            <?php else: ?>
                <button class="filter-btn" onclick="filterItems('elektronik')">
                    <i class="fas fa-mobile-alt"></i> Elektronik
                </button>
                <button class="filter-btn" onclick="filterItems('dompet & aksesoris')">
                    <i class="fas fa-wallet"></i> Dompet
                </button>
                <button class="filter-btn" onclick="filterItems('pakaian & perlengkapan')">
                    <i class="fas fa-tshirt"></i> Pakaian
                </button>
            <?php endif; ?>
        </div>

        <!-- Items Grid -->
        <div class="items-grid" id="itemsGrid">
            <?php foreach($items as $item): ?>
            <div class="item-card" data-category="<?php echo strtolower($item['category_name'] ?? 'lainnya'); ?>">
                <div class="item-image <?php echo $item['image_url'] ? '' : 'no-image'; ?>">
                    <?php if($item['image_url']): ?>
                        <img src="<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <?php else: ?>
                        <i class="<?php echo $item['category_icon'] ?? 'fas fa-box'; ?>"></i>
                    <?php endif; ?>
                    <span class="item-category">
                        <i class="<?php echo $item['category_icon'] ?? 'fas fa-tag'; ?>"></i>
                        <?php echo $item['category_name'] ?? 'Lainnya'; ?>
                    </span>
                </div>
                <div class="item-info">
                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                    <div class="item-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars($item['location_found']); ?>
                    </div>
                    <div class="item-date">
                        <i class="far fa-calendar-alt"></i>
                        <?php echo date('d F Y', strtotime($item['date_found'])); ?>
                    </div>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="claim.php?item=<?php echo $item['id']; ?>" class="claim-btn">
                            <i class="fas fa-hand-paper"></i> Ajukan Klaim
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="claim-btn">
                            <i class="fas fa-hand-paper"></i> Login untuk Klaim
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Login Prompt for Non-Logged Users -->
        <?php if(!isset($_SESSION['user_id'])): ?>
        <div class="login-prompt">
            <h3>Ingin Mengklaim Barang?</h3>
            <p>Silakan login atau daftar terlebih dahulu untuk dapat mengajukan klaim barang</p>
            <div class="login-prompt-buttons">
                <a href="login.php" class="prompt-login">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="register.php" class="prompt-register">
                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div style="margin-bottom: 1rem;">
            <i class="fas fa-train"></i> CommuterLink Nusantara &nbsp; | &nbsp;
            <i class="fas fa-envelope"></i> support@commuterlink.com &nbsp; | &nbsp;
            <i class="fas fa-phone"></i> (021) 1234-5678
        </div>
        <div>
            &copy; 2024 CommuterLink Nusantara. All rights reserved.
        </div>
    </div>

    <script>
        // ========== GLOBAL VARIABLES ==========
        let items = <?php echo json_encode($items); ?>;
        let currentUser = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

        // ========== ITEM DISPLAY FUNCTIONS ==========
        function displayItems(itemsToShow) {
            const grid = document.getElementById('itemsGrid');
            if (!grid) return;
            
            grid.innerHTML = '';

            if (itemsToShow.length === 0) {
                grid.innerHTML = `
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem; background: rgba(255,255,255,0.95); border-radius: 20px;">
                        <i class="fas fa-box-open" style="font-size: 4rem; color: #86CCFF; margin-bottom: 1rem;"></i>
                        <h3 style="color: #2E5AA7; margin-bottom: 0.5rem;">Tidak ada barang ditemukan</h3>
                        <p style="color: #666;">Coba kata kunci atau filter lain</p>
                    </div>
                `;
                return;
            }

            itemsToShow.forEach(item => {
                const card = document.createElement('div');
                card.className = 'item-card';
                
                let claimButton = '';
                if (currentUser) {
                    claimButton = `<a href="claim.php?item=${item.id}" class="claim-btn">
                        <i class="fas fa-hand-paper"></i> Ajukan Klaim
                    </a>`;
                } else {
                    claimButton = `<a href="login.php" class="claim-btn">
                        <i class="fas fa-hand-paper"></i> Login untuk Klaim
                    </a>`;
                }
                
                const imageHtml = item.image_url 
                    ? `<img src="${item.image_url}" alt="${item.name}">`
                    : `<i class="${item.category_icon || 'fas fa-box'}"></i>`;
                
                card.innerHTML = `
                    <div class="item-image ${item.image_url ? '' : 'no-image'}">
                        ${imageHtml}
                        <span class="item-category">
                            <i class="${item.category_icon || 'fas fa-tag'}"></i>
                            ${item.category_name || 'Lainnya'}
                        </span>
                    </div>
                    <div class="item-info">
                        <h3>${item.name}</h3>
                        <div class="item-location">
                            <i class="fas fa-map-marker-alt"></i> 
                            ${item.location_found}
                        </div>
                        <div class="item-date">
                            <i class="far fa-calendar-alt"></i> 
                            ${new Date(item.date_found).toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'})}
                        </div>
                        ${claimButton}
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        function filterItems(category) {
            const buttons = document.querySelectorAll('.filter-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            event.currentTarget.classList.add('active');

            let filteredItems;
            if (category === 'all') {
                filteredItems = items;
            } else {
                filteredItems = items.filter(item => 
                    (item.category_name || '').toLowerCase() === category.toLowerCase()
                );
            }
            displayItems(filteredItems);
        }

        function searchItems() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
            
            if (searchTerm === '') {
                displayItems(items);
                return;
            }
            
            const filteredItems = items.filter(item => 
                item.name.toLowerCase().includes(searchTerm) ||
                item.location_found.toLowerCase().includes(searchTerm) ||
                (item.description || '').toLowerCase().includes(searchTerm) ||
                (item.category_name || '').toLowerCase().includes(searchTerm)
            );
            displayItems(filteredItems);
        }

        // ========== SEARCH ON ENTER ==========
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchItems();
                }
            });
        }

        // ========== INITIALIZE ==========
        document.addEventListener('DOMContentLoaded', function() {
            displayItems(items);
            
            // Set active filter
            const allBtn = document.querySelector('.filter-btn[onclick="filterItems(\'all\')"]');
            if (allBtn) allBtn.classList.add('active');
        });
    </script>
</body>
</html>