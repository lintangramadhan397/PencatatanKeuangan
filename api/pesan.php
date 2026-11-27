<?php
/**
 * GET    /api/pesan.php?email=klien123@gmail.com  -> riwayat pesan (publik)
 * GET    /api/pesan.php                           -> semua pesan (admin)
 * POST   /api/pesan.php    { email_klien, pesan } -> kirim pesan (publik)
 * PUT    /api/pesan.php    { id, balasan }        -> balas pesan (admin)
 * DELETE /api/pesan.php?id=3                      -> hapus pesan (admin)
 *
 * GET ?email= dan POST sengaja publik, meniru auth/hubungi_admin.php lama:
 * akun yang sedang diblokir tetap harus bisa mengirim banding tanpa login.
 * Validasi email memastikan hanya email klien terdaftar yang bisa dipakai.
 *
 * Keterbatasan yang diwarisi dari aplikasi lama: siapa pun yang tahu email
 * seorang klien bisa melihat riwayat pesannya. Jangan dipakai untuk data
 * rahasia sampai verifikasi email ditambahkan.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

/** Bentuk data pesan untuk browser. */
function payload_pesan(array $row): array
{
    return [
        'id'           => (int) $row['id'],
        'email_klien'  => (string) $row['email_klien'],
        'nama_klien'   => (string) $row['nama_klien'],
        'pesan'        => (string) $row['pesan'],
        'balasan'      => $row['balasan'] !== null ? (string) $row['balasan'] : null,
        'status_pesan' => (string) $row['status_pesan'],
        'created_at'   => (string) ($row['created_at'] ?? ''),
    ];
}

/** Cari nama klien berdasarkan email; kirim 404 kalau tidak terdaftar. */
function klien_dari_email(mysqli $conn, string $email): string
{
    $stmt = $conn->prepare(
        "SELECT nama FROM users WHERE email = ? AND role = 'klien'"
    );
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        kirim_error('Email tersebut tidak ditemukan dalam sistem klien.', 404, [
            'code'  => 'email_tidak_terdaftar',
            'field' => 'email_klien',
        ]);
    }

    return (string) $row['nama'];
}

// ---------------------------------------------------------------- GET
if ($method === 'GET') {
    $email = trim((string) ($_GET['email'] ?? ''));

    if ($email !== '') {
        $nama = klien_dari_email($conn, $email);

        $stmt = $conn->prepare(
            "SELECT * FROM pesan_bantuan WHERE email_klien = ?
             ORDER BY created_at DESC, id DESC"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $hasil  = $stmt->get_result();
        $daftar = [];
        while ($row = $hasil->fetch_assoc()) {
            $daftar[] = payload_pesan($row);
        }
        $stmt->close();

        kirim_json([
            'ok'         => true,
            'nama_klien' => $nama,
            'pesan'      => $daftar,
        ]);
    }

    // Tanpa email = kotak masuk admin.
    $admin = wajib_login($conn);
    wajib_role_api(['admin'], $admin);

    $hasil  = $conn->query("SELECT * FROM pesan_bantuan ORDER BY created_at DESC, id DESC");
    $daftar = [];
    while ($row = $hasil->fetch_assoc()) {
        $daftar[] = payload_pesan($row);
    }

    kirim_json(['ok' => true, 'pesan' => $daftar]);
}

// ---------------------------------------------------------------- POST (publik)
if ($method === 'POST') {
    wajib_json('POST');

    $input = baca_input();
    $email = trim((string) ($input['email_klien'] ?? ''));
    $pesan = trim((string) ($input['pesan'] ?? ''));

    if ($email === '') {
        kirim_error('Masukkan email akun Anda terlebih dahulu!', 422, ['field' => 'email_klien']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        kirim_error('Format email tidak valid!', 422, ['field' => 'email_klien']);
    }
    if ($pesan === '') {
        kirim_error('Isi pesan tidak boleh kosong.', 422, ['field' => 'pesan']);
    }
    if (strlen($pesan) > 5000) {
        kirim_error('Pesan maksimal 5000 karakter.', 422, ['field' => 'pesan']);
    }

    $nama = klien_dari_email($conn, $email);

    $stmt = $conn->prepare(
        "INSERT INTO pesan_bantuan (email_klien, nama_klien, pesan) VALUES (?, ?, ?)"
    );
    $stmt->bind_param('sss', $email, $nama, $pesan);
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM pesan_bantuan WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    kirim_json([
        'ok'      => true,
        'message' => 'Pesan permohonan berhasil dikirim ke Administrator!',
        'pesan'   => payload_pesan($row),
    ], 201);
}

// ---------------------------------------------------------------- PUT (balas)
if ($method === 'PUT') {
    wajib_json('PUT');

    $admin = wajib_login($conn);
    wajib_role_api(['admin'], $admin);

    $input   = baca_input();
    $id      = (int) ($input['id'] ?? 0);
    $balasan = trim((string) ($input['balasan'] ?? ''));

    if ($id <= 0) {
        kirim_error('ID pesan wajib dikirim.', 422, ['field' => 'id']);
    }
    if ($balasan === '') {
        kirim_error('Isi balasan tidak boleh kosong!', 422, ['field' => 'balasan']);
    }
    if (strlen($balasan) > 5000) {
        kirim_error('Balasan maksimal 5000 karakter.', 422, ['field' => 'balasan']);
    }

    $stmt = $conn->prepare("SELECT id FROM pesan_bantuan WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $ada = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$ada) {
        kirim_error('Pesan tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    $stmt = $conn->prepare(
        "UPDATE pesan_bantuan SET balasan = ?, status_pesan = 'dibalas' WHERE id = ?"
    );
    $stmt->bind_param('si', $balasan, $id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM pesan_bantuan WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    kirim_json(['ok' => true, 'pesan' => payload_pesan($row)]);
}

// ---------------------------------------------------------------- DELETE
if ($method === 'DELETE') {
    $admin = wajib_login($conn);
    wajib_role_api(['admin'], $admin);

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        kirim_error('ID pesan wajib dikirim (?id=...).', 422, ['field' => 'id']);
    }

    $stmt = $conn->prepare("SELECT id FROM pesan_bantuan WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $ada = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$ada) {
        kirim_error('Pesan tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    $stmt = $conn->prepare("DELETE FROM pesan_bantuan WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    kirim_json(['ok' => true, 'dihapus' => 1, 'id' => $id]);
}

// ---------------------------------------------------------------- lainnya
header('Allow: GET, POST, PUT, DELETE');
kirim_error('Metode tidak diizinkan. Gunakan GET, POST, PUT, atau DELETE.', 405);
