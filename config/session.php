<?php
/**
 * Bootstrap session terpusat e-FINANCE.
 *
 * Semua halaman klien & admin WAJIB meng-include file ini paling atas,
 * sebelum ada output apa pun (karena memakai header()).
 *
 * Alur:
 *   1. session_start() dengan cookie yang aman (httponly + samesite).
 *   2. Cek batas waktu diam (idle timeout) -> session ditutup otomatis.
 *   3. Halaman memanggil wajib_sesi() / wajib_role() untuk menampilkan,
 *      dan akhiri_sesi() (via auth/logout.php) untuk menutup session.
 */

const SESSION_IDLE_TIMEOUT = 1800; // 30 menit tanpa aktivitas

if (session_status() === PHP_SESSION_NONE) {
    session_name('EFINANCE_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Menutup session sepenuhnya: kosongkan data, hapus cookie, hancurkan session.
 */
function akhiri_sesi(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

// --- CEK IDLE TIMEOUT: session yang menganggur terlalu lama ditutup ---
if (isset($_SESSION['user_id'])) {
    $sekarang = time();
    $terakhir = (int) ($_SESSION['last_activity'] ?? $sekarang);

    if (($sekarang - $terakhir) > SESSION_IDLE_TIMEOUT) {
        akhiri_sesi();
    } else {
        $_SESSION['last_activity'] = $sekarang;
    }
}

/** Apakah ada session pengguna yang masih aktif? */
function sesi_aktif(): bool
{
    return isset($_SESSION['user_id']);
}

/** ID pengguna yang sedang login (0 jika belum login). */
function sesi_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/** Role pengguna yang sedang login ('admin' / 'klien' / '' jika belum login). */
function sesi_role(): string
{
    return (string) ($_SESSION['user_role'] ?? '');
}

/** Nama pengguna yang sedang login. */
function sesi_nama(): string
{
    return (string) ($_SESSION['user_nama'] ?? '');
}

/**
 * Membuka session untuk pengguna yang berhasil login.
 * ID session selalu diperbarui agar tidak bisa dibajak (session fixation).
 */
function mulai_sesi_pengguna(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user_id']       = (int) $user['id'];
    $_SESSION['user_nama']     = (string) $user['nama'];
    $_SESSION['user_role']     = (string) $user['role'];
    $_SESSION['last_activity'] = time();
}

/**
 * Guard halaman: jika belum login, alihkan ke halaman login.
 * $login_url harus berupa path relatif dari folder file pemanggil.
 */
function wajib_sesi(string $login_url = 'auth/login.php'): void
{
    if (!sesi_aktif()) {
        header('Location: ' . $login_url);
        exit;
    }
}

/**
 * Guard halaman: batasi akses hanya untuk role tertentu.
 * Contoh: wajib_role(['admin']); atau wajib_role(['klien']);
 */
function wajib_role(array $roles, string $kembali_url = '../index.php'): void
{
    if (!sesi_aktif() || !in_array(sesi_role(), $roles, true)) {
        header('Location: ' . $kembali_url);
        exit;
    }
}

/**
 * Guard halaman: pastikan akun yang sedang login belum diblokir admin.
 * Session akun yang diblokir langsung ditutup dan diarahkan ke login.
 */
function wajib_akun_aktif(mysqli $conn, string $login_url = '../auth/login.php'): void
{
    if (!sesi_aktif()) {
        header('Location: ' . $login_url);
        exit;
    }

    $stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
    $id   = sesi_user_id();
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$data || (($data['status'] ?? 'aktif') === 'diblokir')) {
        akhiri_sesi();
        header('Location: ' . $login_url . '?pesan=sesi_berakhir');
        exit;
    }
}
