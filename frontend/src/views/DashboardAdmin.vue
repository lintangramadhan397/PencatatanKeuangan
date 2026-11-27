<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { bulanLokal, formatBulan, formatRupiah } from '@/utils/format'
import { buatPetaWarna } from '@/utils/warna'
import { cetakLaporan, eksporExcel } from '@/utils/ekspor'
import TransaksiForm from '@/components/TransaksiForm.vue'
import TransaksiTable from '@/components/TransaksiTable.vue'
import BarChart from '@/components/BarChart.vue'
import DoughnutChart from '@/components/DoughnutChart.vue'
import PerbandinganKategori from '@/components/PerbandinganKategori.vue'
import TrenBulananChart from '@/components/TrenBulananChart.vue'
import PesanInbox from '@/components/PesanInbox.vue'
import KategoriManager from '@/components/KategoriManager.vue'
import UserTable from '@/components/UserTable.vue'

const auth = useAuthStore()
const router = useRouter()

const statistik = ref(null)
const kategori = ref([])
const users = ref([])
const daftar = ref([])
const pesan = ref([])
const memuat = ref(false)
const menyimpan = ref(false)
const error = ref('')
const sukses = ref('')
const editItem = ref(null)
const formRef = ref(null)
const perbandingan = ref(null)
const tren = ref([])

const bulanSekarang = bulanLokal()
const bulan = ref(bulanSekarang)

const labelBulan = computed(() => formatBulan(bulan.value))

// Navigasi bagian dashboard; hanya dipakai di layar <=780px (lihat CSS).
const tab = ref('ringkasan')
const tabAdmin = [
  { id: 'ringkasan', label: 'Ringkasan', ikon: '📊' },
  { id: 'transaksi', label: 'Transaksi', ikon: '🧾' },
  { id: 'pesan', label: 'Pesan & Pengguna', ikon: '💬' },
]

function gantiTab(id) {
  tab.value = id
  window.scrollTo(0, 0)
}

const dataBar = computed(() => {
  const s = statistik.value || {}
  return [
    { label: 'Pemasukan', value: s.pemasukan ?? 0, color: '#00a65a' },
    { label: 'Pengeluaran', value: s.pengeluaran ?? 0, color: '#dd4b39' },
    { label: 'Saldo', value: s.saldo ?? 0, color: '#00c0ef' },
  ]
})

