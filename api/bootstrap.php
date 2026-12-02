<?php
/**
 * Bootstrap untuk semua endpoint JSON di folder api/.
 *
 * Tugasnya:
 *   1. Memakai session & koneksi database yang SUDAH ADA
 *      (config/session.php dan config/koneksi.php) supaya aturan login,
 *      idle timeout 30 menit, dan cookie HttpOnly tetap sama seperti
 *      aplikasi PHP lama.
 *   2. Menyiapkan helper balasan JSON (tidak pernah mencetak HTML).
 *   3. Menyediakan guard wajib_login() untuk endpoint yang butuh login.
 *
 * Catatan keamanan: endpoint POST mewajibkan header
 * Content-Type: application/json. Form HTML biasa tidak bisa mengirim
 * header itu tanpa CORS preflight, sehingga permintaan lintas situs
 * (CSRF sederhana) ikut tertolak.
 * Selain itu POST/PUT/DELETE wajib menyertakan header X-CSRF-Token yang
 * cocok dengan token di session (csrf_token()/wajib_csrf() di bawah).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/koneksi.php';

// Jangan tampilkan error PHP sebagai HTML di tengah JSON.
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
// Semua balasan bergantung pada session, jadi tidak boleh di-cache.
header('Cache-Control: no-store, no-cache, must-revalidate');

/** Kirim balasan JSON lalu hentikan eksekusi. */
function kirim_json(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Kirim balasan error standar: { ok: false, error: "..." } */
function kirim_error(string $pesan, int $status = 400, array $tambahan = []): void
{
    kirim_json(array_merge(['ok' => false, 'error' => $pesan], $tambahan), $status);
}

/** Batasi endpoint ke method tertentu. */
function wajib_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        header('Allow: ' . strtoupper($method));
        kirim_error('Metode tidak diizinkan. Gunakan ' . strtoupper($method) . '.', 405);
    }
}

/**
 * Untuk endpoint POST/PUT: wajib method tertentu + body JSON, bukan form biasa.
 * Form HTML lintas situs tidak bisa mengirim header ini tanpa preflight,
 * sehingga permintaan CSRF sederhana ikut tertolak.
 */
function wajib_json(string $method = 'POST'): void
{
    wajib_method($method);

    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($tipe, 'application/json') === false) {
        kirim_error('Content-Type harus application/json.', 415);
    }

    // Token CSRF diperiksa setelah tipe konten supaya form biasa sudah
    // tertolak lebih dulu (415), lalu permintaan JSON tanpa token jadi 403.
    wajib_csrf();
}

/**
 * Token CSRF milik session saat ini. Dibuat sekali lalu dipakai ulang.
 * Dikirim ke browser lewat /api/session.php dan /api/login.php; frontend
 * mengirimkannya balik di header X-CSRF-Token untuk POST/PUT/DELETE.
 */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Guard CSRF untuk request yang mengubah data (POST/PUT/DELETE).
 * Token dibandingkan dengan isi session memakai hash_equals() supaya
 * perbandingannya tidak bisa ditebak lewat timing. Permintaan dari halaman
 * lain tidak bisa membaca token ini (cookie session HttpOnly + SameSite Lax),
 * jadi tidak bisa memalsukan aksi atas nama pengguna yang sedang login.
 */
function wajib_csrf(): void
{
    $dikirim   = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $tersimpan = (string) ($_SESSION['csrf_token'] ?? '');

    if ($tersimpan === '' || $dikirim === '' || !hash_equals($tersimpan, $dikirim)) {
        kirim_error(
            'Token keamanan (CSRF) tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            403,
            ['code' => 'csrf_tidak_valid']
        );
    }
}

/** Baca body JSON. Endpoint POST/PUT sudah dijaga wajib_json(). */
function baca_input(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);

    return is_array($data) ? $data : [];
}

/** Bentuk data user yang boleh dikirim ke browser (tanpa hash password). */
function payload_user(array $u): array
{
    return [
        'id'              => (int) $u['id'],
        'nama'            => (string) $u['nama'],
        'username'        => (string) ($u['username'] ?? ''),
        'email'           => (string) $u['email'],
        'role'            => (string) $u['role'],
        'status'          => (string) ($u['status'] ?? 'aktif'),
        'target_anggaran' => (float) ($u['target_anggaran'] ?? 0),
        'created_at'      => (string) ($u['created_at'] ?? ''),
    ];
}

/**
 * Ubah nominal (angka atau teks "1.500.000") menjadi float.
 * Null jika bukan angka, supaya pemanggil bisa membedakan "kosong" dari "salah".
 */
function ke_angka($nilai): ?float
{
    if (is_int($nilai) || is_float($nilai)) {
        return (float) $nilai;
    }

    $teks = trim((string) $nilai);
    if ($teks === '') {
        return 0.0;
    }

    // Format ribuan Indonesia: "1.500.000" atau "1.500.000,50".
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $teks)) {
        return (float) str_replace(['.', ','], ['', '.'], $teks);
    }

    return is_numeric($teks) ? (float) $teks : null;
}

