<?php
/**
 * GET /api/statistik.php?bulan=2026-11   -> statistik global satu bulan (admin)
 *
 * Tanpa ?bulan= dipakai bulan kalender berjalan, karena bulan adalah unit
 * utama dashboard. Format salah dijawab 422.
 *
 * Balasan:
 *   { ok, statistik: {
 *       bulan, total_klien (seluruh waktu), total_transaksi, total_nominal,
 *       pemasukan, pengeluaran, saldo,
 *       kategori: [ { nama, nominal } ]   // hanya pengeluaran bulan itu
 *     },
 *     perbandingan: { bulan, bulan_lalu, kategori, total_sekarang, total_lalu }
 *   }
 *
 * Angka kategori mengikuti index.php lama: seluruh master kategori
 * ditampilkan (walau 0), dan nama kategori yang tidak ada di master
 * dimasukkan ke keranjang "Lainnya".
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = wajib_login($conn);
wajib_role_api(['admin'], $user);
wajib_method('GET');

$bulan = trim((string) ($_GET['bulan'] ?? ''));
if ($bulan === '') {
    $bulan = (new DateTimeImmutable('today'))->format('Y-m');
}
[$awal, $akhir] = rentang_bulan($bulan);

$totalKlien = (int) $conn->query(
    "SELECT COUNT(*) AS n FROM users WHERE role = 'klien'"
)->fetch_assoc()['n'];

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(nominal), 0) AS total
     FROM transaksi WHERE tanggal BETWEEN ? AND ?"
);
$stmt->bind_param('ss', $awal, $akhir);
$stmt->execute();
$trx = $stmt->get_result()->fetch_assoc();
$stmt->close();

$masuk  = 0.0;
$keluar = 0.0;

$stmt = $conn->prepare(
    "SELECT jenis, COALESCE(SUM(nominal), 0) AS total
     FROM transaksi WHERE tanggal BETWEEN ? AND ?
     GROUP BY jenis"
);
$stmt->bind_param('ss', $awal, $akhir);
$stmt->execute();
$baris = $stmt->get_result();
while ($r = $baris->fetch_assoc()) {
    if ($r['jenis'] === 'pemasukan') {
        $masuk = (float) $r['total'];
    } else {
        $keluar = (float) $r['total'];
    }
}
$stmt->close();

// Keranjang kategori: semua master mulai dari 0, lalu diisi pengeluaran bulan itu.
$kategori = [];
$hasil    = $conn->query("SELECT nama_kategori FROM kategori ORDER BY nama_kategori ASC");
while ($k = $hasil->fetch_assoc()) {
    $kategori[(string) $k['nama_kategori']] = 0.0;
}
$kategori['Lainnya'] = $kategori['Lainnya'] ?? 0.0;

foreach (pengeluaran_per_kategori($conn, $awal, $akhir, true, 0, null) as $nama => $nominal) {
    if (array_key_exists($nama, $kategori)) {
        $kategori[$nama] += $nominal;
    } else {
        $kategori['Lainnya'] += $nominal;
    }
}

$daftarKategori = [];
foreach ($kategori as $nama => $nominal) {
    $daftarKategori[] = ['nama' => $nama, 'nominal' => round($nominal, 2)];
}

kirim_json([
    'ok'           => true,
    'statistik'    => [
        'bulan'           => $bulan,
        'total_klien'     => $totalKlien,
        'total_transaksi' => (int) $trx['jumlah'],
        'total_nominal'   => (float) $trx['total'],
        'pemasukan'       => round($masuk, 2),
        'pengeluaran'     => round($keluar, 2),
        'saldo'           => round($masuk - $keluar, 2),
        'kategori'        => $daftarKategori,
    ],
    'perbandingan' => perbandingan_bulan($conn, $bulan, true, 0, null),
    'tren'         => tren_bulanan($conn, $bulan, 12, true, 0, null),
]);
