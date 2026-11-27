<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['klien']);
wajib_akun_aktif($conn, '../auth/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$user_id  = sesi_user_id();
$judul    = trim($_POST['judul']);
$jenis    = $_POST['jenis'];
$kategori = $_POST['kategori'];

// BERSIHKAN TITIK: Mengubah "400.000" atau "2.000.000" menjadi angka murni 400000 / 2000000
$nominal_raw = $_POST['nominal'];
$nominal  = (float) str_replace(['.', ','], '', $nominal_raw);

$tanggal  = $_POST['tanggal'];

$stmt = $conn->prepare("INSERT INTO transaksi (user_id, judul, jenis, kategori, nominal, tanggal) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssds", $user_id, $judul, $jenis, $kategori, $nominal, $tanggal);
$stmt->execute();
$stmt->close();

header("Location: ../index.php");
exit;
?>