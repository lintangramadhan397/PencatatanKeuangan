<?php
/**
 * GET    /api/transaksi.php                 -> daftar transaksi + ringkasan
 * GET    /api/transaksi.php?id=12           -> satu transaksi
 * POST   /api/transaksi.php                 -> catat transaksi baru (klien)
 * PUT    /api/transaksi.php                 -> ubah transaksi (pemilik / admin)
 * DELETE /api/transaksi.php?id=12           -> hapus transaksi (pemilik / admin)
 *
 * Parameter GET (opsional):
 *   bulan=2026-11                                 filter satu bulan (unit utama SPA)
 *   start_date=2026-11-01 & end_date=2026-11-30   filter rentang tanggal bebas
 *   user_id=2                                     hanya admin, filter klien tertentu
 *
 * Balasan daftar juga memuat:
 *   bulan_berjalan { bulan, pengeluaran }  -> dasar progress target bulanan,
 *                                            tidak ikut berubah saat melihat bulan lain
 *   bulan + perbandingan {...}             -> hanya jika ?bulan= dikirim:
 *                                            pengeluaran bulan itu vs bulan sebelumnya
 *
 * Body JSON:
 *   POST   { judul, jenis, kategori, nominal, tanggal }
 *   PUT    { id, ...field yang diubah }  (field lain memakai nilai lama)
 *
 * ATURAN AKSES (penjagaan sebenarnya ada di SQL, bukan hanya di UI):
 *   - GET    : klien hanya baris dengan user_id = session; admin semua baris.
 *   - POST   : hanya klien. user_id SELALU diambil dari session, bukan body,
 *              jadi klien tidak bisa menitipkan transaksi ke akun lain.
 *   - PUT    : klien hanya barisnya sendiri (WHERE id = ? AND user_id = ?),
 *              admin boleh mengubah milik siapa saja (seperti edit.php lama).
 *   - DELETE : sama seperti PUT.
 *   - Baris milik user lain dijawab 404 (bukan 403) supaya keberadaannya
 *     tidak bocor ke penyerang.
 *
 * nominal menerima angka JSON (150000) atau teks format Rupiah ("150.000").
 * tanggal wajib format YYYY-MM-DD.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user    = wajib_login($conn);
$userId  = (int) $user['id'];
$isAdmin = ((string) $user['role']) === 'admin';
$method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

/**
 * Ambil satu transaksi sesuai hak akses user.
 * Klien: hanya miliknya sendiri. Admin: semua. Null jika tidak ada / bukan haknya.
 */
function ambil_transaksi(mysqli $conn, int $id, array $user): ?array
{
    $sql = "SELECT t.*, u.nama AS nama_user
            FROM transaksi t
            JOIN users u ON u.id = t.user_id
            WHERE t.id = ?";

    if ((string) $user['role'] !== 'admin') {
        $sql .= " AND t.user_id = ?";
        $stmt = $conn->prepare($sql);
        $uid  = (int) $user['id'];
        $stmt->bind_param('ii', $id, $uid);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
    }

    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/** Validasi tanggal YYYY-MM-DD yang benar-benar ada di kalender. */
function tanggal_valid(string $teks): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $teks);

    return $d !== false && $d->format('Y-m-d') === $teks;
}

/**
 * Gabungkan input dengan nilai lama (untuk PUT), lalu validasi hasil akhirnya.
 * Mengembalikan array siap simpan atau langsung mengirim 422.
 */
