/**
 * Pembungkus fetch untuk API PHP.
 *
 * - credentials: 'include' -> cookie session EFINANCE_SESSID ikut terkirim.
 * - Content-Type: application/json -> syarat endpoint POST di api/bootstrap.php
 *   (sekaligus penangkal CSRF lewat form biasa).
 * - X-CSRF-Token -> token dari session (lihat wajib_csrf() di
 *   api/bootstrap.php), wajib untuk POST/PUT/DELETE. Token didapat dari
 *   /api/session.php dan /api/login.php.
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

/** Token CSRF session aktif; null sebelum /api/session.php atau login dipanggil. */
let csrfToken = null

/** Simpan token CSRF dari balasan server (session.php / login.php). */
export function setCsrfToken(token) {
  csrfToken = typeof token === 'string' && token !== '' ? token : null
}

/**
 * Ambil token CSRF terbaru dari server. Dipakai saat token lama ditolak
 * (mis. session habis lalu login ulang di tab lain).
 */
export async function muatTokenCsrf() {
  try {
    const response = await fetch('/api/session.php', {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    const data = await response.json()
    setCsrfToken(data?.csrf_token)
    return csrfToken
  } catch {
    return null
  }
}

/** Satu kali percobaan request; mengembalikan respons mentah + body JSON. */
async function kirimPermintaan(path, method, body) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'fetch',
  }

  if (csrfToken && method !== 'GET') {
    headers['X-CSRF-Token'] = csrfToken
  }

  let response

  try {
    response = await fetch(path, {
      method,
      credentials: 'include',
      headers,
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

  return { response, data }
}

export async function api(path, { method = 'GET', body } = {}) {
  let { response, data } = await kirimPermintaan(path, method, body)

  // Token kedaluwarsa/hilang: ambil token baru sekali, lalu ulangi permintaan.
  if (response.status === 403 && data?.code === 'csrf_tidak_valid' && method !== 'GET') {
    if (await muatTokenCsrf()) {
      ;({ response, data } = await kirimPermintaan(path, method, body))
    }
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
