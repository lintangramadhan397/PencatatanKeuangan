<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { bulanLokal, formatBulan, formatRupiah } from '@/utils/format'
import { buatPetaWarna } from '@/utils/warna'
import { cetakLaporan, eksporExcel } from '@/utils/ekspor'
import TransaksiForm from '@/components/TransaksiForm.vue'
import TransaksiTable from '@/components/TransaksiTable.vue'
import BudgetProgress from '@/components/BudgetProgress.vue'
import BarChart from '@/components/BarChart.vue'
import PerbandinganKategori from '@/components/PerbandinganKategori.vue'
import TrenBulananChart from '@/components/TrenBulananChart.vue'

const auth = useAuthStore()
const router = useRouter()

const kategori = ref([])
const daftar = ref([])
const ringkasan = ref({ jumlah: 0, pemasukan: 0, pengeluaran: 0, saldo: 0 })
const memuat = ref(false)
const menyimpan = ref(false)
const error = ref('')
const errorSimpan = ref('')
const sukses = ref('')
const editItem = ref(null)
const formTerbuka = ref(false)
const panelDialog = ref(null)
const tombolFab = ref(null)
let pembukaFokus = null
const perbandingan = ref(null)
const tren = ref([])
const bulanBerjalan = ref({ bulan: '', pengeluaran: 0 })

const bulan = ref(bulanLokal())

const target = computed(() => Number(auth.user?.target_anggaran) || 0)
const labelBulan = computed(() => formatBulan(bulan.value))

const dataBar = computed(() => [
  { label: 'Pemasukan', value: ringkasan.value.pemasukan, color: '#00a65a' },
  { label: 'Pengeluaran', value: ringkasan.value.pengeluaran, color: '#dd4b39' },
  { label: 'Saldo Akhir', value: ringkasan.value.saldo, color: '#00c0ef' },
])

const dataKategori = computed(() => {
  const peta = {}
  kategori.value.forEach((k) => {
    peta[k.nama_kategori] = 0
  })
  if (!Object.prototype.hasOwnProperty.call(peta, 'Lainnya')) peta.Lainnya = 0

  daftar.value.forEach((t) => {
    if (t.jenis !== 'pengeluaran') return
    const nominal = Number(t.nominal) || 0
    if (Object.prototype.hasOwnProperty.call(peta, t.kategori)) peta[t.kategori] += nominal
    else peta.Lainnya += nominal
  })

  const label = Object.keys(peta)
  const warna = buatPetaWarna(label)

  return label
    .map((nama) => ({ label: nama, value: peta[nama], color: warna[nama] }))
    .sort((a, b) => b.value - a.value)
})

// Kategori tanpa pengeluaran tidak ditampilkan: baris kosong hanya menambah tinggi.
const kategoriTampil = computed(() => dataKategori.value.filter((k) => k.value > 0))
const totalKategori = computed(() => kategoriTampil.value.reduce((jumlah, k) => jumlah + k.value, 0))

function persenKategori(nilai) {
  if (totalKategori.value <= 0) return '0%'
  return Math.round((nilai / totalKategori.value) * 100) + '%'
}

function keLogin() {
  auth.user = null
  router.replace({ name: 'login', query: { pesan: 'sesi_berakhir' } })
}

async function muat() {
  error.value = ''

  // Input bulan yang dikosongkan kembali ke bulan berjalan, bukan menampilkan semua data.
  if (!/^\d{4}-\d{2}$/.test(bulan.value)) {
    bulan.value = bulanLokal()
  }

  memuat.value = true
  try {
    const [hasilKategori, hasilTransaksi] = await Promise.all([
      api('/api/kategori.php'),
      api(`/api/transaksi.php?bulan=${encodeURIComponent(bulan.value)}`),
    ])

    kategori.value = hasilKategori.kategori
    daftar.value = hasilTransaksi.transaksi
    ringkasan.value = hasilTransaksi.ringkasan
    perbandingan.value = hasilTransaksi.perbandingan
    tren.value = hasilTransaksi.tren ?? []
    bulanBerjalan.value = hasilTransaksi.bulan_berjalan
  } catch (err) {
    if (err.status === 401) {
      keLogin()
      return
    }
    error.value = err.message
  } finally {
    memuat.value = false
  }
}