function validasi_transaksi(mysqli $conn, array $input, ?array $lama): array
{
    $judul = trim((string) ($input['judul'] ?? $lama['judul'] ?? ''));
    $panjang = function_exists('mb_strlen') ? mb_strlen($judul) : strlen($judul);

    if ($judul === '') {
        kirim_error('Keterangan transaksi wajib diisi.', 422, ['field' => 'judul']);
    }
    if ($panjang > 150) {
        kirim_error('Keterangan transaksi maksimal 150 karakter.', 422, ['field' => 'judul']);
    }

    $jenis = strtolower(trim((string) ($input['jenis'] ?? $lama['jenis'] ?? '')));
    if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
        kirim_error('Jenis transaksi harus "pemasukan" atau "pengeluaran".', 422, ['field' => 'jenis']);
    }

    $kategori = trim((string) ($input['kategori'] ?? $lama['kategori'] ?? ''));
    if ($kategori === '') {
        kirim_error('Kategori wajib dipilih.', 422, ['field' => 'kategori']);
    }

    // Kategori harus terdaftar di master supaya grafik tidak menerima nama asing.
    $stmt = $conn->prepare("SELECT id FROM kategori WHERE nama_kategori = ?");
    $stmt->bind_param('s', $kategori);
    $stmt->execute();
    $stmt->store_result();
    $terdaftar = $stmt->num_rows > 0;
    $stmt->close();

    if (!$terdaftar) {
        kirim_error('Kategori "' . $kategori . '" tidak terdaftar di master kategori.', 422, [
            'code'  => 'kategori_tidak_dikenal',
            'field' => 'kategori',
        ]);
    }

    $nominal = round(ke_angka($input['nominal'] ?? $lama['nominal'] ?? 0) ?? 0.0, 2);
    if ($nominal <= 0) {
        kirim_error('Nominal harus lebih besar dari 0.', 422, ['field' => 'nominal']);
    }
    if ($nominal > 9999999999999.99) {
        kirim_error('Nominal terlalu besar.', 422, ['field' => 'nominal']);
    }

    $tanggal = trim((string) ($input['tanggal'] ?? $lama['tanggal'] ?? ''));
    if (!tanggal_valid($tanggal)) {
        kirim_error('Tanggal harus berformat YYYY-MM-DD dan valid.', 422, ['field' => 'tanggal']);
    }

    return [
        'judul'    => $judul,
        'jenis'    => $jenis,
        'kategori' => $kategori,
        'nominal'  => $nominal,
        'tanggal'  => $tanggal,
    ];
}

// ---------------------------------------------------------------- GET
if ($method === 'GET') {
    // Satu transaksi berdasarkan id.
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $id = (int) $_GET['id'];
        if ($id <= 0) {
            kirim_error('ID transaksi tidak valid.', 422, ['field' => 'id']);
        }

        $row = ambil_transaksi($conn, $id, $user);
        if ($row === null) {
            kirim_error('Transaksi tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
        }

        kirim_json(['ok' => true, 'transaksi' => payload_transaksi($row)]);
    }

    $where      = [];
    $params     = [];
    $types      = '';
    $filterUser = null;

    // Kunci kepemilikan data: klien tidak pernah bisa melihat baris user lain.
    if (!$isAdmin) {
        $where[]  = 't.user_id = ?';
        $params[] = $userId;
        $types   .= 'i';
    } elseif (isset($_GET['user_id']) && $_GET['user_id'] !== '') {
        $filterUser = (int) $_GET['user_id'];
        if ($filterUser <= 0) {
            kirim_error('Filter user_id tidak valid.', 422, ['field' => 'user_id']);
        }
        $where[]  = 't.user_id = ?';
        $params[] = $filterUser;
        $types   .= 'i';
    }

    $bulan   = trim((string) ($_GET['bulan'] ?? ''));
    $mulai   = trim((string) ($_GET['start_date'] ?? ''));
    $selesai = trim((string) ($_GET['end_date'] ?? ''));

    if ($bulan !== '' && ($mulai !== '' || $selesai !== '')) {
        kirim_error('Gunakan bulan atau start_date/end_date, jangan keduanya.', 422, [
            'field' => 'bulan',
        ]);
    }

    if ($bulan !== '') {
        [$awalBulan, $akhirBulan] = rentang_bulan($bulan);

        $where[]  = 't.tanggal BETWEEN ? AND ?';
        $params[] = $awalBulan;
        $params[] = $akhirBulan;
        $types   .= 'ss';
    } elseif ($mulai !== '' || $selesai !== '') {
        if ($mulai === '' || $selesai === '') {
            kirim_error('start_date dan end_date harus dikirim bersama.', 422, ['field' => 'tanggal']);
        }
        if (!tanggal_valid($mulai) || !tanggal_valid($selesai)) {
            kirim_error('Format tanggal filter harus YYYY-MM-DD dan valid.', 422, ['field' => 'tanggal']);
        }
        if ($mulai > $selesai) {
            kirim_error('start_date tidak boleh setelah end_date.', 422, ['field' => 'tanggal']);
        }

        $where[]  = 't.tanggal BETWEEN ? AND ?';
        $params[] = $mulai;
        $params[] = $selesai;
        $types   .= 'ss';
    }

    $sql = "SELECT t.*, u.nama AS nama_user
            FROM transaksi t
            JOIN users u ON u.id = t.user_id";

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY t.tanggal DESC, t.id DESC';

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $hasil = $stmt->get_result();

    $daftar = [];
    while ($row = $hasil->fetch_assoc()) {
        $daftar[] = payload_transaksi($row);
    }
    $stmt->close();

    // Bulan berjalan dihitung terpisah dari filter: target anggaran bersifat
    // bulanan, jadi progress-nya tidak boleh ikut berubah saat melihat bulan lain.
    $hariIni      = new DateTimeImmutable('today');
    $bulanBerjalan = $hariIni->format('Y-m');
    [$awalKini, $akhirKini] = rentang_bulan($bulanBerjalan);
    $pengeluaranKini = array_sum(
        pengeluaran_per_kategori($conn, $awalKini, $akhirKini, $isAdmin, $userId, $filterUser)
    );

    $respons = [
        'ok'              => true,
        'transaksi'       => $daftar,
        'ringkasan'       => ringkasan_transaksi($daftar),
        'bulan_berjalan'  => [
            'bulan'       => $bulanBerjalan,
            'pengeluaran' => round((float) $pengeluaranKini, 2),
        ],
        // Tren selalu 12 bulan terakhir yang berakhir di bulan terpilih
        // (atau bulan berjalan bila tanpa filter bulan), bukan mengikuti
        // rentang tanggal bebas.
        'tren'            => tren_bulanan(
            $conn,
            $bulan !== '' ? $bulan : $bulanBerjalan,
            12,
            $isAdmin,
            $userId,
            $filterUser
        ),
    ];

    if ($bulan !== '') {
        $respons['bulan']         = $bulan;
        $respons['perbandingan']  = perbandingan_bulan($conn, $bulan, $isAdmin, $userId, $filterUser);
    }

    kirim_json($respons);
}

