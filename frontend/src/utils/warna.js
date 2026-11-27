/**
 * Warna kategori transaksi.
 *
 * Salinan aturan dari index.php lama:
 *   - kategori tertentu punya warna tetap sesuai maknanya,
 *   - kategori baru memakai palet cadangan yang belum terpakai,
 *   - nama kategori dibandingkan tanpa beda huruf besar/kecil.
 */

const WARNA_TETAP = {
  'makanan & minuman': '#f39c12',
  transportasi: '#3498db',
  tagihan: '#9b59b6',
  'gaji / bonus': '#00a65a',
  'uang saku': '#16a085',
  belanja: '#e74c3c',
  kesehatan: '#1abc9c',
  pendidikan: '#34495e',
  hiburan: '#d81b60',
  investasi: '#2ecc71',
  tabungan: '#7f8c8d',
  lainnya: '#95a5a6',
}

const PALET = [
  '#dd4b39', '#00a65a', '#f39c12', '#00c0ef', '#605ca8',
  '#39cccc', '#001f3f', '#d81b60', '#8e44ad', '#16a085',
  '#c0392b', '#2c3e50',
]

/** Kembalikan objek { namaKategori: warna } untuk daftar label. */
export function buatPetaWarna(labels) {
  const peta = {}
  const terpakai = []

  labels.forEach((label, index) => {
    const kunci = String(label).trim().toLowerCase()
    let warna = WARNA_TETAP[kunci]

    if (!warna) {
      warna = PALET.find((kandidat) => !terpakai.includes(kandidat))
        || PALET[index % PALET.length]
    }

    peta[label] = warna
    terpakai.push(warna)
  })

  return peta
}
