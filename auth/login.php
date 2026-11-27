<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

$error = '';
$is_blocked = false;
$blocked_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($login) && !empty($password)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (isset($user['status']) && $user['status'] === 'diblokir') {
                $is_blocked = true;
                $blocked_email = $user['email'];
                $error = "Akun Anda telah diblokir/disuspend oleh Administrator.";
            } elseif (password_verify($password, $user['password'])) {
                mulai_sesi_pengguna($user);

                header("Location: ../index.php");
                exit;
            } else {
                $error = "Password yang Anda masukkan salah!";
            }
        } else {
            $error = "Username atau email tidak terdaftar dalam sistem!";
        }
        $stmt->close();
    } else {
        $error = "Username/email dan password tidak boleh kosong!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - e-FINANCE</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body.auth-body {
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .auth-container {
            background: #ffffff;
            padding: 2.5rem;
            border-radius: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            border-top: 4px solid #3c8dbc;
        }
        .auth-container h2 { text-align: center; color: #333333; margin-bottom: 0.5rem; font-size: 1.5rem; }
        .auth-container p.subtitle { text-align: center; color: #666666; font-size: 0.9rem; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-size: 0.85rem; font-weight: 600; color: #333333; }
        .form-group input { width: 100%; padding: 0.75rem 1rem; border: 1px solid #d2d6de; border-radius: 6px; font-size: 0.95rem; }
        .alert-error {
            background: #f8d7da; color: #721c24; padding: 0.85rem; border-radius: 6px;
            font-size: 0.85rem; margin-bottom: 1.25rem; border: 1px solid #f5c6cb; line-height: 1.4;
        }
        .alert-info {
            background: #d9edf7; color: #31708f; padding: 0.85rem; border-radius: 6px;
            font-size: 0.85rem; margin-bottom: 1.25rem; border: 1px solid #bce8f1; line-height: 1.4;
        }
        .btn-hubungi-admin {
            display: block; text-align: center; background: #f39c12; color: #ffffff;
            padding: 0.5rem; border-radius: 4px; text-decoration: none; font-weight: 600;
            margin-top: 0.65rem; font-size: 0.85rem;
        }
        .btn-hubungi-admin:hover { background: #e08e0b; }
        .btn-login {
            background: #3c8dbc; color: #ffffff; border: none; padding: 0.75rem; border-radius: 6px;
            width: 100%; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: background 0.2s;
        }
        .btn-login:hover { background: #357ca5; }
        .auth-footer { text-align: center; margin-top: 1.25rem; font-size: 0.85rem; color: #666666; }
        .auth-footer a { color: #3c8dbc; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body class="auth-body">

    <div class="auth-container">
        <h2>e-FINANCE</h2>
        <p class="subtitle">Masuk dengan username atau email Anda</p>

        <?php if (isset($_GET['pesan']) && $_GET['pesan'] === 'sesi_berakhir'): ?>
            <div class="alert-info">🔒 Session Anda telah berakhir. Silakan masuk kembali.</div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-error">
                ⚠️ <?= htmlspecialchars($error); ?>
                <?php if ($is_blocked): ?>
                    <a href="hubungi_admin.php?email=<?= urlencode($blocked_email); ?>" class="btn-hubungi-admin">📩 Hubungi Admin Sekarang</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Username atau Email</label>
                <input type="text" name="login" placeholder="Masukkan username atau email" required autocomplete="username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn-login">Masuk</button>
        </form>

        <div class="auth-footer">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
    </div>

</body>
</html>