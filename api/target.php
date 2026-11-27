<?php
/**
 * PUT /api/target.php   -> atur target anggaran bulanan (klien)
 *
 * Body JSON: { "target_anggaran": 1500000 }   atau  "1.500.000"
 *
 * Aturan mengikuti auth/edit_target.php lama:
 *   - hanya role klien (admin 403),
 *   - nilai tidak boleh negatif,
 *   - 0 berarti "belum diatur".
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = wajib_login($conn);
wajib_role_api(['klien'], $user);
wajib_json('PUT');

$input  = baca_input();
$target = round(ke_angka($input['target_anggaran'] ?? null) ?? -1.0, 2);

if ($target < 0) {
    kirim_error('Nominal target anggaran tidak boleh minus dan harus berupa angka.', 422, [
        'field' => 'target_anggaran',
    ]);
}
if ($target > 9999999999999.99) {
    kirim_error('Nominal target anggaran terlalu besar.', 422, ['field' => 'target_anggaran']);
}

$id   = (int) $user['id'];
$stmt = $conn->prepare("UPDATE users SET target_anggaran = ? WHERE id = ?");
$stmt->bind_param('di', $target, $id);
$stmt->execute();
$stmt->close();

kirim_json([
    'ok'              => true,
    'target_anggaran' => $target,
]);
