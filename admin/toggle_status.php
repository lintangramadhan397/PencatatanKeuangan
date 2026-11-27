<?php
require_once '../config/session.php';
require_once '../config/koneksi.php';

wajib_role(['admin']);
wajib_akun_aktif($conn, '../auth/login.php');

if (isset($_GET['id'])) {
    $user_id_target = intval($_GET['id']);

    // Ambil status saat ini
    $stmt = $conn->prepare("SELECT status, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id_target);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res && $res['role'] === 'klien') {
        // Tentukan status kebalikannya
        $status_baru = ($res['status'] === 'diblokir') ? 'aktif' : 'diblokir';

        $stmt_up = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt_up->bind_param("si", $status_baru, $user_id_target);
        $stmt_up->execute();
        $stmt_up->close();
    }
}

header("Location: ../index.php");
exit;