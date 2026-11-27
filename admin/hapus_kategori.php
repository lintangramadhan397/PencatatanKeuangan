<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM kategori WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: ../index.php");
exit;
?>