// ---------------------------------------------------------------- POST
if ($method === 'POST') {
    wajib_json('POST');
    wajib_role_api(['klien'], $user);

    $data = validasi_transaksi($conn, baca_input(), null);

    // user_id diambil dari session, BUKAN dari body.
    $stmt = $conn->prepare(
        "INSERT INTO transaksi (user_id, judul, jenis, kategori, nominal, tanggal)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        'isssds',
        $userId,
        $data['judul'],
        $data['jenis'],
        $data['kategori'],
        $data['nominal'],
        $data['tanggal']
    );
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();

    $row = ambil_transaksi($conn, $id, $user);
    kirim_json(['ok' => true, 'transaksi' => payload_transaksi($row)], 201);
}

// ---------------------------------------------------------------- PUT
if ($method === 'PUT') {
    wajib_json('PUT');

    $input = baca_input();
    $id    = (int) ($input['id'] ?? 0);

    if ($id <= 0) {
        kirim_error('ID transaksi wajib dikirim.', 422, ['field' => 'id']);
    }

    // Sekaligus menolak baris milik user lain (404 untuk klien).
    $lama = ambil_transaksi($conn, $id, $user);
    if ($lama === null) {
        kirim_error('Transaksi tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    $data = validasi_transaksi($conn, $input, $lama);

    if ($isAdmin) {
        $stmt = $conn->prepare(
            "UPDATE transaksi
             SET judul = ?, jenis = ?, kategori = ?, nominal = ?, tanggal = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            'sssdsi',
            $data['judul'],
            $data['jenis'],
            $data['kategori'],
            $data['nominal'],
            $data['tanggal'],
            $id
        );
    } else {
        $stmt = $conn->prepare(
            "UPDATE transaksi
             SET judul = ?, jenis = ?, kategori = ?, nominal = ?, tanggal = ?
             WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param(
            'sssdsii',
            $data['judul'],
            $data['jenis'],
            $data['kategori'],
            $data['nominal'],
            $data['tanggal'],
            $id,
            $userId
        );
    }

    $stmt->execute();
    $stmt->close();

    $row = ambil_transaksi($conn, $id, $user);
    kirim_json(['ok' => true, 'transaksi' => payload_transaksi($row)]);
}

// ---------------------------------------------------------------- DELETE
if ($method === 'DELETE') {
    wajib_csrf();

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        kirim_error('ID transaksi wajib dikirim (?id=...).', 422, ['field' => 'id']);
    }

    $lama = ambil_transaksi($conn, $id, $user);
    if ($lama === null) {
        kirim_error('Transaksi tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    if ($isAdmin) {
        $stmt = $conn->prepare("DELETE FROM transaksi WHERE id = ?");
        $stmt->bind_param('i', $id);
    } else {
        $stmt = $conn->prepare("DELETE FROM transaksi WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $userId);
    }

    $stmt->execute();
    $stmt->close();

    kirim_json(['ok' => true, 'dihapus' => 1, 'id' => $id]);
}

// ---------------------------------------------------------------- lainnya
header('Allow: GET, POST, PUT, DELETE');
kirim_error('Metode tidak diizinkan. Gunakan GET, POST, PUT, atau DELETE.', 405);
