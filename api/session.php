<?php
/**
 * GET /api/session.php
 *
 * Dibaca frontend saat aplikasi dibuka (app boot / route guard) untuk tahu
 * apakah ada session login yang masih hidup, TANPA memaksa login.
 * Selalu balas 200 supaya pengunjung yang belum login tidak memicu error.
 *
 *   { ok, authenticated: false, user: null }
 *   { ok, authenticated: true, user: {...} }
 *
 * Balasan selalu menyertakan csrf_token untuk header X-CSRF-Token pada
 * permintaan POST/PUT/DELETE berikutnya (lihat wajib_csrf() di bootstrap.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

wajib_method('GET');

$user = ambil_user_login($conn);

kirim_json([
    'ok'            => true,
    'authenticated' => $user !== null,
    'user'          => $user === null ? null : payload_user($user),
    'csrf_token'    => csrf_token(),
]);
