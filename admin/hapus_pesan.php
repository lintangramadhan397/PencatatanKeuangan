<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

if (isset($_GET['id'])) {
    $id_pesan = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM pesan_bantuan WHERE id = ?");
    $stmt->bind_param("i", $id_pesan);
    $stmt->execute();
    $stmt->close();
}

header("Location: ../index.php#kotakPesan");
exit;