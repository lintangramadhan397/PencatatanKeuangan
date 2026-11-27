<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

$id_pesan = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data pesan berdasarkan ID
$stmt = $conn->prepare("SELECT * FROM pesan_bantuan WHERE id = ?");
$stmt->bind_param("i", $id_pesan);
$stmt->execute();
$pesan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pesan) {
    echo "<script>alert('Pesan tidak ditemukan!'); window.location='../index.php#kotakPesan';</script>";
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $balasan = trim($_POST['balasan']);

    if (!empty($balasan)) {
        $stmt_up = $conn->prepare("UPDATE pesan_bantuan SET balasan = ?, status_pesan = 'dibalas' WHERE id = ?");
        $stmt_up->bind_param("si", $balasan, $id_pesan);
        
        if ($stmt_up->execute()) {
            header("Location: ../index.php#kotakPesan");
            exit;
        } else {
            $error = "Gagal mengirim balasan.";
        }
        $stmt_up->close();
    } else {
        $error = "Isi balasan tidak boleh kosong!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Balas Pesan Klien - Admin</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">e-FINANCE &bull; Admin Panel</div>
        <div class="navbar-right">
            <a href="../index.php#kotakPesan" class="btn-logout" style="background: rgba(255,255,255,0.2);">← Kembali ke Dashboard</a>
            <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="container" style="max-width: 700px; margin-top: 2rem;">
        <div class="form-box" style="border-top-color: #f39c12;">
            <h3>Balas Pesan dari Klien</h3>
            
            <div style="background: #f4f6f9; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.9rem;">
                <p><strong>Dari Klien:</strong> <?= htmlspecialchars($pesan['nama_klien']); ?> (<?= htmlspecialchars($pesan['email_klien']); ?>)</p>
                <p><strong>Waktu Masuk:</strong> <?= date('d M Y, H:i', strtotime($pesan['created_at'])); ?></p>
                <hr style="margin: 0.5rem 0; border: 0; border-top: 1px solid #d2d6de;">
                <p><strong>Isi Pesan:</strong><br><?= nl2br(htmlspecialchars($pesan['pesan'])); ?></p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; margin-bottom: 0.4rem; font-weight: 600; font-size: 0.85rem;">Tulis Balasan Admin</label>
                    <textarea name="balasan" rows="5" placeholder="Ketik tanggapan atau instruksi untuk klien di sini..." required style="width: 100%; padding: 0.75rem; border: 1px solid #d2d6de; border-radius: 6px; font-family: inherit; font-size: 0.9rem;"><?= htmlspecialchars($pesan['balasan'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn-primary" style="background: #f39c12;">📤 Kirim Balasan</button>
                <a href="../index.php#kotakPesan" class="btn-reset-filter" style="text-align: center; padding: 0.75rem; display: block; margin-top: 0.5rem; text-decoration: none;">Batal</a>
            </form>
        </div>
    </div>
</body>
</html>