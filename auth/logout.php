<?php
/**
 * Menutup halaman / mengakhiri session pengguna.
 * Semua data session dihapus dan cookie session dikedaluwarsakan.
 */
require_once __DIR__ . '/../config/session.php';

akhiri_sesi();

header("Location: login.php");
exit;
