<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['klien']);
wajib_akun_aktif($conn, '../auth/login.php');

$user_id = sesi_user_id();
$user_nama = sesi_nama();

// Ambil filter tanggal jika ada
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

// Header untuk memberi tahu browser bahwa ini file Excel (.xls)
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Keuangan_" . str_replace(' ', '_', $user_nama) . "_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>
</head>
<body>
    <h3>Laporan Keuangan - <?= htmlspecialchars($user_nama); ?></h3>
    <?php if (!empty($start_date) && !empty($end_date)): ?>
        <p>Periode: <?= $start_date; ?> s/d <?= $end_date; ?></p>
    <?php endif; ?>
    <br>
    <table border="1">
        <thead>
            <tr style="background-color: #3c8dbc; color: #ffffff;">
                <th>No</th>
                <th>Tanggal</th>
                <th>Keterangan</th>
                <th>Kategori</th>
                <th>Jenis</th>
                <th>Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $total_masuk = 0;
            $total_keluar = 0;
            while ($row = $result->fetch_assoc()): 
                if ($row['jenis'] === 'pemasukan') {
                    $total_masuk += $row['nominal'];
                } else {
                    $total_keluar += $row['nominal'];
                }
            ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= $row['tanggal']; ?></td>
                    <td><?= htmlspecialchars($row['judul']); ?></td>
                    <td><?= htmlspecialchars($row['kategori']); ?></td>
                    <td><?= ucfirst($row['jenis']); ?></td>
                    <td><?= $row['nominal']; ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <br>
    <table>
        <tr>
            <td><strong>Total Pemasukan:</strong></td>
            <td>Rp <?= $total_masuk; ?></td>
        </tr>
        <tr>
            <td><strong>Total Pengeluaran:</strong></td>
            <td>Rp <?= $total_keluar; ?></td>
        </tr>
        <tr>
            <td><strong>Saldo Akhir:</strong></td>
            <td>Rp <?= ($total_masuk - $total_keluar); ?></td>
        </tr>
    </table>
</body>
</html>