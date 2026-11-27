<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

// Hanya Admin yang diizinkan menghapus transaksi
wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM transaksi WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: ../index.php");
exit;
?>