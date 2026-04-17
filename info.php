<?php
session_start();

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

// Data FAQ berdasarkan kategori dengan tema CommuterLink
$faq_categories = [
    'umum' => [
        'name' => 'Umum',
        'icon' => 'fas fa-info-circle',
        'questions' => [
            [
                'q' => 'Apa itu CommuterLink Nusantara?',
                'a' => 'CommuterLink Nusantara adalah platform yang membantu menghubungkan barang-barang yang tertinggal di kereta api dan stasiun dengan pemiliknya. Kami bekerja sama dengan PT KAI dan stasiun-stasiun besar di seluruh Indonesia untuk memudahkan pencarian barang hilang.'
            ],
            [
                'q' => 'Apakah layanan ini gratis?',
                'a' => 'Ya, layanan CommuterLink Nusantara 100% gratis untuk semua pengguna. Tidak ada biaya yang dikenakan untuk mencari barang, mengajukan klaim, atau mengambil barang yang ditemukan.'
            ],
            [
                'q' => 'Siapa yang bisa menggunakan layanan ini?',
                'a' => 'Semua orang bisa menggunakan layanan ini, baik penumpang kereta api, pengunjung stasiun, maupun masyarakat umum yang kehilangan atau menemukan barang di area stasiun dan kereta.'
            ],
            [
                'q' => 'Bagaimana cara memulai?',
                'a' => 'Anda perlu melakukan registrasi akun terlebih dahulu. Setelah login, Anda bisa langsung mencari barang hilang atau melaporkan barang temuan.'
            ],
            [
                'q' => 'Apakah saya perlu aplikasi khusus?',
                'a' => 'Tidak, Anda hanya perlu browser web dan koneksi internet. Website kami responsif dan bisa diakses dari smartphone, tablet, atau komputer.'
            ]
        ]
    ],
    'klaim' => [
        'name' => 'Proses Klaim',
        'icon' => 'fas fa-hand-paper',
        'questions' => [
            [
                'q' => 'Bagaimana cara mengklaim barang?',
                'a' => '1. Login ke akun Anda\n2. Cari barang yang ingin diklaim\n3. Klik tombol "Ajukan Klaim"\n4. Isi formulir klaim dengan lengkap\n5. Upload bukti kepemilikan\n6. Tunggu verifikasi dari admin'
            ],
            [
                'q' => 'Berapa lama proses verifikasi klaim?',
                'a' => 'Proses verifikasi biasanya memakan waktu 1-3 hari kerja. Jika dokumen lengkap dan valid, bisa lebih cepat. Anda akan mendapat notifikasi melalui email dan dashboard.'
            ],
            [
                'q' => 'Dokumen apa saja yang diperlukan untuk klaim?',
                'a' => 'Dokumen yang diperlukan:\n- KTP/SIM/Paspor yang masih berlaku\n- Bukti kepemilikan barang (foto barang, struk pembelian, garansi, dll)\n- Tiket kereta (jika ada)\n- Surat pernyataan kepemilikan (akan diberikan saat proses)'
            ],
            [
                'q' => 'Bagaimana jika saya lupa membawa dokumen?',
                'a' => 'Anda tetap bisa mengajukan klaim online, dokumen bisa diupload dalam format foto/PDF. Jika dokumen tidak lengkap, admin akan meminta kelengkapan melalui email.'
            ],
            [
                'q' => 'Apakah bisa orang lain mengambil barang atas nama saya?',
                'a' => 'Bisa, dengan syarat membawa surat kuasa bermaterai, fotokopi KTP pemilik, dan KTP asli yang mengambil. Proses ini harus diverifikasi oleh admin.'
            ]
        ]
    ],
    'penemuan' => [
        'name' => 'Penemuan Barang',
        'icon' => 'fas fa-box-open',
        'questions' => [
            [
                'q' => 'Saya menemukan barang di kereta, apa yang harus dilakukan?',
                'a' => 'Jika Anda menemukan barang di kereta atau stasiun:\n1. Laporkan melalui website dengan klik "Lapor Kehilangan"\n2. Isi informasi lengkap (nama barang, lokasi, waktu, deskripsi)\n3. Upload foto barang jika memungkinkan\n4. Serahkan barang ke petugas stasiun terdekat'
            ],
            [
                'q' => 'Apakah saya bisa menyimpan barang temuan?',
                'a' => 'Tidak, barang temuan harus dilaporkan dan diserahkan ke petugas stasiun. Menyimpan barang temuan tanpa melaporkan bisa dianggap sebagai tindakan melanggar hukum.'
            ],
            [
                'q' => 'Apakah ada reward untuk penemu?',
                'a' => 'Sistem kami tidak menyediakan reward wajib, namun beberapa pemilik barang mungkin memberikan apresiasi secara sukarela. Yang terpenting adalah niat baik membantu sesama.'
            ],
            [
                'q' => 'Bagaimana jika barang yang saya temukan tidak ada pemiliknya?',
                'a' => 'Barang akan disimpan selama 30 hari. Jika tidak ada yang mengklaim, barang akan diserahkan ke pihak berwenang atau dilelang sesuai prosedur yang berlaku.'
            ]
        ]
    ],
    'keamanan' => [
        'name' => 'Keamanan & Privasi',
        'icon' => 'fas fa-shield-alt',
        'questions' => [
            [
                'q' => 'Apakah data pribadi saya aman?',
                'a' => 'Ya, data pribadi Anda dilindungi dan tidak akan dibagikan kepada pihak ketiga tanpa izin. Kami menggunakan enkripsi SSL untuk keamanan data.'
            ],
            [
                'q' => 'Bagaimana mencegah klaim palsu?',
                'a' => 'Kami memiliki sistem verifikasi ketat. Setiap klaim harus menyertakan bukti kepemilikan yang valid. Admin akan memeriksa keaslian dokumen sebelum menyetujui klaim.'
            ],
            [
                'q' => 'Apa yang harus dilakukan jika ada yang mencoba menipu?',
                'a' => 'Segera laporkan ke admin melalui email support@commuterlink.com atau telepon (021) 1234-5678. Sertakan bukti percakapan atau transaksi mencurigakan.'
            ],
            [
                'q' => 'Apakah ada sanksi untuk klaim palsu?',
                'a' => 'Ya, pengguna yang terbukti melakukan klaim palsu akan diblokir permanen dari sistem dan datanya akan dilaporkan ke pihak berwajib.'
            ]
        ]
    ],
    'teknis' => [
        'name' => 'Teknis & Akun',
        'icon' => 'fas fa-cog',
        'questions' => [
            [
                'q' => 'Saya lupa password, bagaimana cara reset?',
                'a' => 'Klik "Lupa Password" di halaman login, masukkan email Anda, dan ikuti instruksi yang dikirim ke email. Link reset password akan dikirim dalam 1x24 jam.'
            ],
            [
                'q' => 'Bagaimana cara mengubah email atau nomor telepon?',
                'a' => 'Login ke akun, masuk ke halaman Profil, klik "Edit Profil". Ubah data yang diperlukan dan simpan. Untuk keamanan, Anda mungkin perlu verifikasi ulang.'
            ],
            [
                'q' => 'Mengapa notifikasi tidak masuk?',
                'a' => 'Cek folder spam di email Anda. Pastikan email yang didaftarkan benar. Jika masih belum masuk, hubungi support untuk bantuan.'
            ],
            [
                'q' => 'Apakah bisa menghapus akun?',
                'a' => 'Ya, hubungi admin melalui email dengan subjek "Hapus Akun" dan sertakan alasan. Akun akan dihapus dalam 3x24 jam setelah verifikasi.'
            ]
        ]
    ],
    'lokasi' => [
        'name' => 'Lokasi & Stasiun',
        'icon' => 'fas fa-train',
        'questions' => [
            [
                'q' => 'Stasiun apa saja yang bekerja sama?',
                'a' => 'Kami bekerja sama dengan seluruh stasiun besar di Indonesia termasuk Gambir, Bandung, Yogyakarta, Surabaya Pasar Turi, Medan, Semarang Tawang, Malang, dan masih banyak lagi. Daftar lengkap bisa dilihat di halaman Stasiun.'
            ],
            [
                'q' => 'Bagaimana jika barang hilang di kereta?',
                'a' => 'Laporkan dengan menyebutkan nomor kereta, gerbong, dan kursi. Petugas akan mengecek di kereta dan stasiun tujuan.'
            ],
            [
                'q' => 'Di mana lokasi pengambilan barang?',
                'a' => 'Barang bisa diambil di kantor CommuterLink Nusantara stasiun tempat barang ditemukan. Untuk koordinasi lebih lanjut, admin akan menghubungi Anda.'
            ],
            [
                'q' => 'Apakah barang bisa dikirim ke luar kota?',
                'a' => 'Untuk kasus tertentu, barang bisa dikirim dengan biaya ditanggung pemilik. Proses ini harus disetujui oleh admin dan pemilik barang.'
            ]
        ]
    ]
];

