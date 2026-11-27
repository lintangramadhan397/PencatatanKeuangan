<script setup>
import { computed } from 'vue'
import { formatBulan, formatRupiah } from '@/utils/format'

const props = defineProps({
  data: { type: Array, default: () => [] },
  bulan: { type: String, default: '' },
})

const WARNA = { pemasukan: '#00a65a', pengeluaran: '#dd4b39' }

const lebar = 760
const tinggi = 260
const pad = { kiri: 58, kanan: 16, atas: 14, bawah: 30 }

const lebarPlot = lebar - pad.kiri - pad.kanan
const tinggiPlot = tinggi - pad.atas - pad.bawah

const total = computed(() =>
  props.data.reduce(
    (jumlah, b) => ({
      pemasukan: jumlah.pemasukan + (Number(b.pemasukan) || 0),
      pengeluaran: jumlah.pengeluaran + (Number(b.pengeluaran) || 0),
    }),
    { pemasukan: 0, pengeluaran: 0 },
  ),
)

const kosong = computed(
  () => props.data.length === 0 || (total.value.pemasukan === 0 && total.value.pengeluaran === 0),
)

/** Batas atas grafik dibulatkan ke angka bulat supaya label sumbu rapi. */
const batas = computed(() => {
  const maks = Math.max(
    1,
    ...props.data.flatMap((b) => [Number(b.pemasukan) || 0, Number(b.pengeluaran) || 0]),
  )
  const pangkat = 10 ** Math.floor(Math.log10(maks))
  const skala = maks / pangkat
  const langkah = skala <= 1 ? 1 : skala <= 2 ? 2 : skala <= 5 ? 5 : 10
  return langkah * pangkat
})

const kisi = computed(() =>
  [0, 0.25, 0.5, 0.75, 1].map((bagian) => ({
    y: y(batas.value * bagian),
    nilai: batas.value * bagian,
  })),
)

function x(i) {
  if (props.data.length <= 1) return pad.kiri + lebarPlot / 2
  return pad.kiri + (i / (props.data.length - 1)) * lebarPlot
}

function y(nilai) {
  const n = Math.max(0, Number(nilai) || 0)
  return pad.atas + (1 - n / batas.value) * tinggiPlot
}

function garis(kunci) {
  return props.data.map((b, i) => `${x(i)},${y(b[kunci])}`).join(' ')
}

function ringkas(nilai) {
  const n = Math.abs(Number(nilai) || 0)
  if (n >= 1_000_000) return `Rp ${(n / 1_000_000).toFixed(1).replace('.', ',')}jt`
  if (n >= 1_000) return `Rp ${Math.round(n / 1_000)}rb`
  return `Rp ${Math.round(n)}`
}

function labelBulan(bulan) {
  const [tahun, nomor] = String(bulan).split('-').map(Number)
  if (!tahun || !nomor) return String(bulan)
  const nama = new Date(tahun, nomor - 1, 1).toLocaleDateString('id-ID', { month: 'short' })
  return `${nama} ${String(tahun).slice(2)}`
}

function keterangan(b) {
  return `${formatBulan(b.bulan)}: pemasukan ${formatRupiah(b.pemasukan)}, pengeluaran ${formatRupiah(b.pengeluaran)}`
}
</script>

<template>
  <div class="chart-box tren-box">
    <div class="tren-kepala">
      <h3>
        Tren 12 Bulan: Pemasukan vs Pengeluaran
        <span v-if="bulan">— hingga {{ formatBulan(bulan) }}</span>
      </h3>
      <div class="tren-legenda">
        <span>
          <i class="contoh-garis" :style="{ background: WARNA.pemasukan }"></i>
          Pemasukan <strong>{{ formatRupiah(total.pemasukan) }}</strong>
        </span>
        <span>
          <i class="contoh-garis" :style="{ background: WARNA.pengeluaran }"></i>
          Pengeluaran <strong>{{ formatRupiah(total.pengeluaran) }}</strong>
        </span>
      </div>
    </div>

    <p v-if="kosong" class="tren-kosong">
      Belum ada pemasukan maupun pengeluaran pada 12 bulan terakhir.
    </p>

    <div v-else class="tren-wrapper">
      <svg
        :viewBox="`0 0 ${lebar} ${tinggi}`"
        role="img"
        aria-label="Grafik tren pemasukan dan pengeluaran per bulan"
      >
        <line
          v-for="(g, i) in kisi"
          :key="'kisi-' + i"
          :x1="pad.kiri"
          :x2="lebar - pad.kanan"
          :y1="g.y"
          :y2="g.y"
          class="kisi"
        />
        <text
          v-for="(g, i) in kisi"
          :key="'nilai-' + i"
          :x="pad.kiri - 8"
          :y="g.y + 4"
          text-anchor="end"
          class="label-nilai"
        >
          {{ ringkas(g.nilai) }}
        </text>

        <polyline
          :points="garis('pemasukan')"
          fill="none"
          :stroke="WARNA.pemasukan"
          stroke-width="2.5"
          stroke-linejoin="round"
          stroke-linecap="round"
        />
        <polyline
          :points="garis('pengeluaran')"
          fill="none"
          :stroke="WARNA.pengeluaran"
          stroke-width="2.5"
          stroke-linejoin="round"
          stroke-linecap="round"
        />

        <g v-for="(b, i) in data" :key="b.bulan">
          <circle :cx="x(i)" :cy="y(b.pemasukan)" r="3.5" :fill="WARNA.pemasukan">
            <title>{{ keterangan(b) }}</title>
          </circle>
          <circle :cx="x(i)" :cy="y(b.pengeluaran)" r="3.5" :fill="WARNA.pengeluaran">
            <title>{{ keterangan(b) }}</title>
          </circle>
          <text :x="x(i)" :y="tinggi - 8" text-anchor="middle" class="label-bulan">
            {{ labelBulan(b.bulan) }}
          </text>
        </g>
      </svg>
    </div>
  </div>
</template>

<style scoped>
.tren-box {
  margin-bottom: 1.5rem;
}

.tren-kepala {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 0.75rem;
}

.tren-kepala h3 {
  text-align: left;
  margin-bottom: 0;
}

.tren-legenda {
  display: flex;
  gap: 1.25rem;
  flex-wrap: wrap;
  font-size: 0.8rem;
  color: #555555;
}

.tren-legenda span {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.tren-legenda strong {
  color: #333333;
}

.contoh-garis {
  width: 14px;
  height: 3px;
  border-radius: 2px;
}

.tren-wrapper svg {
  display: block;
  width: 100%;
  height: auto;
}

.kisi {
  stroke: #e9edf2;
  stroke-width: 1;
}

.label-nilai,
.label-bulan {
  font-size: 10px;
  fill: #777777;
}

.tren-kosong {
  font-size: 0.85rem;
  color: #888888;
  text-align: center;
  padding: 1.5rem 0;
}
</style>