const dataKategori = computed(() => {
  const baris = statistik.value?.kategori ?? []
  const warna = buatPetaWarna(baris.map((k) => k.nama))
  return baris
    .map((k) => ({ label: k.nama, value: Number(k.nominal) || 0, color: warna[k.nama] }))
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

  // Input bulan yang dikosongkan kembali ke bulan berjalan.
  if (!/^\d{4}-\d{2}$/.test(bulan.value)) {
    bulan.value = bulanSekarang
  }

  memuat.value = true

  try {
    const [s, k, u, t, p] = await Promise.all([
      api(`/api/statistik.php?bulan=${encodeURIComponent(bulan.value)}`),
      api('/api/kategori.php'),
      api('/api/users.php'),
      api(`/api/transaksi.php?bulan=${encodeURIComponent(bulan.value)}`),
      api('/api/pesan.php'),
    ])

    statistik.value = s.statistik
    perbandingan.value = s.perbandingan
    tren.value = s.tren ?? []
    kategori.value = k.kategori
    users.value = u.users
    daftar.value = t.transaksi
    pesan.value = p.pesan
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

async function mulaiEdit(t) {
  // Pastikan tile form sudah tampil (tidak display:none) sebelum digulir.
  tab.value = 'transaksi'
  editItem.value = t
  await nextTick()
  const form = formRef.value
  if (!form) return
  // Navbar sticky bisa menutupi judul form; geser di bawahnya.
  const navbar = document.querySelector('.navbar')
  const offset = (navbar ? navbar.getBoundingClientRect().bottom : 0) + 8
  window.scrollTo(0, form.getBoundingClientRect().top + window.scrollY - offset)
}

function batalEdit() {
  editItem.value = null
}

async function simpan(payload) {
  error.value = ''
  sukses.value = ''
  menyimpan.value = true

  try {
    await api('/api/transaksi.php', {
      method: 'PUT',
      body: { id: editItem.value.id, ...payload },
    })
    editItem.value = null
    await muat()
    sukses.value = 'Transaksi berhasil diperbarui.'
  } catch (err) {
    if (err.status === 401) {
      keLogin()
      return
    }
    error.value = err.message
  } finally {
    menyimpan.value = false
  }
}

async function hapus(t) {
  if (!window.confirm(`Hapus transaksi "${t.judul}" milik ${t.nama_user}?`)) return

  error.value = ''
  sukses.value = ''
  try {
    await api(`/api/transaksi.php?id=${t.id}`, { method: 'DELETE' })
    if (editItem.value?.id === t.id) editItem.value = null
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

function keBulanIni() {
  bulan.value = bulanSekarang
  muat()
}

function ekspor(excel) {
  const opsi = { tampilUser: true, periode: labelBulan.value }
  if (excel) eksporExcel(daftar.value, opsi)
  else cetakLaporan(daftar.value, opsi)
}

onMounted(muat)
</script>

<template>
  <div class="container bento-page">
    <header class="bento-head">
      <div>
        <p class="bento-eyebrow">Admin panel</p>
        <h2>Halo, {{ auth.displayName }} 👋</h2>
        <p class="bento-sub">Statistik dan pengelolaan sistem — {{ labelBulan }}.</p>
      </div>
      <div class="bento-filter">
        <label for="pilihBulanAdmin">Bulan</label>
        <input id="pilihBulanAdmin" v-model="bulan" type="month" class="filter-input" @change="muat" />
        <button
          v-if="bulan !== bulanSekarang"
          type="button"
          class="btn-reset-filter"
          @click="keBulanIni"
        >
          Bulan ini
        </button>
        <span v-if="memuat" class="memuat">Memuat...</span>
      </div>
    </header>

    <p v-if="error" class="alert-api error">{{ error }}</p>
    <p v-if="sukses" class="alert-api sukses">{{ sukses }}</p>

    <div class="bento-grid" :class="`tab-${tab}`">
      <section class="tile tile-statistik" data-bagian="ringkasan">
        <div class="tile-top">
          <p class="tile-label">Statistik global</p>
          <span class="tile-badge">Seluruh waktu</span>
        </div>
        <div class="stat-grid">
          <div class="stat">
            <span class="stat-nilai">{{ statistik?.total_klien ?? 0 }}</span>
            <span class="stat-label">Total klien</span>
          </div>
          <div class="stat">
            <span class="stat-nilai">{{ statistik?.total_transaksi ?? 0 }}</span>
            <span class="stat-label">Transaksi tercatat</span>
          </div>
          <div class="stat">
            <span class="stat-nilai">{{ formatRupiah(statistik?.total_nominal ?? 0) }}</span>
            <span class="stat-label">Akumulasi nominal</span>
          </div>
        </div>
      </section>

      <section class="tile tile-tren" data-bagian="ringkasan">
        <TrenBulananChart :data="tren" :bulan="bulan" />
      </section>

      <section class="tile tile-kategori" data-bagian="ringkasan">
        <h3 class="tile-judul">Proporsi pengeluaran</h3>
        <p class="tile-sub">{{ labelBulan }}</p>
        <div class="kategori-donut">
          <DoughnutChart :items="dataKategori" />
        </div>
        <!-- Di HP donut diganti daftar bar, sama seperti dashboard klien. -->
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

      <section class="tile tile-bar" data-bagian="ringkasan">
        <h3 class="tile-judul">Pemasukan vs pengeluaran</h3>
        <p class="tile-sub">{{ labelBulan }}</p>
        <div class="canvas-wrapper">
          <BarChart :items="dataBar" />
        </div>
      </section>

      <section class="tile tile-perbandingan" data-bagian="ringkasan">
        <PerbandinganKategori :data="perbandingan" />
      </section>

      <section v-if="editItem" ref="formRef" class="tile tile-form" data-bagian="transaksi">
        <TransaksiForm
          :kategori="kategori"
          :transaksi="editItem"
          :sedang-simpan="menyimpan"
          @simpan="simpan"
          @batal="batalEdit"
        />
      </section>

      <section class="tile tile-transaksi" data-bagian="transaksi">
        <div class="table-header">
          <h3>Kelola Transaksi Pengguna — {{ labelBulan }}</h3>
          <div class="tombol-grup">
            <button type="button" class="btn-filter" style="background: #00a65a" @click="ekspor(true)">
              📥 Ekspor Excel
            </button>
            <button type="button" class="btn-filter" style="background: #dd4b39" @click="ekspor(false)">
              🖨️ Cetak / PDF
            </button>
            <span v-if="memuat" class="memuat">Memuat...</span>
          </div>
        </div>

        <TransaksiTable
          :daftar="daftar"
          :memuat="memuat"
          tampil-user
          placeholder="Cari transaksi / user..."
          @edit="mulaiEdit"
          @hapus="hapus"
          @muat-ulang="muat"
        />
      </section>

      <section class="tile tile-kelola" data-bagian="transaksi">
        <KategoriManager :kategori="kategori" :memuat="memuat" @changed="muat" />
      </section>

      <section class="tile tile-pesan" data-bagian="pesan">
        <PesanInbox :pesan="pesan" :memuat="memuat" @changed="muat" />
      </section>

      <section class="tile tile-pengguna" data-bagian="pesan">
        <UserTable :users="users" :current-id="auth.user?.id ?? 0" :memuat="memuat" @changed="muat" />
      </section>
    </div>

    <nav class="tab-admin" aria-label="Bagian dashboard">
      <button
        v-for="t in tabAdmin"
        :key="t.id"
        type="button"
        class="tab-admin-btn"
        :class="{ aktif: tab === t.id }"
        :aria-pressed="tab === t.id"
        @click="gantiTab(t.id)"
      >
        <span class="tab-admin-ikon" aria-hidden="true">{{ t.ikon }}</span>
        <span class="tab-admin-label">{{ t.label }}</span>
      </button>
    </nav>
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

.tombol-grup {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-wrap: wrap;
}

.memuat {
  font-size: 0.8rem;
  color: #888888;
}

.bento-filter {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-wrap: wrap;
}

.bento-filter label {
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--faint);
}

.tile-badge {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
  background: #f1f5f9;
  color: var(--muted);
}

.stat-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
  margin-top: 0.85rem;
}

.stat {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  min-width: 0;
  padding-left: 1rem;
  border-left: 1px solid var(--line);
}

.stat:first-child {
  padding-left: 0;
  border-left: 0;
}

.stat-nilai {
  font-size: clamp(1.4rem, 2.4vw, 2rem);
  font-weight: 700;
  letter-spacing: -0.02em;
  color: var(--ink);
  font-variant-numeric: tabular-nums;
  overflow-wrap: anywhere;
}

.stat-label {
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--faint);
}

.tile-form {
  max-width: 560px;
}

.tile-transaksi {
  overflow-x: auto;
}

.tile-bar .canvas-wrapper {
  height: 220px;
}

/* ===== Daftar bar kategori: pengganti donut di layar sempit ===== */
.kategori-daftar {
  display: none;
  list-style: none;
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
  display: none;
  font-size: 0.85rem;
  color: var(--faint);
}

/* ===== Navigasi bagian dashboard (hanya layar sempit) ===== */
.tab-admin {
  display: none;
}

@media (max-width: 780px) {
  .kategori-donut {
    display: none;
  }

  .kategori-daftar {
    display: flex;
  }

  .kat-kosong {
    display: block;
  }

  .stat-grid {
    grid-template-columns: 1fr;
    gap: 0.85rem;
  }

  .stat {
    padding-left: 0;
    border-left: 0;
    border-top: 1px solid var(--line);
    padding-top: 0.85rem;
  }

  .stat:first-child {
    border-top: 0;
    padding-top: 0;
  }

  .tab-admin {
    position: fixed;
    inset: auto 0 0 0;
    z-index: 50;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.25rem;
    padding: 0.4rem 0.5rem calc(0.4rem + env(safe-area-inset-bottom, 0px));
    background: #ffffff;
    border-top: 1px solid var(--line);
    box-shadow: 0 -10px 28px -22px rgba(15, 23, 42, 0.65);
  }

  .tab-admin-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.15rem;
    min-height: 52px;
    min-width: 0;
    padding: 0.35rem 0.25rem;
    border: 0;
    border-radius: 12px;
    background: transparent;
    color: var(--muted);
    font-family: inherit;
    font-weight: 600;
    line-height: 1.2;
    cursor: pointer;
  }

  .tab-admin-btn.aktif {
    background: #eaf6fd;
    color: #0369a1;
  }

  .tab-admin-ikon {
    font-size: 1.15rem;
    line-height: 1;
  }

  .tab-admin-label {
    font-size: 0.7rem;
    overflow-wrap: anywhere;
  }

  /* Ruang bawah agar kartu terakhir tidak tertutup tab bar. */
  .container.bento-page {
    padding-bottom: calc(5.5rem + env(safe-area-inset-bottom, 0px));
  }

  /* Tiap tab hanya menampilkan tile dengan data-bagian yang sesuai. */
  .tab-ringkasan > .tile:not([data-bagian="ringkasan"]),
  .tab-transaksi > .tile:not([data-bagian="transaksi"]),
  .tab-pesan > .tile:not([data-bagian="pesan"]) {
    display: none;
  }
}
</style>