// Handle pencarian
$search_query = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
$selected_category = isset($_GET['category']) ? $_GET['category'] : '';

// Filter FAQ berdasarkan pencarian dan kategori
$filtered_faq = [];
foreach ($faq_categories as $cat_key => $category) {
    if ($selected_category && $selected_category !== $cat_key) {
        continue;
    }
    
    $filtered_questions = [];
    foreach ($category['questions'] as $faq) {
        if ($search_query) {
            if (strpos(strtolower($faq['q']), $search_query) !== false || 
                strpos(strtolower($faq['a']), $search_query) !== false) {
                $filtered_questions[] = $faq;
            }
        } else {
            $filtered_questions = $category['questions'];
            break;
        }
    }
    
    if ($search_query) {
        if (!empty($filtered_questions)) {
            $filtered_faq[$cat_key] = [
                'name' => $category['name'],
                'icon' => $category['icon'],
                'questions' => $filtered_questions
            ];
        }
    } else {
        $filtered_faq[$cat_key] = $category;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Info & Bantuan - CommuterLink Nusantara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Info Page Specific Styles - CommuterLink Theme */
        .info-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .info-header h1 {
            font-size: 2.5rem;
            color: #2E5AA7;
            margin-bottom: 1rem;
        }

        .info-header h1 i {
            color: #FFCE2B;
            margin-right: 0.5rem;
        }

        .info-header p {
            color: #666;
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .info-search {
            background: white;
            border-radius: 50px;
            padding: 0.5rem;
            display: flex;
            max-width: 500px;
            margin: 2rem auto 0;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .info-search input {
            flex: 1;
            border: none;
            padding: 1rem 1.5rem;
            font-size: 1rem;
            outline: none;
            border-radius: 50px;
        }

        .info-search input:focus {
            box-shadow: 0 0 0 3px rgba(46, 90, 167, 0.1);
        }

        .info-search button {
            background: linear-gradient(45deg, #2E5AA7, #86CCFF);
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            color: white;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-search button:hover {
            transform: scale(1.05);
        }

        .category-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .category-tab {
            padding: 0.8rem 1.5rem;
            border: 2px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.1);
            color: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .category-tab:hover,
        .category-tab.active {
            background: white;
            color: #2E5AA7;
            transform: translateY(-2px);
            border-color: white;
        }

        .category-tab i {
            font-size: 1rem;
        }

        .faq-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .faq-category {
            margin-bottom: 3rem;
        }

        .faq-category:last-child {
            margin-bottom: 0;
        }

        .category-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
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
        }

        .category-title h2 {
            color: #2E5AA7;
            font-size: 1.8rem;
        }

        .faq-grid {
            display: grid;
            gap: 1rem;
        }

        .faq-item {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .faq-item:hover {
            box-shadow: 0 5px 20px rgba(46, 90, 167, 0.1);
        }

        .faq-question {
            padding: 1.2rem 1.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 1rem;
            background: white;
            transition: background 0.3s ease;
        }

        .faq-question:hover {
            background: #f8f9fa;
        }

        .faq-question i {
            color: #2E5AA7;
            transition: transform 0.3s ease;
        }

        .faq-question.active i {
            transform: rotate(90deg);
        }

        .faq-question h4 {
            flex: 1;
            color: #333;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: #f8f9fa;
        }

        .faq-answer.active {
            max-height: 500px;
        }

        .faq-answer p {
            padding: 1.5rem;
            color: #666;
            line-height: 1.8;
            white-space: pre-line;
        }

        .contact-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .contact-section h2 {
            color: #2E5AA7;
            font-size: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .contact-card {
            text-align: center;
            padding: 2rem;
            background: rgba(255,255,255,0.5);
            border-radius: 15px;
            transition: transform 0.3s ease;
        }

        .contact-card:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: 0 10px 30px rgba(46, 90, 167, 0.1);
        }

        .contact-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 1.8rem;
        }

        .contact-card h3 {
            color: #2E5AA7;
            font-size: 1.3rem;
            margin-bottom: 1rem;
        }

        .contact-card p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 0.5rem;
        }

        .contact-card .contact-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
            margin: 0.5rem 0;
            color: #2E5AA7;
            font-weight: 500;
        }

        .contact-card .contact-detail i {
            width: 20px;
            color: #86CCFF;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .social-links a {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: transform 0.3s ease;
            font-size: 1.3rem;
        }

        .social-links a:hover {
            transform: translateY(-5px);
        }

        .no-result {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 15px;
            color: #999;
        }

        .no-result i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
            color: #86CCFF;
        }

        .no-result h3 {
            color: #2E5AA7;
        }

        @media (max-width: 768px) {
            .logo-image {
                width: 200px;
                height: 200px;
                object-fit: contain;
                display: block;
            }

            .info-header h1 {
                font-size: 2rem;
            }
            
            .category-title h2 {
                font-size: 1.5rem;
            }
            
            .faq-question h4 {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
            <img src="uploads/logo/logo.png" alt="CommuterLink Nusantara" class="logo-image">
        <div class="nav-links">
            <a href="index.php">Beranda</a>
            <a href="info.php" class="active">Info & Bantuan</a>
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
                    
                    <a href="logout.php" class="logout-btn">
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
        <!-- Info Header -->
        <div class="info-header">
            <h1>
                <i class="fas fa-info-circle"></i>
                Informasi & Bantuan
            </h1>
            <p>Temukan jawaban atas pertanyaan Anda, hubungi kami, atau pelajari lebih lanjut tentang layanan CommuterLink Nusantara</p>
            
            <!-- Search Form -->
            <form method="GET" action="info.php" class="info-search">
                <input type="text" name="search" placeholder="Cari pertanyaan..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit">
                    <i class="fas fa-search"></i> Cari
                </button>
            </form>
        </div>

        <!-- Category Tabs -->
        <div class="category-tabs">
            <a href="info.php" class="category-tab <?php echo !$selected_category ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> Semua
            </a>
            <?php foreach($faq_categories as $key => $category): ?>
            <a href="info.php?category=<?php echo $key; ?><?php echo $search_query ? '&search='.urlencode($search_query) : ''; ?>" 
               class="category-tab <?php echo $selected_category === $key ? 'active' : ''; ?>">
                <i class="<?php echo $category['icon']; ?>"></i> <?php echo $category['name']; ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <?php if(empty($filtered_faq)): ?>
                <div class="no-result">
                    <i class="fas fa-search"></i>
                    <h3>Tidak ditemukan pertanyaan</h3>
                    <p>Coba kata kunci lain atau pilih kategori berbeda</p>
                </div>
            <?php else: ?>
                <?php foreach($filtered_faq as $cat_key => $category): ?>
                <div class="faq-category">
                    <div class="category-title">
                        <div class="category-icon">
                            <i class="<?php echo $category['icon']; ?>"></i>
                        </div>
                        <h2><?php echo $category['name']; ?></h2>
                    </div>
                    
                    <div class="faq-grid">
                        <?php foreach($category['questions'] as $index => $faq): ?>
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                <i class="fas fa-chevron-right"></i>
                                <h4><?php echo $faq['q']; ?></h4>
                            </div>
                            <div class="faq-answer">
                                <p><?php echo nl2br($faq['a']); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Contact Section -->
        <div class="contact-section">
            <h2>Hubungi Kami</h2>
            <div class="contact-grid">
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3>Email</h3>
                    <p>Kirim pesan atau pertanyaan via email</p>
                    <div class="contact-detail">
                        <i class="fas fa-envelope"></i>
                        <span>support@commuterlink.com</span>
                    </div>
                    <div class="contact-detail">
                        <i class="fas fa-clock"></i>
                        <span>24/7</span>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <h3>Telepon</h3>
                    <p>Hubungi customer service kami</p>
                    <div class="contact-detail">
                        <i class="fas fa-phone"></i>
                        <span>(021) 1234-5678</span>
                    </div>
                    <div class="contact-detail">
                        <i class="fas fa-clock"></i>
                        <span>Senin - Jumat, 08:00 - 20:00</span>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3>Kantor Pusat</h3>
                    <p>Kunjungi kantor kami</p>
                    <div class="contact-detail">
                        <i class="fas fa-map-pin"></i>
                        <span>Jl. Stasiun Gambir No. 123, Jakarta Pusat</span>
                    </div>
                    <div class="contact-detail">
                        <i class="fas fa-clock"></i>
                        <span>Senin - Jumat, 09:00 - 17:00</span>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>Live Chat</h3>
                    <p>Chat langsung dengan customer service</p>
                    <button class="claim-btn" style="width: auto; margin-top: 1rem; background: linear-gradient(45deg, #2E5AA7, #86CCFF);" onclick="alert('Fitur live chat akan segera hadir!')">
                        <i class="fas fa-comment"></i> Mulai Chat
                    </button>
                </div>
            </div>
            
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-telegram"></i></a>
            </div>
        </div>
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
        // Toggle FAQ
        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('i');
            
            // Toggle active class on question
            element.classList.toggle('active');
            
            // Toggle answer visibility
            if (answer.classList.contains('active')) {
                answer.classList.remove('active');
            } else {
                answer.classList.add('active');
            }
        }

        // Auto-expand FAQ if search query matches
        document.addEventListener('DOMContentLoaded', function() {
            const searchParams = new URLSearchParams(window.location.search);
            const searchQuery = searchParams.get('search');
            
            if (searchQuery) {
                // Highlight search terms and expand matching FAQs
                document.querySelectorAll('.faq-item').forEach(item => {
                    const question = item.querySelector('h4').textContent.toLowerCase();
                    const answer = item.querySelector('p').textContent.toLowerCase();
                    
                    if (question.includes(searchQuery.toLowerCase()) || 
                        answer.includes(searchQuery.toLowerCase())) {
                        const qElement = item.querySelector('.faq-question');
                        const answerElement = item.querySelector('.faq-answer');
                        
                        qElement.classList.add('active');
                        answerElement.classList.add('active');
                    }
                });
            }
        });
    </script>
</body>
</html>