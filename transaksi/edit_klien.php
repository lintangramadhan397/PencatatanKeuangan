<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

// Validasi session dan pastikan hanya klien yang bisa akses
wajib_role(['klien']);
wajib_akun_aktif($conn, '../auth/login.php');

$user_id = sesi_user_id();
$id_trx  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error   = "";

// Ambil data kategori untuk dropdown
$kategori_result = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$daftar_kategori = [];
while ($kat = $kategori_result->fetch_assoc()) {
    $daftar_kategori[] = $kat['nama_kategori'];
}

// Ambil data transaksi berdasarkan ID dan pastikan milik user yang sedang login
$stmt = $conn->prepare("SELECT * FROM transaksi WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id_trx, $user_id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$transaksi) {
    header("Location: ../index.php");
    exit;
}

// Proses update data transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul    = trim($_POST['judul']);
    $jenis    = $_POST['jenis'];
    $kategori = $_POST['kategori'];
    
    // Bersihkan titik format ribuan Rupiah
    $nominal_raw = $_POST['nominal'];
    $nominal  = (float) str_replace(['.', ','], '', $nominal_raw);
    
    $tanggal  = $_POST['tanggal'];

    if (!empty($judul) && $nominal > 0) {
        $update_stmt = $conn->prepare("UPDATE transaksi SET judul = ?, jenis = ?, kategori = ?, nominal = ?, tanggal = ? WHERE id = ? AND user_id = ?");
        $update_stmt->bind_param("sssdsii", $judul, $jenis, $kategori, $nominal, $tanggal, $id_trx, $user_id);
        
        if ($update_stmt->execute()) {
            header("Location: ../index.php");
            exit;
        } else {
            $error = "Gagal memperbarui transaksi.";
        }
        $update_stmt->close();
    } else {
        $error = "Semua kolom wajib diisi dengan benar.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Transaksi</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-card" style="max-width: 480px;">
        <h2>Edit Transaksi</h2>
        <p style="margin-bottom: 1.5rem; color: #64748b; font-size: 0.9rem; text-align: center;">Perbarui detail catatan pemasukan atau pengeluaran Anda.</p>

        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Keterangan / Judul</label>
            <input type="text" name="judul" value="<?= htmlspecialchars($transaksi['judul']); ?>" required>

            <label>Jenis Transaksi</label>
            <select name="jenis" required>
                <option value="pengeluaran" <?= $transaksi['jenis'] === 'pengeluaran' ? 'selected' : ''; ?>>Pengeluaran</option>
                <option value="pemasukan" <?= $transaksi['jenis'] === 'pemasukan' ? 'selected' : ''; ?>>Pemasukan</option>
            </select>

            <label>Kategori</label>
            <select name="kategori" required>
                <?php foreach ($daftar_kategori as $kat): ?>
                    <option value="<?= htmlspecialchars($kat); ?>" <?= $transaksi['kategori'] === $kat ? 'selected' : ''; ?>><?= htmlspecialchars($kat); ?></option>
                <?php endforeach; ?>
            </select>

            <label>Nominal (Rp)</label>
            <input type="text" name="nominal" id="inputNominal" value="<?= number_format($transaksi['nominal'], 0, ',', '.'); ?>" required onkeyup="formatRupiah(this)">

            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= htmlspecialchars($transaksi['tanggal']); ?>" required>

            <button type="submit" class="btn-primary" style="margin-top: 1rem;">Simpan Perubahan</button>
            <a href="../index.php" class="btn-cancel">Batal</a>
        </form>
    </div>
    <script src="../assets/script.js"></script>
</body>
</html>