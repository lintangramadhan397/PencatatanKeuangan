/** Format angka menjadi rupiah: 1500000 -> "Rp 1.500.000". */
export function formatRupiah(nilai) {
  const angka = Number(nilai) || 0
  return 'Rp ' + angka.toLocaleString('id-ID', { maximumFractionDigits: 0 })
}

/**
 * Format isian nominal saat mengetik (dipakai form nanti):
 * "1500000" -> "1.500.000". Logika sama dengan formatRupiah() di
 * assets/script.js milik aplikasi lama.
 */
export function formatRibuan(nilai) {
  const bersih = String(nilai).replace(/[^\d]/g, '')
  if (!bersih) return ''
  return bersih.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
}

/** "1500000" / "1.500.000" -> 1500000 */
export function parseRibuan(nilai) {
  const bersih = String(nilai).replace(/[^\d]/g, '')
  return bersih ? Number(bersih) : 0
}

/** Format tanggal + jam (pesan bantuan) menjadi "25 Nov 2026, 14.05". */
export function formatTanggalWaktu(iso) {
  if (!iso) return '-'
  const tanggal = new Date(String(iso).replace(' ', 'T'))
  if (Number.isNaN(tanggal.getTime())) return String(iso)
  return tanggal.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

/** Bulan berjalan menurut waktu lokal (YYYY-MM), bukan UTC. */
export function bulanLokal() {
  const sekarang = new Date()
  return `${sekarang.getFullYear()}-${String(sekarang.getMonth() + 1).padStart(2, '0')}`
}

/** Format bulan "2026-11" menjadi "November 2026". */
export function formatBulan(bulan) {
  if (!bulan) return '-'
  const [tahun, nomor] = String(bulan).split('-').map(Number)
  if (!tahun || !nomor) return String(bulan)
  return new Date(tahun, nomor - 1, 1).toLocaleDateString('id-ID', {
    month: 'long',
    year: 'numeric',
  })
}

/** Inisial nama untuk avatar daftar: "Lintang Ramadhan" -> "LR". */
export function inisial(nama, maks = 2) {
  const kata = String(nama ?? '').trim().split(/\s+/).filter(Boolean)
  if (!kata.length) return '?'
  return kata.slice(0, maks).map((k) => k[0]).join('').toUpperCase()
}

/** Format tanggal ISO (2026-11-25) menjadi "25 Nov 2026". */
export function formatTanggal(iso) {
  if (!iso) return '-'
  const tanggal = new Date(String(iso).replace(' ', 'T'))
  if (Number.isNaN(tanggal.getTime())) return String(iso)
  return tanggal.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}
