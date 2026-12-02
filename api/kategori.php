<?php
/**
 * GET    /api/kategori.php            -> daftar kategori (semua user login)
 * POST   /api/kategori.php            -> tambah kategori   (admin)
 * PUT    /api/kategori.php            -> ubah nama kategori (admin)
 * DELETE /api/kategori.php?id=5       -> hapus kategori     (admin)
 *
 * Body JSON:
 *   POST   { "nama_kategori": "Hiburan" }
 *   PUT    { "id": 5, "nama_kategori": "Hiburan & Rekreasi" }
 *   DELETE ?id=5
 *
 * Catatan: tabel kategori bersifat GLOBAL (bukan milik satu user), jadi
 * tidak ada pengecekan user_id di sini. Yang dijaga adalah role: hanya admin
 * yang boleh menulis, sedangkan semua user yang login boleh membaca untuk
 * mengisi dropdown form transaksi.
 *
 * Balasan:
 *   200 { ok, kategori: [{ id, nama_kategori }] }            (GET)
 *   201 { ok, kategori: {...} }                              (POST)
 *   200 { ok, kategori: {...}, transaksi_diperbarui: n }     (PUT)
 *   200 { ok, dihapus: 1 }                                   (DELETE)
 *   401 belum login | 403 bukan admin | 404 id tidak ada
 *   409 nama sudah dipakai | 422 input tidak valid | 405 method salah
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = wajib_login($conn);

/** Bentuk data kategori yang dikirim ke browser. */
function payload_kategori(array $row): array
{
    return [
        'id'            => (int) $row['id'],
        'nama_kategori' => (string) $row['nama_kategori'],
    ];
}

/** Validasi nama kategori dari body JSON, kirim 422 kalau tidak layak. */
function nama_kategori_valid($nilai): string
{
    $nama    = trim((string) ($nilai ?? ''));
    $panjang = function_exists('mb_strlen') ? mb_strlen($nama) : strlen($nama);

    if ($nama === '') {
        kirim_error('Nama kategori tidak boleh kosong.', 422, ['field' => 'nama_kategori']);
    }
    if ($panjang > 100) {
        kirim_error('Nama kategori maksimal 100 karakter.', 422, ['field' => 'nama_kategori']);
    }

    return $nama;
}

/** Apakah nama sudah dipakai kategori lain? ($abaikan = id yang sedang diubah) */
function nama_kategori_dipakai(mysqli $conn, string $nama, int $abaikan): bool
{
    $stmt = $conn->prepare(
        "SELECT id FROM kategori WHERE nama_kategori = ? AND id <> ?"
    );
    $stmt->bind_param('si', $nama, $abaikan);
    $stmt->execute();
    $stmt->store_result();
    $dipakai = $stmt->num_rows > 0;
    $stmt->close();

    return $dipakai;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// ---------------------------------------------------------------- GET
if ($method === 'GET') {
    // Urutan abjad supaya isi dropdown form transaksi konsisten dengan index.php.
    $hasil = $conn->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");

    $daftar = [];
    while ($row = $hasil->fetch_assoc()) {
        $daftar[] = payload_kategori($row);
    }

    kirim_json(['ok' => true, 'kategori' => $daftar]);
}

// ---------------------------------------------------------------- POST
if ($method === 'POST') {
    wajib_json('POST');
    wajib_role_api(['admin'], $user);

    $input = baca_input();
    $nama  = nama_kategori_valid($input['nama_kategori'] ?? '');

    if (nama_kategori_dipakai($conn, $nama, 0)) {
        kirim_error('Nama kategori tersebut sudah ada dalam sistem.', 409, [
            'code'  => 'kategori_duplikat',
            'field' => 'nama_kategori',
        ]);
    }

    $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
    $stmt->bind_param('s', $nama);
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();

    kirim_json([
        'ok'       => true,
        'kategori' => ['id' => $id, 'nama_kategori' => $nama],
    ], 201);
}

// ---------------------------------------------------------------- PUT
if ($method === 'PUT') {
    wajib_json('PUT');
    wajib_role_api(['admin'], $user);

    $input = baca_input();
    $id    = (int) ($input['id'] ?? 0);

    if ($id <= 0) {
        kirim_error('ID kategori wajib dikirim.', 422, ['field' => 'id']);
    }

    $nama = nama_kategori_valid($input['nama_kategori'] ?? '');

    $stmt = $conn->prepare("SELECT id, nama_kategori FROM kategori WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $lama = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$lama) {
        kirim_error('Kategori tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    // Nama sama persis: tidak perlu menulis apa pun.
    if ((string) $lama['nama_kategori'] === $nama) {
        kirim_json([
            'ok'                 => true,
            'kategori'           => ['id' => $id, 'nama_kategori' => $nama],
            'transaksi_diperbarui' => 0,
        ]);
    }

    if (nama_kategori_dipakai($conn, $nama, $id)) {
        kirim_error('Nama kategori tersebut sudah ada dalam sistem.', 409, [
            'code'  => 'kategori_duplikat',
            'field' => 'nama_kategori',
        ]);
    }

    $nama_lama = (string) $lama['nama_kategori'];
    $dipindah  = 0;

    // transaksi.kategori disimpan sebagai teks (bukan foreign key), jadi
    // rename harus ikut memperbarui baris transaksi supaya tidak jadi yatim.
    $conn->begin_transaction();

    try {
        $upd = $conn->prepare("UPDATE kategori SET nama_kategori = ? WHERE id = ?");
        $upd->bind_param('si', $nama, $id);
        $upd->execute();
        $upd->close();

        $trx = $conn->prepare("UPDATE transaksi SET kategori = ? WHERE kategori = ?");
        $trx->bind_param('ss', $nama, $nama_lama);
        $trx->execute();
        $dipindah = (int) $trx->affected_rows;
        $trx->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        kirim_error('Gagal mengubah kategori. Tidak ada data yang diubah.', 500);
    }

    kirim_json([
        'ok'                   => true,
        'kategori'             => ['id' => $id, 'nama_kategori' => $nama],
        'transaksi_diperbarui' => $dipindah,
    ]);
}

// ---------------------------------------------------------------- DELETE
if ($method === 'DELETE') {
    wajib_csrf();

    wajib_role_api(['admin'], $user);

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        kirim_error('ID kategori wajib dikirim (?id=...).', 422, ['field' => 'id']);
    }

    $stmt = $conn->prepare("SELECT id FROM kategori WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $ada = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$ada) {
        kirim_error('Kategori tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    // Transaksi lama tetap menyimpan nama kategori sebagai teks dan akan
    // dihitung sebagai "Lainnya" pada grafik, sama seperti aplikasi PHP lama.
    $stmt = $conn->prepare("DELETE FROM kategori WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    kirim_json(['ok' => true, 'dihapus' => 1, 'id' => $id]);
}

// ---------------------------------------------------------------- lainnya
header('Allow: GET, POST, PUT, DELETE');
kirim_error('Metode tidak diizinkan. Gunakan GET, POST, PUT, atau DELETE.', 405);
