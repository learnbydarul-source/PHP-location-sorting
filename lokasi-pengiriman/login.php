<?php
session_start();
require_once 'config/database.php';

// Debug mode - aktifkan untuk melihat error
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Debug: tampilkan data POST
    echo "<!-- DEBUG POST: ";
    print_r($_POST);
    echo " -->";
    
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    echo "<!-- DEBUG: Username: $username -->";
    
    // Cari user di database - PERBAIKAN: tambahkan LIMIT 1
    $query = "SELECT * FROM users WHERE username = '$username' AND status = 'active' LIMIT 1";
    echo "<!-- DEBUG Query: $query -->";
    
    $result = mysqli_query($conn, $query);
    
    // Debug: cek apakah query berhasil
    if (!$result) {
        $error = "Database error: " . mysqli_error($conn);
        echo "<!-- DEBUG: Query failed: " . mysqli_error($conn) . " -->";
    } else {
        echo "<!-- DEBUG: Query success, rows: " . mysqli_num_rows($result) . " -->";
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            // Debug: tampilkan data user
            echo "<!-- DEBUG User found: " . print_r($user, true) . " -->";
            echo "<!-- DEBUG Password hash: " . $user['password'] . " -->";
            echo "<!-- DEBUG Input password: $password -->";
            
            // Verifikasi password - PERBAIKAN: cek dulu apakah password kosong
            if (empty($user['password'])) {
                $error = "Password tidak valid di database!";
            } elseif (password_verify($password, $user['password'])) {
                // Password cocok - PERBAIKAN: set semua session dulu
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();
                
                // Debug: tampilkan session
                echo "<!-- DEBUG Session set: user_id=" . $_SESSION['user_id'] . " -->";
                
                // Update last login
                $update_query = "UPDATE users SET last_login = NOW() WHERE id = {$user['id']}";
                mysqli_query($conn, $update_query);
                
                // Redirect ke halaman utama - PERBAIKAN: tambahkan die() setelah header
                header("Location: index.php");
                exit();
            } else {
                $error = "Username atau password salah! (password tidak cocok)";
                echo "<!-- DEBUG: Password verification failed -->";
            }
        } else {
            $error = "Username atau password salah! (user tidak ditemukan)";
            echo "<!-- DEBUG: User not found or not active -->";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Lang Location Sorting</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Login Page Specific Styles */
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        
        .login-box {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        
        .login-header .logo {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .login-header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .login-body {
            padding: 40px 30px;
        }
        
        .login-form .form-group {
            margin-bottom: 25px;
        }
        
        .login-form label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
        }
        
        .login-form input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .login-form input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
        }
        
        .input-with-icon input {
            padding-left: 45px;
        }
        
        .btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .login-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            color: #718096;
            font-size: 14px;
        }
        
        .login-footer a {
            color: #667eea;
            text-decoration: none;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error-message i {
            font-size: 18px;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .remember-me input[type="checkbox"] {
            width: auto;
        }
        
        .forgot-password {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .login-box {
                border-radius: 15px;
            }
            
            .login-header {
                padding: 30px 20px;
            }
            
            .login-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <h1>E-Lang Location Sorting</h1>
                <p>Sortir paket sesuai lokasi tujuan</p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="login-form">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-with-icon">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" id="username" name="username" 
                                   placeholder="Masukkan username" required
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-with-icon">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" 
                                   placeholder="Masukkan password" required>
                        </div>
                    </div>
                    
                    <div class="remember-forgot">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember" style="margin: 0; font-weight: normal;">Ingat saya</label>
                        </div>
                        <a href="#" class="forgot-password">Lupa password?</a>
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div class="login-footer">
                    <p>© <?php echo date('Y'); ?> Kelompok 6 Microservices. All rights reserved.</p>
                    <p>Default login: <strong>admin123</strong> / <strong>admin123</strong></p>
                    <p><small>Jika tidak bisa login, coba password: <code>password</code></small></p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const togglePassword = document.createElement('span');
            
            togglePassword.innerHTML = '<i class="fas fa-eye"></i>';
            togglePassword.style.position = 'absolute';
            togglePassword.style.right = '15px';
            togglePassword.style.top = '50%';
            togglePassword.style.transform = 'translateY(-50%)';
            togglePassword.style.cursor = 'pointer';
            togglePassword.style.color = '#a0aec0';
            
            passwordInput.parentNode.style.position = 'relative';
            passwordInput.parentNode.appendChild(togglePassword);
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
            
            // Remember me functionality
            const rememberCheckbox = document.getElementById('remember');
            const usernameInput = document.getElementById('username');
            
            // Check if there are saved credentials
            if (localStorage.getItem('rememberedUser')) {
                usernameInput.value = localStorage.getItem('rememberedUser');
                rememberCheckbox.checked = true;
            }
            
            // Save credentials on form submit if remember is checked
            document.querySelector('.login-form').addEventListener('submit', function() {
                if (rememberCheckbox.checked) {
                    localStorage.setItem('rememberedUser', usernameInput.value);
                } else {
                    localStorage.removeItem('rememberedUser');
                }
            });
            
            // Auto-focus username field
            usernameInput.focus();
        });
    </script>
</body>
</html>