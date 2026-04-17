<?php
session_start();
require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = mysqli_real_escape_string($db, $_POST['username']);
    $password = $_POST['password'];
    
    $query = "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['role'] = $row['role'];
            
            // Update last login
            $update = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $stmt2 = $db->prepare($update);
            $stmt2->bind_param("i", $row['id']);
            $stmt2->execute();

            if ($row['role'] == 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: index.php");
            }
            exit();
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username atau email tidak ditemukan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CommuterLink Nusantara</title>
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
            background: linear-gradient(135deg, #2E5AA7 0%, #86CCFF 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(46, 90, 167, 0.3);
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

.logo-image {
    width: 380px;
    height: 380px;
    object-fit: contain;
    display: block;
}

        .logo i {
            font-size: 2.2rem;
            color: #F8E6A0;
            background: none;
            -webkit-text-fill-color: #F8E6A0;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .logo-main {
            font-size: 1.6rem;
            font-weight: 700;
            background: linear-gradient(45deg, #2E5AA7, #86CCFF);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo-sub {
            font-size: 0.65rem;
            font-weight: 400;
            color: #86CCFF;
            letter-spacing: 1px;
        }

        h2 {
            text-align: center;
            color: #2E5AA7;
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: #fee;
            color: #DE1212;
            border: 1px solid #fcc;
            font-size: 0.95rem;
        }

        .alert i {
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: #2E5AA7;
            margin-right: 0.5rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.9rem 1rem;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #86CCFF;
            box-shadow: 0 0 0 3px rgba(134, 204, 255, 0.2);
        }

        .form-group input::placeholder {
            color: #aaa;
            font-size: 0.9rem;
        }

        .password-input {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #999;
            font-size: 1.1rem;
            transition: color 0.3s ease;
        }

        .toggle-password:hover {
            color: #2E5AA7;
        }

        .btn-login {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(45deg, #2E5AA7, #86CCFF);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 1rem 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(46, 90, 167, 0.3);
        }

        .btn-login i {
            font-size: 1.1rem;
        }

        .links {
            text-align: center;
        }

        .links a {
            color: #2E5AA7;
            text-decoration: none;
            font-size: 0.95rem;
            transition: color 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .links a:hover {
            color: #86CCFF;
            text-decoration: underline;
        }

        .register-link {
            margin: 1rem 0;
            padding: 1rem 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }

        .register-link span {
            color: #666;
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            color: #666 !important;
            margin-top: 0.5rem;
        }

        .back-home:hover {
            color: #2E5AA7 !important;
        }

        /* Role info */
        .role-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .role-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .role-icon.admin {
            background: #fee;
            color: #DE1212;
        }

        .role-icon.user {
            background: #e3fcef;
            color: #00b894;
        }

        .role-text {
            flex: 1;
        }

        .role-text h4 {
            color: #2E5AA7;
            font-size: 0.95rem;
            margin-bottom: 0.2rem;
        }

        .role-text p {
            color: #666;
            font-size: 0.85rem;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-container {
                padding: 1.5rem;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            .logo i {
                font-size: 1.8rem;
            }
            
            .logo-main {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="uploads/logo/logo.png" alt="CommuterLink Nusantara" class="logo-image">
        <h2>Welcome Back!</h2>
        <p class="subtitle">Silakan login ke akun Anda</p>
        
        <?php if($error): ?>
        <div class="alert">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>
                    <i class="fas fa-user"></i>
                    Username atau Email
                </label>
                <input type="text" name="username" required placeholder="Masukkan username atau email" 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label>
                    <i class="fas fa-lock"></i>
                    Password
                </label>
                <div class="password-input">
                    <input type="password" name="password" id="password" required placeholder="Masukkan password">
                    <button type="button" class="toggle-password" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" name="login" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
            
            <div class="links">
                <a href="forgot-password.php">
                    <i class="fas fa-question-circle"></i> Lupa Password?
                </a>
                
                <div class="register-link">
                    <span>Belum punya akun? </span>
                    <a href="register.php">
                        Daftar Sekarang <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <a href="index.php" class="back-home">
                    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
                </a>
            </div>
        </form>
    </div>
    
    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = event.currentTarget.querySelector('i');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>