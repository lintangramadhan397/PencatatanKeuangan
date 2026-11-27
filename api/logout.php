<?php
/**
 * POST /api/logout.php
 *
 * Menutup session: data session dikosongkan, cookie kedaluwarsa, lalu
 * session_destroy() (semua lewat akhiri_sesi() di config/session.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

wajib_json('POST');

akhiri_sesi();

kirim_json([
    'ok'      => true,
    'message' => 'Anda telah keluar dari sistem.',
]);