/** Bentuk data transaksi yang dikirim ke browser. */
function payload_transaksi(array $row): array
{
    $data = [
        'id'         => (int) $row['id'],
        'user_id'    => (int) $row['user_id'],
        'judul'      => (string) $row['judul'],
        'jenis'      => (string) $row['jenis'],
        'kategori'   => (string) $row['kategori'],
        'nominal'    => (float) $row['nominal'],
        'tanggal'    => (string) $row['tanggal'],
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];

    if (isset($row['nama_user'])) {
        $data['nama_user'] = (string) $row['nama_user'];
    }

    return $data;
}

/** Ringkasan nominal dari daftar transaksi (sudah berbentuk payload_transaksi). */
function ringkasan_transaksi(array $daftar): array
{
    $masuk  = 0.0;
    $keluar = 0.0;

    foreach ($daftar as $row) {
        if ($row['jenis'] === 'pemasukan') {
            $masuk += (float) $row['nominal'];
        } else {
            $keluar += (float) $row['nominal'];
        }
    }

    return [
        'jumlah'      => count($daftar),
        'pemasukan'   => round($masuk, 2),
        'pengeluaran' => round($keluar, 2),
        'saldo'       => round($masuk - $keluar, 2),
    ];
}

/**
 * Ubah "2026-11" menjadi [hari pertama, hari terakhir] bulan itu.
 * Format salah langsung dijawab 422.
 */
function rentang_bulan(string $bulan): array
{
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
        kirim_error('Parameter bulan harus berformat YYYY-MM.', 422, ['field' => 'bulan']);
    }

    $awal = new DateTimeImmutable($bulan . '-01');

    return [$awal->format('Y-m-d'), $awal->modify('last day of this month')->format('Y-m-d')];
}

/**
 * Pengeluaran per kategori pada satu rentang tanggal.
 * Cakupannya sama dengan daftar: klien hanya barisnya, admin semua / filter user.
 *
 * @return array<string, float>
 */
function pengeluaran_per_kategori(
    mysqli $conn,
    string $awal,
    string $akhir,
    bool $isAdmin,
    int $userId,
    ?int $filterUser
): array {
    $sql    = "SELECT kategori, COALESCE(SUM(nominal), 0) AS total
               FROM transaksi
               WHERE jenis = 'pengeluaran' AND tanggal BETWEEN ? AND ?";
    $types  = 'ss';
    $params = [$awal, $akhir];

    if (!$isAdmin) {
        $sql     .= ' AND user_id = ?';
        $types   .= 'i';
        $params[] = $userId;
    } elseif ($filterUser !== null) {
        $sql     .= ' AND user_id = ?';
        $types   .= 'i';
        $params[] = $filterUser;
    }

    $sql .= ' GROUP BY kategori';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $hasil = $stmt->get_result();

    $peta = [];
    while ($row = $hasil->fetch_assoc()) {
        $peta[(string) $row['kategori']] = (float) $row['total'];
    }
    $stmt->close();

    return $peta;
}

/**
 * Perbandingan pengeluaran per kategori: bulan terpilih vs bulan sebelumnya.
 * Kategori yang hanya muncul di salah satu bulan tetap ditampilkan.
 */
function perbandingan_bulan(
    mysqli $conn,
    string $bulan,
    bool $isAdmin,
    int $userId,
    ?int $filterUser
): array {
    [$awal, $akhir] = rentang_bulan($bulan);

    $bulanLalu              = (new DateTimeImmutable($bulan . '-01'))->modify('-1 month')->format('Y-m');
    [$awalLalu, $akhirLalu] = rentang_bulan($bulanLalu);

    $sekarang = pengeluaran_per_kategori($conn, $awal, $akhir, $isAdmin, $userId, $filterUser);
    $lalu     = pengeluaran_per_kategori($conn, $awalLalu, $akhirLalu, $isAdmin, $userId, $filterUser);

    $baris         = [];
    $totalSekarang = 0.0;
    $totalLalu     = 0.0;

    foreach (array_unique(array_merge(array_keys($sekarang), array_keys($lalu))) as $nama) {
        $nilaiSekarang = round($sekarang[$nama] ?? 0.0, 2);
        $nilaiLalu     = round($lalu[$nama] ?? 0.0, 2);

        if ($nilaiSekarang <= 0 && $nilaiLalu <= 0) {
            continue;
        }

        $totalSekarang += $nilaiSekarang;
        $totalLalu     += $nilaiLalu;

        $baris[] = [
            'nama'     => $nama,
            'sekarang' => $nilaiSekarang,
            'lalu'     => $nilaiLalu,
            'selisih'  => round($nilaiSekarang - $nilaiLalu, 2),
            'persen'   => $nilaiLalu > 0
                ? round((($nilaiSekarang - $nilaiLalu) / $nilaiLalu) * 100, 1)
                : null,
        ];
    }

    usort($baris, static function (array $a, array $b): int {
        return $b['sekarang'] <=> $a['sekarang'] ?: $b['lalu'] <=> $a['lalu'];
    });

    return [
        'bulan'          => $bulan,
        'bulan_lalu'     => $bulanLalu,
        'kategori'       => $baris,
        'total_sekarang' => round($totalSekarang, 2),
        'total_lalu'     => round($totalLalu, 2),
    ];
}

