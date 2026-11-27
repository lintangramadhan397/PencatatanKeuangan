<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

// Hanya Admin yang boleh mengakses halaman edit transaksi
wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul    = trim($_POST['judul']);
    $jenis    = $_POST['jenis'];
    $kategori = $_POST['kategori'];
    $nominal  = (float) $_POST['nominal'];
    $tanggal  = $_POST['tanggal'];

    // Admin dapat mengedit transaksi milik siapa saja tanpa batasan user_id
    $stmt = $conn->prepare("UPDATE transaksi SET judul=?, jenis=?, kategori=?, nominal=?, tanggal=? WHERE id=?");
    $stmt->bind_param("sssdsi", $judul, $jenis, $kategori, $nominal, $tanggal, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: ../index.php");
    exit;
}

// Ambil data transaksi berdasarkan ID
$stmt = $conn->prepare("SELECT transaksi.*, users.nama AS nama_user FROM transaksi JOIN users ON transaksi.user_id = users.id WHERE transaksi.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Transaksi (Admin)</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-card" style="max-width: 450px;">
        <h2>Edit Transaksi</h2>
        <p style="margin-bottom: 1rem; color: #64748b; font-size: 0.85rem;">Milik Klien: <strong><?= htmlspecialchars($data['nama_user']); ?></strong></p>
        <form method="POST">
            <label>Keterangan</label>
            <input type="text" name="judul" value="<?= htmlspecialchars($data['judul']); ?>" required>
            
            <label>Jenis</label>
            <select name="jenis" required>
                <option value="pengeluaran" <?= $data['jenis'] === 'pengeluaran' ? 'selected' : ''; ?>>Pengeluaran</option>
                <option value="pemasukan" <?= $data['jenis'] === 'pemasukan' ? 'selected' : ''; ?>>Pemasukan</option>
            </select>

            <label>Kategori</label>
            <input type="text" name="kategori" value="<?= htmlspecialchars($data['kategori']); ?>" required>

            <label>Nominal (Rp)</label>
            <input type="number" name="nominal" value="<?= (int)$data['nominal']; ?>" min="1" required>

            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= $data['tanggal']; ?>" required>

            <button type="submit" class="btn-primary">Simpan Perubahan</button>
            <a href="../index.php" class="btn-cancel">Batal</a>
        </form>
    </div>
</body>
</html>