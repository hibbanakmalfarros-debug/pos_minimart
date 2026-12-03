<?php
require_once 'config/config.php';

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error_message = '';

if ($_POST) {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        $database = new Database();
        $db = $database->getConnection();

        $user = new User($db);

        if ($user->login($username, $password)) {
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['nama_lengkap'] = $user->nama_lengkap;
            $_SESSION['user_role'] = $user->role;
            $_SESSION['email'] = $user->email;

            header('Location: dashboard.php');
            exit();
        } else {
            $error_message = 'Username atau password salah!';
        }
    } else {
        $error_message = 'Username dan password harus diisi!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        * {
            box-sizing: border-box;
        }

        body.login-page {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #1f2937;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .login-container {
            width: 100%;
            max-width: 480px;
        }

        .login-box {
            background: #ffffff;
            border: 1px solid #d1fae5;
            border-radius: 16px;
            padding: 2.25rem;
            box-shadow: 0 12px 32px rgba(21, 128, 61, 0.1);
        }

        .login-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .market-logo {
            width: 64px;
            height: 64px;
            margin: 0 auto 0.85rem;
            border-radius: 16px;
            background: #16a34a;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            box-shadow: 0 6px 16px rgba(22, 163, 74, 0.25);
        }

        .market-tag {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 600;
            color: #15803d;
            background: #dcfce7;
            padding: 0.2rem 0.65rem;
            border-radius: 999px;
            margin-bottom: 0.5rem;
        }

        .login-header h1 {
            margin: 0 0 0.35rem;
            font-size: 1.65rem;
            color: #14532d;
        }

        .login-header p {
            margin: 0;
            font-size: 0.95rem;
            color: #4b5563;
        }

        .alert.alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 0.8rem 1rem;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
        }

        .login-form .form-group {
            margin-bottom: 1.15rem;
        }

        .login-form label {
            display: block;
            margin-bottom: 0.45rem;
            font-size: 0.92rem;
            font-weight: 600;
            color: #1f2937;
        }

        .login-form input[type="text"],
        .login-form input[type="password"] {
            width: 100%;
            padding: 0.8rem 0.95rem;
            font-size: 0.96rem;
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            background: #f9fafb;
            color: #111827;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }

        .login-form input[type="text"]:focus,
        .login-form input[type="password"]:focus {
            outline: none;
            background: #ffffff;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
        }

        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-wrapper input {
            padding-right: 5.5rem;
        }

        .toggle-password-btn {
            position: absolute;
            right: 0.6rem;
            background: #ecfdf5;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 7px;
            padding: 0.35rem 0.65rem;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
        }

        .toggle-password-btn:hover {
            background: #16a34a;
            color: #ffffff;
            border-color: #16a34a;
        }

        .btn.btn-primary.btn-full {
            width: 100%;
            margin-top: 0.4rem;
            padding: 0.85rem 1.25rem;
            font-size: 1rem;
            font-weight: 600;
            color: #ffffff;
            background: #16a34a;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s;
        }

        .btn.btn-primary.btn-full:hover {
            background: #15803d;
        }

        .btn.btn-primary.btn-full:active {
            transform: scale(0.99);
        }

        .login-footer {
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid #e5e7eb;
            font-size: 0.88rem;
            color: #4b5563;
        }

        .demo-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            margin-bottom: 1rem;
        }

        .demo-box p {
            margin: 0.25rem 0;
            color: #1f2937;
        }

        .back-link-wrap {
            text-align: center;
            margin-top: 0.5rem;
        }

        .back-link {
            color: #15803d;
            font-weight: 600;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 576px) {
            body.login-page {
                padding: 1rem;
            }

            .login-box {
                padding: 1.5rem 1.25rem;
                border-radius: 14px;
            }

            .login-header h1 {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="market-logo" aria-hidden="true">🛒</div>
                <span class="market-tag">Minimarket POS</span>
                <h1><?php echo htmlspecialchars(APP_NAME); ?></h1>
                <p>Silakan masuk untuk mengelola kasir dan stok minimarket</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required
                           placeholder="Masukkan username"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required
                               placeholder="Masukkan password">
                        <button type="button" class="toggle-password-btn" id="togglePassword"
                                aria-label="Tampilkan atau sembunyikan password">
                            Lihat
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Masuk</button>
            </form>

            <div class="login-footer">
                <div class="demo-box">
                    <p><strong>Akun Demo:</strong></p>
                    <p>Admin: <strong>admin</strong> / password</p>
                    <p>Kasir: <strong>kasir1</strong> / password</p>
                    <p>Gudang: <strong>gudang1</strong> / password</p>
                </div>
                <div class="back-link-wrap">
                    <a href="index.php" class="back-link">← Kembali ke Beranda</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const togglePasswordBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePasswordBtn.addEventListener('click', function () {
            const isHidden = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
            togglePasswordBtn.textContent = isHidden ? 'Sembunyikan' : 'Lihat';
        });
    </script>
</body>
</html>