function keBulanIni() {
  bulan.value = bulanBerjalan.value.bulan || bulanLokal()
  muat()
}

function bukaForm(event) {
  // Ambil dari event, bukan activeElement: Safari tidak memfokuskan tombol saat diklik.
  // CTA empty state memanggil tanpa event, jadi aman bila tidak ada.
  pembukaFokus = event?.currentTarget ?? null
  errorSimpan.value = ''
  formTerbuka.value = true
}

function tutupForm() {
  // Selama request simpan berjalan, dialog tidak boleh ditutup lewat jalur mana pun.
  if (menyimpan.value) return
  formTerbuka.value = false
  editItem.value = null
}

function mulaiEdit(t, event) {
  editItem.value = t
  bukaForm(event)
}

// Galat simpan dari server tidak boleh menetap setelah isian diperbaiki.
function bersihkanGalatSimpan() {
  errorSimpan.value = ''
}

function onEscape(e) {
  if (e.key === 'Escape') tutupForm()
}

// Tab/Shift+Tab berputar di dalam dialog, tidak keluar ke halaman di belakangnya.
function jagaTab(e) {
  const fokus = [
    ...panelDialog.value.querySelectorAll(
      'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])',
    ),
  ]
  if (!fokus.length) return

  const pertama = fokus[0]
  const terakhir = fokus[fokus.length - 1]

  if (e.shiftKey && document.activeElement === pertama) {
    e.preventDefault()
    terakhir.focus()
  } else if (!e.shiftKey && document.activeElement === terakhir) {
    e.preventDefault()
    pertama.focus()
  }
}

async function simpan(payload) {
  errorSimpan.value = ''
  sukses.value = ''
  menyimpan.value = true

  const sedangUbah = Boolean(editItem.value)

  try {
    if (sedangUbah) {
      await api('/api/transaksi.php', {
        method: 'PUT',
        body: { id: editItem.value.id, ...payload },
      })
    } else {
      await api('/api/transaksi.php', { method: 'POST', body: payload })
    }
  } catch (err) {
    if (err.status === 401) {
      keLogin()
      return
    }
    // Tetap di dalam dialog agar pesan tidak tertutup overlay blur.
    errorSimpan.value = err.message
    return
  } finally {
    // Kunci dilepas tepat sekali; kegagalan sudah `return` dengan dialog terbuka.
    menyimpan.value = false
  }

  tutupForm()
  await muat()
  sukses.value = sedangUbah ? 'Transaksi berhasil diperbarui.' : 'Transaksi berhasil disimpan.'
}

async function hapus(t) {
  if (!window.confirm(`Yakin ingin menghapus transaksi "${t.judul}"?`)) return

  error.value = ''
  sukses.value = ''
  try {
    await api(`/api/transaksi.php?id=${t.id}`, { method: 'DELETE' })
    if (editItem.value?.id === t.id) tutupForm()
    await muat()
    sukses.value = 'Transaksi berhasil dihapus.'
  } catch (err) {
    if (err.status === 401) {
      keLogin()
      return
    }
    error.value = err.message
  }
}

function ekspor(excel) {
  const opsi = { periode: labelBulan.value }
  if (excel) eksporExcel(daftar.value, opsi)
  else cetakLaporan(daftar.value, opsi)
}

