<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

$target_user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil informasi data user
$stmt_u = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'klien'");
$stmt_u->bind_param("i", $target_user_id);
$stmt_u->execute();
$user_info = $stmt_u->get_result()->fetch_assoc();
$stmt_u->close();

if (!$user_info) {
    echo "<script>alert('Pengguna tidak ditemukan!'); window.location='../index.php';</script>";
    exit;
}

// Ambil riwayat transaksi milik user tersebut
$stmt_t = $conn->prepare("SELECT * FROM transaksi WHERE user_id = ? ORDER BY tanggal DESC, id DESC");
$stmt_t->bind_param("i", $target_user_id);
$stmt_t->execute();
$transaksi_result = $stmt_t->get_result();

$total_masuk = 0;
$total_keluar = 0;
$jml_trx = 0;
$list_trx = [];
while ($row = $transaksi_result->fetch_assoc()) {
    $list_trx[] = $row;
    $jml_trx++;
    if ($row['jenis'] === 'pemasukan') {
        $total_masuk += $row['nominal'];
    } else {
        $total_keluar += $row['nominal'];
    }
}
$saldo_user = $total_masuk - $total_keluar;
$stmt_t->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Aktivitas - <?= htmlspecialchars($user_info['nama']); ?></title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">e-FINANCE &bull; Admin Panel</div>
        <div class="navbar-right">
            <a href="../index.php" class="btn-logout" style="background: rgba(255,255,255,0.2);">← Kembali ke Dashboard</a>
            <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="client-hero-banner">
            <div class="hero-content">
                <div class="hero-text">
                    <h2>Detail Aktivitas Pengguna: <?= htmlspecialchars($user_info['nama']); ?></h2>
                    <p>Email: <strong><?= htmlspecialchars($user_info['email']); ?></strong> | Bergabung sejak: <?= date('d M Y', strtotime($user_info['created_at'])); ?></p>
                </div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="card income">
                <h4>Total Pemasukan Klien</h4>
                <p>Rp <?= number_format($total_masuk, 0, ',', '.'); ?></p>
            </div>
            <div class="card expense">
                <h4>Total Pengeluaran Klien</h4>
                <p>Rp <?= number_format($total_keluar, 0, ',', '.'); ?></p>
            </div>
            <div class="card balance">
                <h4>Saldo / Sisa Kas</h4>
                <p>Rp <?= number_format($saldo_user, 0, ',', '.'); ?></p>
            </div>
        </div>

        <div class="table-box">
            <div class="table-header">
                <h3>Riwayat Seluruh Transaksi (<?= $jml_trx; ?> Data)</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Kategori</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list_trx)): ?>
                        <tr><td colspan="5" style="text-align:center;">Pengguna ini belum mencatat transaksi apa pun.</td></tr>
                    <?php else: ?>
                        <?php foreach ($list_trx as $t): ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($t['tanggal'])); ?></td>
                                <td><?= htmlspecialchars($t['judul']); ?></td>
                                <td><?= htmlspecialchars($t['kategori']); ?></td>
                                <td><span class="badge <?= $t['jenis']; ?>"><?= ucfirst($t['jenis']); ?></span></td>
                                <td>Rp <?= number_format($t['nominal'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>