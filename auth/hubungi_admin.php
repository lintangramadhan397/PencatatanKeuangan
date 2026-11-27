<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

$sukses = '';
$error  = '';
$riwayat_pesan = [];
$pencarian_dilakukan = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_klien = trim($_POST['email_klien']);
    $pesan_baru  = trim($_POST['pesan'] ?? '');
    $aksi        = $_POST['aksi'] ?? 'kirim';

    if (!empty($email_klien)) {
        // Validasi apakah email klien terdaftar
        $stmt = $conn->prepare("SELECT nama FROM users WHERE email = ? AND role = 'klien'");
        $stmt->bind_param("s", $email_klien);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user_data = $res->fetch_assoc();
            $nama_klien = $user_data['nama'];

            if ($aksi === 'kirim' && !empty($pesan_baru)) {
                $stmt_in = $conn->prepare("INSERT INTO pesan_bantuan (email_klien, nama_klien, pesan) VALUES (?, ?, ?)");
                $stmt_in->bind_param("sss", $email_klien, $nama_klien, $pesan_baru);
                if ($stmt_in->execute()) {
                    $sukses = "Pesan permohonan berhasil dikirim ke Administrator!";
                } else {
                    $error = "Gagal mengirim pesan.";
                }
                $stmt_in->close();
            }

            // Ambil riwayat pesan & balasan untuk email ini
            $stmt_list = $conn->prepare("SELECT * FROM pesan_bantuan WHERE email_klien = ? ORDER BY created_at DESC");
            $stmt_list->bind_param("s", $email_klien);
            $stmt_list->execute();
            $riwayat_pesan = $stmt_list->get_result();
            $stmt_list->close();
            $pencarian_dilakukan = true;

        } else {
            $error = "Email tersebut tidak ditemukan dalam sistem klien.";
        }
        $stmt->close();
    } else {
        $error = "Masukkan email akun Anda terlebih dahulu!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pusat Bantuan & Status Pesan - e-FINANCE</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body.auth-body { background-color: #f4f6f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 1.5rem; }
        .auth-container { background: #ffffff; padding: 2.25rem; border-radius: 6px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 100%; max-width: 600px; border-top: 4px solid #f39c12; }
        .auth-container h2 { text-align: center; color: #333; margin-bottom: 0.4rem; font-size: 1.4rem; }
        .auth-container p.subtitle { text-align: center; color: #666; font-size: 0.85rem; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.4rem; font-size: 0.85rem; font-weight: 600; color: #333; }
        .form-group input, .form-group textarea { width: 100%; padding: 0.75rem; border: 1px solid #d2d6de; border-radius: 6px; font-size: 0.9rem; font-family: inherit; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 0.75rem; border-radius: 6px; font-size: 0.85rem; margin-bottom: 1rem; border: 1px solid #f5c6cb; }
        .alert-success { background: #d4edda; color: #155724; padding: 0.85rem; border-radius: 6px; font-size: 0.85rem; margin-bottom: 1rem; border: 1px solid #c3e6cb; }
        .btn-kirim { background: #f39c12; color: #fff; border: none; padding: 0.75rem; border-radius: 6px; width: 100%; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: background 0.2s; }
        .btn-kirim:hover { background: #e08e0b; }
        .pesan-card { background: #f9fafc; border: 1px solid #d2d6de; padding: 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.85rem; }
        .balasan-box { background: #eef9f2; border-left: 4px solid #00a65a; padding: 0.75rem; margin-top: 0.75rem; border-radius: 4px; }
        .auth-footer { text-align: center; margin-top: 1.25rem; font-size: 0.85rem; }
        .auth-footer a { color: #3c8dbc; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body class="auth-body">

    <div class="auth-container">
        <h2>Pusat Bantuan & Status Pesan</h2>
        <p class="subtitle">Kirim permohonan atau cek balasan dari Administrator.</p>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($sukses)): ?>
            <div class="alert-success">✅ <?= htmlspecialchars($sukses); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <input type="hidden" name="aksi" value="kirim">
            <div class="form-group">
                <label>Email Akun Anda</label>
                <input type="email" name="email_klien" value="<?= htmlspecialchars($_POST['email_klien'] ?? ($_GET['email'] ?? '')); ?>" placeholder="Masukkan email terdaftar" required>
            </div>
            <div class="form-group">
                <label>Kirim Pesan / Banding Baru (Opsional jika ingin membuat pesan baru)</label>
                <textarea name="pesan" rows="3" placeholder="Tulis pesan kendala atau permohonan buka blokir..."></textarea>
            </div>
            <button type="submit" class="btn-kirim">📩 Kirim / Cek Status Pesan</button>
        </form>

        <?php if ($pencarian_dilakukan): ?>
            <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid #d2d6de;">
            <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #333;">Riwayat Pesan & Tanggapan Admin:</h3>
            <?php if ($riwayat_pesan->num_rows === 0): ?>
                <p style="font-size: 0.85rem; color: #666; text-align: center;">Belum ada riwayat pesan untuk email ini.</p>
            <?php else: ?>
                <?php while ($r = $riwayat_pesan->fetch_assoc()): ?>
                    <div class="pesan-card">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; color: #666; font-size: 0.75rem;">
                            <span>📅 <?= date('d M Y, H:i', strtotime($r['created_at'])); ?></span>
                            <span>Status: <strong><?= $r['status_pesan'] === 'dibalas' ? '🟢 Sudah Dibalas' : '⏳ Menunggu'; ?></strong></span>
                        </div>
                        <p><strong>Pesan Anda:</strong><br><?= nl2br(htmlspecialchars($r['pesan'])); ?></p>
                        
                        <?php if (!empty($r['balasan'])): ?>
                            <div class="balasan-box">
                                <p style="color: #00a65a; font-weight: 600; margin-bottom: 0.2rem;">💬 Balasan dari Administrator:</p>
                                <p><?= nl2br(htmlspecialchars($r['balasan'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        <?php endif; ?>

        <div class="auth-footer">
            <a href="login.php">← Kembali ke Halaman Login</a>
        </div>
    </div>

</body>
</html>