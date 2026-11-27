<?php
/**
 * Guard lama agar include yang sudah ada tetap berjalan.
 * Logika session kini terpusat di config/session.php.
 *
 * Catatan: file ini mengasumsikan di-include dari root project
 * (index.php), sehingga path login-nya "auth/login.php".
 */
require_once __DIR__ . '/../config/session.php';

wajib_sesi('auth/login.php');
