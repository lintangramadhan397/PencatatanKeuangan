<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

if (isset($_GET['id'])) {
    $id_user_dihapus = (int) $_GET['id'];
    
    // Mencegah admin menghapus akunnya sendiri
    if ($id_user_dihapus !== $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id_user_dihapus);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: ../index.php");
exit;
?>