// Dialog form menutupi seluruh halaman: kunci scroll latar, fokuskan field
// pertama, tangkap Esc, dan kembalikan fokus ke tombol pembuka saat ditutup.
function aturDialog(buka) {
  document.body.style.overflow = buka ? 'hidden' : ''
  window.removeEventListener('keydown', onEscape)

  if (buka) {
    window.addEventListener('keydown', onEscape)
    panelDialog.value?.querySelector('input, select, textarea')?.focus()
  } else if (pembukaFokus?.isConnected) {
    pembukaFokus.focus()
  } else {
    // Tombol cepat dilepas dari DOM selama dialog, jadi fokus kembali ke versi barunya.
    tombolFab.value?.focus()
  }

  if (!buka) pembukaFokus = null
}

watch(formTerbuka, aturDialog, { flush: 'post' })
onUnmounted(() => aturDialog(false))

onMounted(async () => {
  // Baca ulang session: menangkap akun yang baru diblokir atau target yang berubah.
  await auth.fetchSession()
  if (!auth.isAuthenticated) {
    keLogin()
    return
  }
  await muat()
})
</script>

<template>
  <div class="container client-dashboard-content bento-page">
    <header class="bento-head">
      <div>
        <p class="bento-eyebrow">Dashboard keuangan</p>
        <h2>Halo, {{ auth.displayName }} 👋</h2>
        <p class="bento-sub">Ringkasan {{ labelBulan }} dalam satu tampilan.</p>
      </div>
      <RouterLink to="/target" class="bento-pill">🎯 Atur Target</RouterLink>
    </header>

    <p v-if="error" class="alert-api error">{{ error }}</p>
    <p v-if="sukses" class="alert-api sukses">{{ sukses }}</p>

    <div class="bento-grid">
      <section class="tile tile-saldo">
        <div class="tile-top">
          <p class="tile-label">Saldo {{ labelBulan }}</p>
          <span class="saldo-chip" :class="ringkasan.saldo < 0 ? 'negatif' : 'positif'">
            {{ ringkasan.saldo < 0 ? 'Defisit' : 'Surplus' }}
          </span>
        </div>
        <p class="saldo-angka">{{ formatRupiah(ringkasan.saldo) }}</p>
        <div class="saldo-meta">
          <div class="meta">
            <span class="meta-ikon masuk" aria-hidden="true">↑</span>
            <div>
              <small>Pemasukan</small>
              <strong>{{ formatRupiah(ringkasan.pemasukan) }}</strong>
            </div>
          </div>
          <div class="meta">
            <span class="meta-ikon keluar" aria-hidden="true">↓</span>
            <div>
              <small>Pengeluaran</small>
              <strong>{{ formatRupiah(ringkasan.pengeluaran) }}</strong>
            </div>
          </div>
        </div>
        <button type="button" class="bento-cta" @click="bukaForm">＋ Catat Transaksi</button>
      </section>

      <!-- Target memakai pengeluaran bulan berjalan, bukan bulan yang dipilih. -->
      <section class="tile tile-anggaran">
        <BudgetProgress
          :total-keluar="bulanBerjalan.pengeluaran"
          :target="target"
          :bulan="bulanBerjalan.bulan"
        />
      </section>

      <section class="tile tile-tren">
        <TrenBulananChart :data="tren" :bulan="bulan" />
      </section>

      <section class="tile tile-kategori">
        <h3 class="tile-judul">Proporsi pengeluaran</h3>
        <p class="tile-sub">{{ labelBulan }} · total {{ formatRupiah(totalKategori) }}</p>
        <ul v-if="kategoriTampil.length" class="kategori-daftar">
          <li v-for="k in kategoriTampil" :key="k.label">
            <span class="kat-warna" :style="{ background: k.color }" aria-hidden="true"></span>
            <span class="kat-nama">{{ k.label }}</span>
            <span class="kat-nilai">{{ formatRupiah(k.value) }}</span>
            <span class="kat-persen">{{ persenKategori(k.value) }}</span>
            <span class="kat-bar" aria-hidden="true">
              <i :style="{ width: persenKategori(k.value), background: k.color }"></i>
            </span>
          </li>
        </ul>
        <p v-else class="kat-kosong">Belum ada pengeluaran pada {{ labelBulan }}.</p>
      </section>

      <section class="tile tile-bar">
        <h3 class="tile-judul">Pemasukan vs pengeluaran</h3>
        <p class="tile-sub">{{ labelBulan }}</p>
        <div class="canvas-wrapper">
          <BarChart :items="dataBar" />
        </div>
      </section>

      <section class="tile tile-perbandingan">
        <PerbandinganKategori :data="perbandingan" ringkas />
      </section>

      <section class="tile tile-transaksi">
        <div class="table-header" style="flex-direction: column; align-items: stretch; gap: 1rem">
        <div class="baris-aksi">
          <h3>Riwayat Transaksi — {{ labelBulan }}</h3>
          <div class="tombol-grup">
            <button
              type="button"
              class="btn-filter"
              style="background: #3c8dbc"
              @click="bukaForm"
            >
              ➕ Catat Transaksi
            </button>
            <button type="button" class="btn-filter" style="background: #00a65a" @click="ekspor(true)">
              📥 Ekspor Excel
            </button>
            <button type="button" class="btn-filter" style="background: #dd4b39" @click="ekspor(false)">
              🖨️ Cetak / PDF
            </button>
          </div>
        </div>

        <form class="filter-date-form" @submit.prevent="muat">
          <div class="baris-filter">
            <label for="pilihBulan">Bulan:</label>
            <input id="pilihBulan" v-model="bulan" type="month" class="filter-input" required />
            <button type="submit" class="btn-filter" :disabled="memuat">Tampilkan</button>
            <button
              v-if="bulan !== bulanBerjalan.bulan"
              type="button"
              class="btn-reset-filter"
              @click="keBulanIni"
            >
              Bulan ini
            </button>
            <span v-if="memuat" class="memuat">Memuat...</span>
          </div>
        </form>
      </div>

      <TransaksiTable
        :daftar="daftar"
        :memuat="memuat"
        boleh-tambah
        @tambah="bukaForm"
        @edit="mulaiEdit"
        @hapus="hapus"
        @muat-ulang="muat"
      />
      </section>
    </div>

    <!-- Tombol cepat di HP: selalu terjangkau tanpa menggulir ke tabel. -->
    <button v-if="!formTerbuka" ref="tombolFab" type="button" class="fab-catat" @click="bukaForm">
      <span aria-hidden="true">＋</span> Catat Transaksi
    </button>

    <Teleport to="body">
      <div v-if="formTerbuka" class="modal-latar" @click.self="tutupForm">
        <div
          ref="panelDialog"
          class="modal-panel"
          role="dialog"
          aria-modal="true"
          aria-label="Form transaksi"
          :aria-busy="menyimpan"
          @keydown.tab="jagaTab"
        >
          <button
            type="button"
            class="modal-tutup"
            aria-label="Tutup form"
            :disabled="menyimpan"
            @click="tutupForm"
          >
            ✕
          </button>
          <TransaksiForm
            :kategori="kategori"
            :transaksi="editItem"
            :sedang-simpan="menyimpan"
            :galat-simpan="errorSimpan"
            @simpan="simpan"
            @batal="tutupForm"
            @ubah="bersihkanGalatSimpan"
          />
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.alert-api {
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
}

