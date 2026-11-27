<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

// Validasi hak akses harus admin
wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = trim($_POST['nama_kategori']);

    if (!empty($nama_kategori)) {
        // Cek apakah kategori sudah ada
        $stmt_cek = $conn->prepare("SELECT id FROM kategori WHERE nama_kategori = ?");
        $stmt_cek->bind_param("s", $nama_kategori);
        $stmt_cek->execute();
        $stmt_cek->store_result();

        if ($stmt_cek->num_rows > 0) {
            $error = "Nama kategori tersebut sudah ada dalam sistem!";
        } else {
            $stmt_insert = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
            $stmt_insert->bind_param("s", $nama_kategori);
            if ($stmt_insert->execute()) {
                header("Location: ../index.php#kelolaKategori");
                exit;
            } else {
                $error = "Gagal menyimpan kategori.";
            }
            $stmt_insert->close();
        }
        $stmt_cek->close();
    } else {
        $error = "Nama kategori tidak boleh kosong!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Kategori - Admin</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h2>Tambah Kategori Baru</h2>
        <p style="text-align: center; color: #666; font-size: 0.85rem; margin-bottom: 1rem;">Master Kategori Terpusat</p>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= $error; ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div>
                <label>Nama Kategori</label>
                <input type="text" name="nama_kategori" placeholder="Contoh: Hiburan, Investasi, dll." required>
            </div>
            <button type="submit" class="btn-primary">Simpan Kategori</button>
            <a href="../index.php" class="btn-cancel">Kembali ke Dashboard</a>
        </form>
    </div>
</body>
</html>