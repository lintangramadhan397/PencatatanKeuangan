<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

// Hanya klien pemilik transaksi yang boleh menghapus
wajib_role(['klien']);
wajib_akun_aktif($conn, '../auth/login.php');

if (isset($_GET['id'])) {
    $user_id = $_SESSION['user_id'];
    $id_trx  = (int) $_GET['id'];

    // Hapus transaksi hanya jika milik user yang sedang login
    $stmt = $conn->prepare("DELETE FROM transaksi WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id_trx, $user_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: ../index.php");
exit;
?>