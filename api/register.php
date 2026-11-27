<?php
/**
 * POST /api/register.php   -> buat akun klien baru (publik)
 *
 * Body JSON: { nama, username, email, password, konfirmasi }
 *
 * Aturan validasi sama dengan auth/register.php lama:
 *   - semua kolom wajib,
 *   - username 3-50 karakter: huruf, angka, titik, garis bawah,
 *   - email valid,
 *   - password minimal 6 karakter dan sama dengan konfirmasi.
 * Akun yang dibuat selalu role 'klien' (admin tidak bisa dibuat dari sini).
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

wajib_json('POST');

$input      = baca_input();
$nama       = trim((string) ($input['nama'] ?? ''));
$username   = trim((string) ($input['username'] ?? ''));
$email      = trim((string) ($input['email'] ?? ''));
$password   = (string) ($input['password'] ?? '');
$konfirmasi = (string) ($input['konfirmasi'] ?? '');

if ($nama === '' || $username === '' || $email === '' || $password === '') {
    kirim_error('Semua kolom wajib diisi!', 422);
}
if (!preg_match('/^[A-Za-z0-9._]{3,50}$/', $username)) {
    kirim_error('Username 3-50 karakter, hanya huruf, angka, titik, dan garis bawah.', 422, [
        'field' => 'username',
    ]);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    kirim_error('Format email tidak valid!', 422, ['field' => 'email']);
}
if (strlen($password) < 6) {
    kirim_error('Password minimal 6 karakter!', 422, ['field' => 'password']);
}
if ($password !== $konfirmasi) {
    kirim_error('Konfirmasi password tidak sama!', 422, ['field' => 'konfirmasi']);
}

$stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
$stmt->bind_param('ss', $username, $email);
$stmt->execute();
$stmt->store_result();
$sudahAda = $stmt->num_rows > 0;
$stmt->close();

if ($sudahAda) {
    kirim_error('Username atau email tersebut sudah terdaftar!', 409, ['code' => 'sudah_terdaftar']);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'klien';

$stmt = $conn->prepare(
    "INSERT INTO users (nama, username, email, password, role) VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param('sssss', $nama, $username, $email, $hash, $role);
$stmt->execute();
$id = (int) $stmt->insert_id;
$stmt->close();

kirim_json([
    'ok'      => true,
    'message' => 'Akun berhasil dibuat! Silakan masuk dengan username atau email Anda.',
    'user'    => [
        'id'       => $id,
        'nama'     => $nama,
        'username' => $username,
        'email'    => $email,
        'role'     => $role,
    ],
], 201);
