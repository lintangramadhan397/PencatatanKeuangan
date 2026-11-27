<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

// Validasi hak akses harus klien
wajib_role(['klien']);
wajib_akun_aktif($conn, '../auth/login.php');

$user_id = sesi_user_id();
$sukses = '';
$error  = '';

// Proses saat form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Bersihkan karakter titik/pemisah dari format rupiah string (misal: "1.500.000" jadi "1500000")
    $target_anggaran = str_replace(['.', ','], '', trim($_POST['target_anggaran']));
    $target_anggaran = floatval($target_anggaran);

    if ($target_anggaran >= 0) {
        $stmt = $conn->prepare("UPDATE users SET target_anggaran = ? WHERE id = ?");
        $stmt->bind_param("di", $target_anggaran, $user_id);
        
        if ($stmt->execute()) {
            $sukses = "Target anggaran bulanan berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui target anggaran.";
        }
        $stmt->close();
    } else {
        $error = "Nominal target anggaran tidak boleh minus!";
    }
}

// Ambil data target anggaran saat ini
$stmt_u = $conn->prepare("SELECT target_anggaran, nama FROM users WHERE id = ?");
$stmt_u->bind_param("i", $user_id);
$stmt_u->execute();
$user_data = $stmt_u->get_result()->fetch_assoc();
$stmt_u->close();

$current_target = (float) ($user_data['target_anggaran'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Atur Target Anggaran - e-FINANCE</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body.target-body {
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 1.5rem;
            flex-direction: column;
        }
        .target-card {
            background: #ffffff;
            padding: 2.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 460px;
            border-top: 4px solid #00c0ef;
        }
        .target-card h2 {
            text-align: center;
            color: #333333;
            margin-bottom: 0.4rem;
            font-size: 1.4rem;
        }
        .target-card p.subtitle {
            text-align: center;
            color: #666666;
            font-size: 0.85rem;
            margin-bottom: 1.75rem;
        }
        .current-badge {
            background: #f4f6f9;
            border: 1px solid #d2d6de;
            padding: 0.85rem 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .current-badge span {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #666;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }
        .current-badge strong {
            font-size: 1.25rem;
            color: #3c8dbc;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #333333;
        }
        .form-group input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d2d6de;
            border-radius: 6px;
            font-size: 1rem;
            background: #ffffff;
        }
        .alert-error {
            background: #f8d7da; color: #721c24; padding: 0.75rem;
            border-radius: 6px; font-size: 0.85rem; margin-bottom: 1.25rem; border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: #d4edda; color: #155724; padding: 0.75rem;
            border-radius: 6px; font-size: 0.85rem; margin-bottom: 1.25rem; border: 1px solid #c3e6cb;
        }
        .btn-save {
            background: #00c0ef; color: #ffffff; border: none; padding: 0.75rem;
            border-radius: 6px; width: 100%; font-weight: 600; font-size: 0.95rem;
            cursor: pointer; transition: background 0.2s; margin-bottom: 0.75rem;
        }
        .btn-save:hover { background: #00acd7; }
        .btn-back {
            display: block; text-align: center; background: #d2d6de; color: #333333;
            padding: 0.75rem; border-radius: 6px; text-decoration: none; font-weight: 600;
            font-size: 0.95rem; transition: background 0.2s;
        }
        .btn-back:hover { background: #b8c7ce; }
    </style>
</head>
<body class="target-body">

    <div class="target-card">
        <h2>🎯 Pengaturan Target Anggaran</h2>
        <p class="subtitle">Tentukan batas maksimal pengeluaran bulanan Anda untuk kontrol keuangan yang lebih baik.</p>

        <div class="current-badge">
            <span>Target Saat Ini</span>
            <strong><?= $current_target > 0 ? 'Rp ' . number_format($current_target, 0, ',', '.') : 'Belum Atur Target'; ?></strong>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($sukses)): ?>
            <div class="alert-success">✅ <?= htmlspecialchars($sukses); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Nominal Target Anggaran Baru (Rp)</label>
                <input type="text" name="target_anggaran" id="inputTarget" value="<?= $current_target > 0 ? number_format($current_target, 0, ',', '.') : ''; ?>" placeholder="Contoh: 1.500.000" required onkeyup="formatRupiah(this)">
            </div>
            <button type="submit" class="btn-save">Simpan Target Anggaran</button>
            <a href="../index.php" class="btn-back">← Kembali ke Dashboard</a>
        </form>
    </div>

    <!-- Script Format Pemisah Ribuan Rupiah -->
    <script>
        function formatRupiah(angka) {
            let number_string = angka.value.replace(/[^,\d]/g, '').toString(),
                split   = number_string.split(','),
                sisa    = split[0].length % 3,
                rupiah  = split[0].substr(0, sisa),
                ribuan  = split[0].substr(sisa).match(/\d{3}/gi);
                
            if (ribuan) {
                separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            angka.value = rupiah;
        }
    </script>
</body>
</html>