<?php
/**
 * POST /api/login.php
 * Body JSON: { "login": "admin", "password": "admin" }
 *
 * Balasan sukses 200:
 *   { "ok": true, "user": { ... } }
 * Balasan gagal:
 *   401 -> kredensial salah / tidak terdaftar
 *   403 -> akun diblokir (disertai email agar frontend bisa menawarkan
 *          tautan "Hubungi Admin")
 *   422 -> input kosong
 *   415 -> bukan JSON
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

wajib_json('POST');

$input    = baca_input();
$login    = trim((string) ($input['login'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($login === '' || $password === '') {
    kirim_error('Username/email dan password tidak boleh kosong.', 422);
}

$stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
$stmt->bind_param('ss', $login, $login);
$stmt->execute();
$hasil = $stmt->get_result();
$user  = $hasil->num_rows === 1 ? $hasil->fetch_assoc() : null;
$stmt->close();

if ($user === null) {
    kirim_error('Username atau email tidak terdaftar dalam sistem.', 401);
}

if (($user['status'] ?? 'aktif') === 'diblokir') {
    kirim_error('Akun Anda telah diblokir/disuspend oleh Administrator.', 403, [
        'code'  => 'akun_diblokir',
        'email' => (string) $user['email'],
    ]);
}

if (!password_verify($password, (string) $user['password'])) {
    kirim_error('Password yang Anda masukkan salah.', 401);
}

// Session ID diganti agar tidak bisa dibajak (ada di config/session.php).
mulai_sesi_pengguna($user);

kirim_json([
    'ok'         => true,
    'user'       => payload_user($user),
    'csrf_token' => csrf_token(),
]);
