/**
 * Ekspor laporan transaksi di sisi browser.
 *
 * Menggantikan transaksi/ekspor_excel.php dan ekspor_pdf.php lama: isinya
 * sama (tabel laporan + total), tetapi dibuat dari data yang sudah dimuat
 * SPA sehingga tidak perlu membuka halaman PHP lagi.
 */

import { formatRupiah, formatTanggal } from '@/utils/format'

function escapeHtml(nilai) {
  return String(nilai ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
}

function rentangTeks(start, end) {
  if (!start || !end) return 'Semua tanggal'
  return `${start} s/d ${end}`
}

function barisTabel(daftar, tampilUser) {
  return daftar.map((t) => `
      <tr>
        ${tampilUser ? `<td>${escapeHtml(t.nama_user ?? '')}</td>` : ''}
        <td>${escapeHtml(formatTanggal(t.tanggal))}</td>
        <td>${escapeHtml(t.judul)}</td>
        <td>${escapeHtml(t.kategori)}</td>
        <td>${escapeHtml(t.jenis)}</td>
        <td style="text-align:right">${escapeHtml(formatRupiah(t.nominal))}</td>
      </tr>`).join('')
}

function totalDari(daftar) {
  let masuk = 0
  let keluar = 0
  daftar.forEach((t) => {
    if (t.jenis === 'pemasukan') masuk += Number(t.nominal) || 0
    else keluar += Number(t.nominal) || 0
  })
  return { masuk, keluar, saldo: masuk - keluar }
}

function htmlLaporan(daftar, { periode, start, end, tampilUser = false, untukCetak = false }) {
  const total = totalDari(daftar)
  const keterangan = periode ? `Periode: ${periode}` : `Rentang: ${rentangTeks(start, end)}`
  const kolomUser = tampilUser ? '<th>Pemilik</th>' : ''
  const gaya = `
      body { font-family: 'Segoe UI', Tahoma, sans-serif; color: #333; padding: 1.5rem; }
      h1 { font-size: 1.25rem; margin-bottom: 0.25rem; }
      p { font-size: 0.85rem; color: #666; margin-bottom: 1rem; }
      table { width: 100%; border-collapse: collapse; }
      th, td { border: 1px solid #d2d6de; padding: 0.5rem 0.65rem; font-size: 0.85rem; text-align: left; }
      th { background: #f4f6f9; text-transform: uppercase; font-size: 0.72rem; }
      tfoot td { font-weight: 700; background: #f9fafc; }`

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Keuangan e-FINANCE</title>
  ${untukCetak ? `<style>${gaya}</style>` : ''}
</head>
<body>
  <h1>Laporan Keuangan e-FINANCE</h1>
  <p>${escapeHtml(keterangan)} &middot; ${daftar.length} transaksi</p>
  <table>
    <thead>
      <tr>${kolomUser}<th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th>Jenis</th><th>Nominal</th></tr>
    </thead>
    <tbody>${barisTabel(daftar, tampilUser)}</tbody>
    <tfoot>
      <tr><td colspan="${tampilUser ? 4 : 3}">Total Pemasukan</td><td colspan="2" style="text-align:right">${escapeHtml(formatRupiah(total.masuk))}</td></tr>
      <tr><td colspan="${tampilUser ? 4 : 3}">Total Pengeluaran</td><td colspan="2" style="text-align:right">${escapeHtml(formatRupiah(total.keluar))}</td></tr>
      <tr><td colspan="${tampilUser ? 4 : 3}">Sisa Saldo</td><td colspan="2" style="text-align:right">${escapeHtml(formatRupiah(total.saldo))}</td></tr>
    </tfoot>
  </table>
</body>
</html>`
}

function unduh(namaFile, isi, tipe) {
  const blob = new Blob([isi], { type: tipe })
  const url = URL.createObjectURL(blob)
  const tautan = document.createElement('a')
  tautan.href = url
  tautan.download = namaFile
  document.body.appendChild(tautan)
  tautan.click()
  tautan.remove()
  URL.revokeObjectURL(url)
}

/** Unduh laporan sebagai file .xls (dibuka Excel, sama seperti versi PHP). */
export function eksporExcel(daftar, opsi = {}) {
  const html = htmlLaporan(daftar, opsi)
  unduh('laporan_transaksi.xls', '\uFEFF' + html, 'application/vnd.ms-excel;charset=utf-8')
}

/** Buka jendela cetak laporan (pengguna memilih "Save as PDF"). */
export function cetakLaporan(daftar, opsi = {}) {
  const jendela = window.open('', '_blank')
  if (!jendela) {
    window.alert('Popup diblokir browser. Izinkan popup untuk mencetak laporan.')
    return
  }

  jendela.document.write(htmlLaporan(daftar, { ...opsi, untukCetak: true }))
  jendela.document.close()
  jendela.focus()
  setTimeout(() => jendela.print(), 300)
}