/**
 * Pemasukan & pengeluaran per bulan untuk `jumlahBulan` bulan terakhir yang
 * berakhir di $bulanAkhir (termasuk), urut lama -> baru.
 * Bulan tanpa transaksi tetap muncul dengan nilai 0 supaya grafik tidak bolong.
 * Cakupannya sama dengan daftar transaksi.
 *
 * @return array<int, array{bulan: string, pemasukan: float, pengeluaran: float}>
 */
function tren_bulanan(
    mysqli $conn,
    string $bulanAkhir,
    int $jumlahBulan,
    bool $isAdmin,
    int $userId,
    ?int $filterUser
): array {
    if ($jumlahBulan < 1) {
        $jumlahBulan = 1;
    }

    [, $akhir] = rentang_bulan($bulanAkhir);

    $kursor      = new DateTimeImmutable($bulanAkhir . '-01');
    $daftarBulan = [];
    for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
        $daftarBulan[] = $kursor->modify('-' . $i . ' month')->format('Y-m');
    }

    $sql    = "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
                      jenis,
                      COALESCE(SUM(nominal), 0) AS total
               FROM transaksi
               WHERE tanggal BETWEEN ? AND ?";
    $types  = 'ss';
    $params = [$daftarBulan[0] . '-01', $akhir];

    if (!$isAdmin) {
        $sql     .= ' AND user_id = ?';
        $types   .= 'i';
        $params[] = $userId;
    } elseif ($filterUser !== null) {
        $sql     .= ' AND user_id = ?';
        $types   .= 'i';
        $params[] = $filterUser;
    }

    $sql .= ' GROUP BY bulan, jenis';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $hasil = $stmt->get_result();

    $peta = [];
    while ($row = $hasil->fetch_assoc()) {
        $peta[(string) $row['bulan']][(string) $row['jenis']] = (float) $row['total'];
    }
    $stmt->close();

    $daftar = [];
    foreach ($daftarBulan as $bulan) {
        $daftar[] = [
            'bulan'       => $bulan,
            'pemasukan'   => round($peta[$bulan]['pemasukan'] ?? 0.0, 2),
            'pengeluaran' => round($peta[$bulan]['pengeluaran'] ?? 0.0, 2),
        ];
    }

    return $daftar;
}

/**
 * Guard API: batasi endpoint ke role tertentu.
 * Berbeda dengan wajib_role() di config/session.php yang me-redirect,
 * versi ini membalas JSON 403 supaya bisa dibaca aplikasi Vue.
 */
function wajib_role_api(array $roles, array $user): void
{
    if (!in_array((string) ($user['role'] ?? ''), $roles, true)) {
        kirim_error('Anda tidak berhak mengakses data ini.', 403, [
            'code'             => 'butuh_role',
            'role_dibutuhkan'  => array_values($roles),
        ]);
    }
}

/**
 * Ambil user yang sedang login LANGSUNG dari database.
 * Mengembalikan null jika belum login, akun sudah dihapus, atau diblokir.
 * Pengecekan ulang ke database ini meniru wajib_akun_aktif() di aplikasi lama,
 * jadi blokir dari admin langsung berlaku pada request berikutnya.
 */
function ambil_user_login(mysqli $conn): ?array
{
    if (!sesi_aktif()) {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT id, nama, username, email, role, status, target_anggaran, created_at
         FROM users WHERE id = ?"
    );
    $id = sesi_user_id();
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || (($user['status'] ?? 'aktif') === 'diblokir')) {
        return null;
    }

    return $user;
}

/** Guard: endpoint hanya bisa dipakai user yang login & akunnya aktif. */
function wajib_login(mysqli $conn): array
{
    $user = ambil_user_login($conn);

    if ($user !== null) {
        return $user;
    }

    // Kalau session masih ada tapi user tidak valid, tutup session-nya.
    if (sesi_aktif()) {
        akhiri_sesi();
        kirim_error('Sesi berakhir atau akun Anda tidak aktif lagi. Silakan masuk kembali.', 401, [
            'code' => 'sesi_berakhir',
        ]);
    }

    kirim_error('Anda belum masuk. Silakan login terlebih dahulu.', 401, [
        'code' => 'belum_login',
    ]);
}
