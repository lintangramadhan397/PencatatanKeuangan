<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { formatBulan, formatRupiah } from '@/utils/format'

const props = defineProps({
  totalKeluar: { type: Number, default: 0 },
  target: { type: Number, default: 0 },
  bulan: { type: String, default: '' },
})

const adaTarget = computed(() => props.target > 0)
const terpakai = computed(() => (
  adaTarget.value ? Math.min(100, (props.totalKeluar / props.target) * 100) : 0
))
const lewat = computed(() => adaTarget.value && props.totalKeluar > props.target)
const sisa = computed(() => Math.max(0, props.target - props.totalKeluar))
const lebih = computed(() => Math.max(0, props.totalKeluar - props.target))

const status = computed(() => {
  if (lewat.value) return 'lewat'
  return terpakai.value >= 80 ? 'mepet' : 'aman'
})

/** Sisa hari pada bulan yang ditampilkan; 0 bila bulan itu bukan bulan berjalan. */
const hariTersisa = computed(() => {
  const [tahun, nomor] = String(props.bulan).split('-').map(Number)
  if (!tahun || !nomor) return 0
  const sekarang = new Date()
  if (sekarang.getFullYear() !== tahun || sekarang.getMonth() + 1 !== nomor) return 0
  const akhirBulan = new Date(tahun, nomor, 0).getDate()
  return Math.max(0, akhirBulan - sekarang.getDate())
})

const kalimat = computed(() => {
  if (!adaTarget.value) return ''
  if (lewat.value) return `Lewat ${formatRupiah(lebih.value)} dari target.`
  if (hariTersisa.value > 0) {
    return `Sisa ${formatRupiah(sisa.value)} untuk ${hariTersisa.value} hari lagi.`
  }
  return `Sisa ${formatRupiah(sisa.value)} dari target bulan ini.`
})

const keteranganRing = computed(() => {
  if (!adaTarget.value) return 'Belum ada target anggaran.'
  const dasar = `${Math.round(terpakai.value)} persen dari target terpakai, ${formatRupiah(props.totalKeluar)} dari ${formatRupiah(props.target)}`
  return lewat.value
    ? `${dasar}. Pengeluaran sudah melewati target.`
    : `${dasar}. Pengeluaran masih dalam batas target.`
})

const keliling = 2 * Math.PI * 52
const sisaGaris = computed(() => keliling * (1 - terpakai.value / 100))
</script>

<template>
  <div class="ring-card">
    <div class="ring-kepala">
      <div>
        <h3>Target bulan ini</h3>
        <p v-if="bulan" class="ring-periode">{{ formatBulan(bulan) }}</p>
      </div>
      <RouterLink v-if="adaTarget" to="/target" class="ring-link">Ubah</RouterLink>
    </div>

    <div v-if="adaTarget" class="ring-badan">
      <div class="ring-wrap">
        <svg viewBox="0 0 128 128" class="ring-svg" role="img" :aria-label="keteranganRing">
          <circle class="ring-latar" cx="64" cy="64" r="52" />
          <circle
            class="ring-isi"
            :class="status"
            cx="64"
            cy="64"
            r="52"
            :stroke-dasharray="keliling"
            :stroke-dashoffset="sisaGaris"
          />
        </svg>
        <div class="ring-teks" aria-hidden="true">
          <span class="ring-persen">{{ Math.round(terpakai) }}%</span>
          <span class="ring-ket">terpakai</span>
        </div>
      </div>

      <div class="ring-info">
        <p class="ring-kalimat" :class="status">{{ kalimat }}</p>
        <p class="ring-detail">{{ formatRupiah(totalKeluar) }} dari {{ formatRupiah(target) }}</p>
      </div>
    </div>

    <p v-else class="ring-kosong">
      Belum ada target. <RouterLink to="/target">Atur target anggaran</RouterLink>
      supaya pengeluaranmu terpantau.
    </p>
  </div>
</template>

<style scoped>
.ring-card {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  height: 100%;
}

.ring-kepala {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
}

.ring-kepala h3 {
  font-size: 1rem;
  font-weight: 700;
  color: #0f172a;
}

.ring-periode {
  margin-top: 0.15rem;
  font-size: 0.78rem;
  color: #7c8ba1;
}

.ring-link,
.ring-kosong a {
  font-weight: 700;
  color: #0ea5e9;
  text-decoration: none;
}

.ring-link {
  font-size: 0.78rem;
  white-space: nowrap;
}

.ring-link:hover,
.ring-kosong a:hover {
  color: #0284c7;
  text-decoration: underline;
}

.ring-badan {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  flex-wrap: wrap;
}

.ring-wrap {
  position: relative;
  width: 132px;
  height: 132px;
  flex: none;
}

.ring-svg {
  width: 100%;
  height: 100%;
  transform: rotate(-90deg);
}

.ring-latar,
.ring-isi {
  fill: none;
  stroke-width: 12;
}

.ring-latar {
  stroke: #eef2f7;
}

.ring-isi {
  stroke-linecap: round;
  transition: stroke-dashoffset 0.5s ease;
}

.ring-isi.aman {
  stroke: #16a34a;
}

.ring-isi.mepet {
  stroke: #d97706;
}

.ring-isi.lewat {
  stroke: #dc2626;
}

.ring-teks {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.1rem;
}

.ring-persen {
  font-size: 1.55rem;
  font-weight: 700;
  color: #0f172a;
  letter-spacing: -0.02em;
  font-variant-numeric: tabular-nums;
}

.ring-ket {
  font-size: 0.62rem;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: #7c8ba1;
}

.ring-info {
  flex: 1;
  min-width: 150px;
}

.ring-kalimat {
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.35;
}

.ring-kalimat.aman {
  color: #15803d;
}

.ring-kalimat.mepet {
  color: #b45309;
}

.ring-kalimat.lewat {
  color: #b91c1c;
}

.ring-detail {
  margin-top: 0.35rem;
  font-size: 0.8rem;
  color: #7c8ba1;
  font-variant-numeric: tabular-nums;
}

.ring-kosong {
  font-size: 0.9rem;
  color: #64748b;
  line-height: 1.5;
}

@media (prefers-reduced-motion: reduce) {
  .ring-isi {
    transition: none;
  }
}
</style>