.alert-api.error {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

.alert-api.sukses {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.baris-aksi {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  width: 100%;
}

.tombol-grup {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.baris-filter {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-wrap: wrap;
}

.baris-filter label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #333333;
}

.memuat {
  font-size: 0.8rem;
  color: #888888;
}

/* Dialog form transaksi: melayang di atas tabel yang diburamkan. */
.modal-latar {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  background: rgba(20, 28, 36, 0.45);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
}

.modal-panel {
  position: relative;
  width: min(460px, 100%);
  max-height: calc(100vh - 3rem);
  overflow-y: auto;
  border-radius: 8px;
}

.modal-panel :deep(.form-box) {
  margin-bottom: 0;
}

.modal-tutup {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: 50%;
  background: #eef2f6;
  color: #555555;
  font-family: inherit;
  font-size: 0.85rem;
  line-height: 1;
  cursor: pointer;
}

.modal-tutup:disabled {
  opacity: 0.5;
  cursor: progress;
}

.modal-tutup:hover:not(:disabled) {
  background: #dfe6ee;
}

/* ===== Khusus tile dashboard klien (token & .tile ada di styles/bento.css) ===== */
.kategori-daftar {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.kategori-daftar li {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 0.1rem 0.5rem;
  font-size: 0.85rem;
}

.kat-warna {
  width: 10px;
  height: 10px;
  border-radius: 3px;
}

.kat-nama {
  color: #334155;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.kat-nilai {
  color: var(--ink);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.kat-persen {
  min-width: 36px;
  text-align: right;
  font-size: 0.78rem;
  color: var(--faint);
  font-variant-numeric: tabular-nums;
}

/* Bar tipis di baris kedua: panjangnya sama dengan persentase di atasnya. */
.kat-bar {
  grid-column: 1 / -1;
  height: 6px;
  margin-top: 0.3rem;
  border-radius: 999px;
  background: #eef2f7;
  overflow: hidden;
}

.kat-bar i {
  display: block;
  height: 100%;
  border-radius: inherit;
}

.kat-kosong {
  font-size: 0.85rem;
  color: var(--faint);
}
.tile-transaksi {
  overflow-x: auto;
}

.tile-bar .canvas-wrapper {
  height: 220px;
}

.saldo-chip {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
}

.saldo-chip.positif {
  background: #ecfdf5;
  color: #047857;
}

.saldo-chip.negatif {
  background: #fef2f2;
  color: #b91c1c;
}

.saldo-angka {
  margin: 0.6rem 0 1.1rem;
  font-size: clamp(2.1rem, 4.4vw, 3.4rem);
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -0.03em;
  color: var(--ink);
  font-variant-numeric: tabular-nums;
  overflow-wrap: anywhere;
}

.saldo-meta {
  display: flex;
  gap: 1.75rem;
  flex-wrap: wrap;
  margin-bottom: 1.4rem;
}

.meta {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.meta-ikon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: 1rem;
  font-weight: 700;
}

.meta-ikon.masuk {
  background: #ecfdf5;
  color: #047857;
}

.meta-ikon.keluar {
  background: #fef2f2;
  color: #b91c1c;
}

.meta small {
  display: block;
  font-size: 0.68rem;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--faint);
}

.meta strong {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--ink);
  font-variant-numeric: tabular-nums;
}

.bento-cta {
  margin-top: auto;
  align-self: flex-start;
  padding: 0.65rem 1.2rem;
  border: 0;
  border-radius: 10px;
  background: var(--accent);
  color: #ffffff;
  font-family: inherit;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.15s;
}

.bento-cta:hover {
  background: #0284c7;
}

/* Tombol catat transaksi: hanya di layar sempit, aman dari safe-area. */
.fab-catat {
  display: none;
}

@media (max-width: 780px) {
  .saldo-meta {
    gap: 1rem;
  }

  /* Ruang bawah supaya tile terakhir tidak tertutup tombol tetap. */
  .container.bento-page.client-dashboard-content {
    padding-bottom: calc(5.5rem + env(safe-area-inset-bottom));
  }

  .fab-catat {
    position: fixed;
    left: 0.75rem;
    right: 0.75rem;
    bottom: calc(0.75rem + env(safe-area-inset-bottom));
    z-index: 900;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    max-width: 460px;
    margin-inline: auto;
    min-height: 52px;
    padding: 0.7rem 1.2rem;
    border: 0;
    border-radius: 999px;
    background: var(--accent);
    color: #ffffff;
    font-family: inherit;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 10px 24px rgba(2, 132, 199, 0.35);
  }

  .fab-catat:hover {
    background: #0284c7;
  }
}
</style>
