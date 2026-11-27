<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['klien']);
wajib_akun_aktif($conn, '../auth/login.php');

$user_id = sesi_user_id();
$user_nama = sesi_nama();

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$query_sql = "SELECT * FROM transaksi WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if (!empty($start_date) && !empty($end_date)) {
    $query_sql .= " AND tanggal BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    $types .= "ss";
}

$query_sql .= " ORDER BY tanggal DESC, id DESC";

$stmt = $conn->prepare($query_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$total_masuk = 0;
$total_keluar = 0;
$transaksi_data = [];
while ($row = $result->fetch_assoc()) {
    $transaksi_data[] = $row;
    if ($row['jenis'] === 'pemasukan') {
        $total_masuk += $row['nominal'];
    } else {
        $total_keluar += $row['nominal'];
    }
}
$saldo = $total_masuk - $total_keluar;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Keuangan</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; padding: 20px; }
        h2, p { margin: 0 0 5px 0; }
        .header { text-align: center; margin-bottom: 25px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px 12px; font-size: 13px; text-align: left; }
        th { background-color: #3c8dbc; color: white; }
        .badge { font-weight: bold; }
        .pemasukan { color: #00a65a; }
        .pengeluaran { color: #dd4b39; }
        .summary { margin-top: 20px; width: 350px; float: right; }
        .summary td { padding: 6px; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 15px; background: #3c8dbc; color: #fff; border: none; border-radius: 4px; cursor: pointer;">🖨️ Cetak / Simpan PDF</button>
        <a href="../index.php" style="padding: 8px 15px; background: #d2d6de; color: #333; text-decoration: none; border-radius: 4px; margin-left: 5px;">Kembali</a>
    </div>

    <div class="header">
        <h2>LAPORAN KEUANGAN PRIBADI</h2>
        <p><strong>Nama Klien:</strong> <?= htmlspecialchars($user_nama); ?></p>
        <?php if (!empty($start_date) && !empty($end_date)): ?>
            <p><strong>Periode:</strong> <?= date('d M Y', strtotime($start_date)); ?> s/d <?= date('d M Y', strtotime($end_date)); ?></p>
        <?php else: ?>
            <p><strong>Periode:</strong> Seluruh Waktu</p>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Keterangan</th>
                <th>Kategori</th>
                <th>Jenis</th>
                <th>Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transaksi_data)): ?>
                <tr><td colspan="6" style="text-align: center;">Tidak ada data transaksi.</td></tr>
            <?php else: ?>
                <?php $no = 1; foreach ($transaksi_data as $t): ?>
                    <tr>
                        <td><?= $no++; ?></td>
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

    <table class="summary">
        <tr>
            <td><strong>Total Pemasukan:</strong></td>
            <td>Rp <?= number_format($total_masuk, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td><strong>Total Pengeluaran:</strong></td>
            <td>Rp <?= number_format($total_keluar, 0, ',', '.'); ?></td>
        </tr>
        <tr style="border-top: 2px solid #333;">
            <td><strong>Saldo Akhir:</strong></td>
            <td><strong>Rp <?= number_format($saldo, 0, ',', '.'); ?></strong></td>
        </tr>
    </table>

</body>
</html>