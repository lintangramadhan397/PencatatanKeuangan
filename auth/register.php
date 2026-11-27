<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

$error  = '';
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi!';
    } elseif (!preg_match('/^[A-Za-z0-9._]{3,50}$/', $username)) {
        $error = 'Username 3-50 karakter, hanya huruf, angka, titik, dan garis bawah.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama!';
    } else {
        $stmt_cek = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt_cek->bind_param("ss", $username, $email);
        $stmt_cek->execute();
        $stmt_cek->store_result();

        if ($stmt_cek->num_rows > 0) {
            $error = 'Username atau email tersebut sudah terdaftar!';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'klien';

            $stmt = $conn->prepare("INSERT INTO users (nama, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nama, $username, $email, $hash, $role);

            if ($stmt->execute()) {
                $sukses = 'Akun berhasil dibuat! Silakan masuk dengan username atau email Anda.';
            } else {
                $error = 'Gagal mendaftar. Silakan coba lagi.';
            }
            $stmt->close();
        }
        $stmt_cek->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - e-FINANCE</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body.auth-body {
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 1.5rem;
        }
        .auth-container {
            background: #ffffff;
            padding: 2.25rem;
            border-radius: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 430px;
            border-top: 4px solid #3c8dbc;
        }
        .auth-container h2 { text-align: center; color: #333333; margin-bottom: 0.4rem; font-size: 1.5rem; }
        .auth-container p.subtitle { text-align: center; color: #666666; font-size: 0.9rem; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.1rem; }
        .form-group label { display: block; margin-bottom: 0.45rem; font-size: 0.85rem; font-weight: 600; color: #333333; }
        .form-group input {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1px solid #d2d6de;
            border-radius: 6px;
            font-size: 0.95rem;
            background: #ffffff;
        }
        .form-group small { display: block; margin-top: 0.3rem; color: #888888; font-size: 0.75rem; }
        .alert-error {
            background: #f8d7da; color: #721c24; padding: 0.85rem; border-radius: 6px;
            font-size: 0.85rem; margin-bottom: 1.25rem; border: 1px solid #f5c6cb; line-height: 1.4;
        }
        .alert-success {
            background: #d4edda; color: #155724; padding: 0.85rem; border-radius: 6px;
            font-size: 0.85rem; margin-bottom: 1.25rem; border: 1px solid #c3e6cb; line-height: 1.4;
        }
        .btn-daftar {
            background: #00a65a; color: #ffffff; border: none; padding: 0.75rem; border-radius: 6px;
            width: 100%; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: background 0.2s;
        }
        .btn-daftar:hover { background: #008d4c; }
        .auth-footer { text-align: center; margin-top: 1.25rem; font-size: 0.85rem; color: #666666; }
        .auth-footer a { color: #3c8dbc; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body class="auth-body">

    <div class="auth-container">
        <h2>e-FINANCE</h2>
        <p class="subtitle">Daftar Akun Klien Baru</p>

        <?php if ($error !== ''): ?>
            <div class="alert-error">⚠️ <?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($sukses !== ''): ?>
            <div class="alert-success">✅ <?= htmlspecialchars($sukses); ?>
                <br><a href="login.php" style="color: #155724; font-weight: 700;">Masuk sekarang &rarr;</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Contoh: Budi Santoso" value="<?= htmlspecialchars($_POST['nama'] ?? ''); ?>" required autocomplete="name">
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Contoh: budi" value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._]{3,50}" autocomplete="username">
                <small>3-50 karakter: huruf, angka, titik, atau garis bawah.</small>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="contoh@email.com" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required autocomplete="email">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Minimal 6 karakter" required minlength="6" autocomplete="new-password">
            </div>

            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password" name="konfirmasi" placeholder="Ulangi password" required minlength="6" autocomplete="new-password">
            </div>

            <button type="submit" class="btn-daftar">Daftar</button>
        </form>

        <div class="auth-footer">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>
    </div>

</body>
</html>
