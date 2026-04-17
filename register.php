<?php
session_start();
require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Proses Registrasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    
    // Validasi input
    $username = mysqli_real_escape_string($db, $_POST['username']);
    $email = mysqli_real_escape_string($db, $_POST['email']);
    $full_name = mysqli_real_escape_string($db, $_POST['full_name']);
    $phone_number = mysqli_real_escape_string($db, $_POST['phone_number']);
    $address = mysqli_real_escape_string($db, $_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi password
    if ($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        $user = new User($db);
        $data = [
            'username' => $username,
            'email' => $email,
            'full_name' => $full_name,
            'phone_number' => $phone_number,
            'address' => $address,
            'password' => $password
        ];
        
        $result = $user->register($data);
        
        if ($result['success']) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - CommuterLink Nusantara</title>
    <link rel="stylesheet" href="auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-left">
            <div class="auth-left-content">
                <h1>Bergabung dengan CommuterLink Nusantara</h1>
                <p>Daftar sekarang dan mulai temukan barang-barang hilangmu dengan mudah.</p>
                
                <div class="stats">
                    <div class="stat-item">
                        <div class="stat-number">1000+</div>
                        <div class="stat-label">Barang Ditemukan</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">500+</div>
                        <div class="stat-label">Pengguna Aktif</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Stasiun</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="auth-right">
            <div class="auth-form-container register-form">
                <div class="auth-header">
                    <h2>Buat Akun Baru</h2>
                    <p>Isi data diri Anda dengan lengkap</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="auth-form" id="registerForm">
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="full_name">
                                <i class="fas fa-user"></i>
                                Nama Lengkap
                            </label>
                            <input type="text" id="full_name" name="full_name" 
                                   placeholder="Masukkan nama lengkap" 
                                   value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                   required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="username">
                                <i class="fas fa-at"></i>
                                Username
                            </label>
                            <input type="text" id="username" name="username" 
                                   placeholder="Masukkan username"
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>
                            Email
                        </label>
                        <input type="email" id="email" name="email" 
                               placeholder="Masukkan email"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="phone_number">
                                <i class="fas fa-phone"></i>
                                Nomor Telepon
                            </label>
                            <input type="tel" id="phone_number" name="phone_number" 
                                   placeholder="08xxxxxxxxxx"
                                   value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>"
                                   required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="address">
                                <i class="fas fa-map-marker-alt"></i>
                                Alamat
                            </label>
                            <input type="text" id="address" name="address" 
                                   placeholder="Masukkan alamat"
                                   value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="password">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <div class="password-input">
                                <input type="password" id="password" name="password" 
                                       placeholder="Minimal 6 karakter" required>
                                <button type="button" class="toggle-password" data-target="password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength">
                                <div class="strength-bar"></div>
                            </div>
                        </div>
                        
                        <div class="form-group half">
                            <label for="confirm_password">
                                <i class="fas fa-lock"></i>
                                Konfirmasi Password
                            </label>
                            <div class="password-input">
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       placeholder="Ulangi password" required>
                                <button type="button" class="toggle-password" data-target="confirm_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-match" id="passwordMatch"></div>
                        </div>
                    </div>
                    
                    <div class="form-group terms">
                        <label class="checkbox">
                            <input type="checkbox" name="terms" required>
                            <span>Saya menyetujui <a href="terms.php">Syarat & Ketentuan</a> dan 
                                  <a href="privacy.php">Kebijakan Privasi</a></span>
                        </label>
                    </div>
                    
                    <button type="submit" name="register" class="auth-btn" id="registerBtn" disabled>
                        <i class="fas fa-user-plus"></i>
                        Daftar
                    </button>
                </form>
                
                <div class="auth-footer">
                    <p>Sudah punya akun? <a href="login.php">Login Sekarang</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.dataset.target;
                const password = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (password.type === 'password') {
                    password.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    password.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });
        
        // Password strength checker
        const password = document.getElementById('password');
        const strengthBar = document.querySelector('.strength-bar');
        
        password.addEventListener('input', function() {
            const strength = checkPasswordStrength(this.value);
            updateStrengthBar(strength);
        });
        
        function checkPasswordStrength(password) {
            let strength = 0;
            
            if (password.length >= 6) strength += 20;
            if (password.match(/[a-z]+/)) strength += 20;
            if (password.match(/[A-Z]+/)) strength += 20;
            if (password.match(/[0-9]+/)) strength += 20;
            if (password.match(/[$@#&!]+/)) strength += 20;
            
            return strength;
        }
        
        function updateStrengthBar(strength) {
            strengthBar.style.width = strength + '%';
            
            if (strength < 40) {
                strengthBar.style.background = '#ff4444';
            } else if (strength < 60) {
                strengthBar.style.background = '#ffa700';
            } else if (strength < 80) {
                strengthBar.style.background = '#00c851';
            } else {
                strengthBar.style.background = '#007e33';
            }
        }
        
        // Password match checker
        const confirmPassword = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('passwordMatch');
        const registerBtn = document.getElementById('registerBtn');
        const termsCheckbox = document.querySelector('input[name="terms"]');
        
        function checkPasswordMatch() {
            if (password.value && confirmPassword.value) {
                if (password.value === confirmPassword.value) {
                    passwordMatch.innerHTML = '<i class="fas fa-check-circle" style="color: #00c851;"></i> Password cocok';
                    passwordMatch.style.color = '#00c851';
                } else {
                    passwordMatch.innerHTML = '<i class="fas fa-times-circle" style="color: #ff4444;"></i> Password tidak cocok';
                    passwordMatch.style.color = '#ff4444';
                }
            } else {
                passwordMatch.innerHTML = '';
            }
            
            validateForm();
        }
        
        function validateForm() {
            const isPasswordMatch = password.value === confirmPassword.value;
            const isPasswordValid = password.value.length >= 6;
            const isTermsChecked = termsCheckbox.checked;
            
            registerBtn.disabled = !(isPasswordMatch && isPasswordValid && isTermsChecked);
        }
        
        password.addEventListener('input', checkPasswordMatch);
        confirmPassword.addEventListener('input', checkPasswordMatch);
        termsCheckbox.addEventListener('change', validateForm);
        
        // Form validation sebelum submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak cocok!');
            }
        });
    </script>
</body>
</html>