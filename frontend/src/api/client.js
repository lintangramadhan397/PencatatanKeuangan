/**
 * Pembungkus fetch untuk API PHP.
 *
 * - credentials: 'include' -> cookie session EFINANCE_SESSID ikut terkirim.
 * - Content-Type: application/json -> syarat endpoint POST di api/bootstrap.php
 *   (sekaligus penangkal CSRF lewat form biasa).
 * - Semua error diubah menjadi ApiError supaya komponen cukup menangkap satu tipe.
 */

export class ApiError extends Error {
  constructor(message, status, payload = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.payload = payload
  }
}

export async function api(path, { method = 'GET', body } = {}) {
  let response

  try {
    response = await fetch(path, {
      method,
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'fetch',
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new ApiError('Tidak bisa menghubungi server. Periksa Apache/PHP Anda.', 0)
  }

  const teks = await response.text()
  let data = null

  try {
    data = teks ? JSON.parse(teks) : null
  } catch {
    // Balasan bukan JSON: biasanya halaman error PHP/Apache.
    throw new ApiError(
      `Balasan server bukan JSON (HTTP ${response.status}). Periksa log Apache/PHP.`,
      response.status,
    )
  }

  if (!response.ok) {
    throw new ApiError(
      data?.error || `Permintaan gagal (HTTP ${response.status}).`,
      response.status,
      data,
    )
  }

  return data
}
