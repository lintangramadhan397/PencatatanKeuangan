<?php
/**
 * GET    /api/users.php            -> daftar semua pengguna (admin)
 * GET    /api/users.php?id=2       -> detail satu klien + riwayat transaksi
 * PUT    /api/users.php            -> ubah status akun klien (admin)
 * DELETE /api/users.php?id=2       -> hapus akun + transaksinya (admin)
 *
 * Body JSON:
 *   PUT    { "id": 2, "status": "diblokir" }   (atau "aktif")
 *
 * ATURAN:
 *   - Seluruh endpoint hanya untuk admin.
 *   - Admin tidak bisa memblokir atau menghapus akunnya sendiri.
 *   - Yang bisa diblokir hanya akun role klien (sama seperti
 *     admin/toggle_status.php lama).
 *   - Menghapus user ikut menghapus transaksi miliknya dalam satu
 *     transaksi database, supaya tidak ada baris yatim yang tidak bisa
 *     dibuka lagi dari dashboard (JOIN users akan membuangnya).
 *
 * Catatan: kolom password TIDAK pernah dikirim ke browser.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user   = wajib_login($conn);
wajib_role_api(['admin'], $user);
$userId = (int) $user['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

/** Ambil satu baris user (tanpa password) atau kirim 404. */
function ambil_user(mysqli $conn, int $id): array
{
    $stmt = $conn->prepare(
        "SELECT id, nama, username, email, role, status, target_anggaran, created_at
         FROM users WHERE id = ?"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        kirim_error('Pengguna tidak ditemukan.', 404, ['code' => 'tidak_ditemukan']);
    }

    return $row;
}

// ---------------------------------------------------------------- GET
if ($method === 'GET') {
    // Detail satu pengguna + seluruh transaksinya (admin/detail_user.php).
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $id = (int) $_GET['id'];
        if ($id <= 0) {
            kirim_error('ID pengguna tidak valid.', 422, ['field' => 'id']);
        }

        $row = ambil_user($conn, $id);

        $stmt = $conn->prepare(
            "SELECT * FROM transaksi WHERE user_id = ? ORDER BY tanggal DESC, id DESC"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $hasil  = $stmt->get_result();
        $daftar = [];
        while ($t = $hasil->fetch_assoc()) {
            $daftar[] = payload_transaksi($t);
        }
        $stmt->close();

        kirim_json([
            'ok'        => true,
            'user'      => payload_user($row),
            'transaksi' => $daftar,
            'ringkasan' => ringkasan_transaksi($daftar),
        ]);
    }

    // Daftar semua pengguna + jumlah & total nominal transaksinya.
    $sql = "SELECT u.id, u.nama, u.username, u.email, u.role, u.status,
                   u.target_anggaran, u.created_at,
                   COUNT(t.id) AS jumlah_transaksi,
                   COALESCE(SUM(t.nominal), 0) AS total_nominal
            FROM users u
            LEFT JOIN transaksi t ON t.user_id = u.id
            GROUP BY u.id
            ORDER BY u.created_at DESC, u.id DESC";
    $hasil = $conn->query($sql);

    $daftar = [];
    while ($row = $hasil->fetch_assoc()) {
        $data                    = payload_user($row);
        $data['jumlah_transaksi'] = (int) $row['jumlah_transaksi'];
        $data['total_nominal']    = (float) $row['total_nominal'];
        $daftar[]                 = $data;
    }

    kirim_json(['ok' => true, 'users' => $daftar]);
}

// ---------------------------------------------------------------- PUT (status)
if ($method === 'PUT') {
    wajib_json('PUT');

    $input  = baca_input();
    $id     = (int) ($input['id'] ?? 0);
    $status = strtolower(trim((string) ($input['status'] ?? '')));

    if ($id <= 0) {
        kirim_error('ID pengguna wajib dikirim.', 422, ['field' => 'id']);
    }
    if (!in_array($status, ['aktif', 'diblokir'], true)) {
        kirim_error('Status harus "aktif" atau "diblokir".', 422, ['field' => 'status']);
    }
    if ($id === $userId) {
        kirim_error('Anda tidak bisa mengubah status akun Anda sendiri.', 422, ['code' => 'akun_sendiri']);
    }

    $lama = ambil_user($conn, $id);

    if ((string) $lama['role'] !== 'klien') {
        kirim_error('Hanya akun klien yang bisa diblokir/diaktifkan.', 422, ['code' => 'bukan_klien']);
    }

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    $stmt->close();

    kirim_json([
        'ok'   => true,
        'user' => payload_user(ambil_user($conn, $id)),
    ]);
}

// ---------------------------------------------------------------- DELETE
if ($method === 'DELETE') {
    wajib_csrf();

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        kirim_error('ID pengguna wajib dikirim (?id=...).', 422, ['field' => 'id']);
    }
    if ($id === $userId) {
        kirim_error('Anda tidak bisa menghapus akun Anda sendiri.', 422, ['code' => 'akun_sendiri']);
    }

    ambil_user($conn, $id);

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("DELETE FROM transaksi WHERE user_id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $transaksi_dihapus = (int) $stmt->affected_rows;
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        kirim_error('Gagal menghapus pengguna. Tidak ada data yang diubah.', 500);
    }

    kirim_json([
        'ok'                => true,
        'dihapus'           => 1,
        'id'                => $id,
        'transaksi_dihapus' => $transaksi_dihapus,
    ]);
}

// ---------------------------------------------------------------- lainnya
header('Allow: GET, PUT, DELETE');
kirim_error('Metode tidak diizinkan. Gunakan GET, PUT, atau DELETE.', 405);
