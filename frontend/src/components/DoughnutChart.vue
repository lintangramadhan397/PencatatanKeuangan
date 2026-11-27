<script setup>
import { computed } from 'vue'
import { formatRupiah } from '@/utils/format'

const props = defineProps({
  items: { type: Array, default: () => [] },
})

const total = computed(() =>
  props.items.reduce((jumlah, item) => jumlah + Math.max(0, Number(item.value) || 0), 0),
)

/** Gradient conic untuk potongan doughnut; kategori bernilai 0 dilewati. */
const gradient = computed(() => {
  if (total.value <= 0) return '#e9edf2'

  let mulai = 0
  const bagian = []

  props.items.forEach((item) => {
    const nilai = Math.max(0, Number(item.value) || 0)
    if (nilai <= 0) return
    const lebar = (nilai / total.value) * 100
    bagian.push(`${item.color} ${mulai}% ${mulai + lebar}%`)
    mulai += lebar
  })

  return `conic-gradient(${bagian.join(', ')})`
})

const legenda = computed(() => {
  if (total.value <= 0) return [{ label: 'Belum ada pengeluaran', value: 0, color: '#e9edf2' }]
  return props.items.filter((item) => Number(item.value) > 0)
})

function persen(value) {
  if (total.value <= 0) return '0%'
  return Math.round((Number(value) / total.value) * 100) + '%'
}
</script>

<template>
  <div class="doughnut-wrap">
    <div class="donut-col">
      <div class="donut" :style="{ background: gradient }">
        <div class="donut-hole">
          <span class="donut-total">{{ formatRupiah(total) }}</span>
          <span class="donut-caption">Total pengeluaran</span>
        </div>
      </div>
    </div>

    <ul class="legenda">
      <li v-for="item in legenda" :key="item.label">
        <span class="warna" :style="{ background: item.color }"></span>
        <span class="nama">{{ item.label }}</span>
        <span class="nilai">
          {{ formatRupiah(item.value) }}
          <small>({{ persen(item.value) }})</small>
        </span>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.doughnut-wrap {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  height: 100%;
  overflow-y: auto;
}

.donut-col {
  flex: none;
}

.donut {
  width: 170px;
  height: 170px;
  border-radius: 50%;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.donut-hole {
  position: absolute;
  inset: 22%;
  background: #ffffff;
  border-radius: 50%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 0.25rem;
}

.donut-total {
  font-size: 0.85rem;
  font-weight: 700;
  color: #333333;
  line-height: 1.15;
}

.donut-caption {
  font-size: 0.6rem;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  color: #888888;
  margin-top: 0.15rem;
}

.legenda {
  list-style: none;
  width: 100%;
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.3rem;
  font-size: 0.78rem;
}

.legenda li {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.warna {
  width: 11px;
  height: 11px;
  border-radius: 3px;
  flex: none;
}

.nama {
  flex: 1;
  color: #555555;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.nilai {
  color: #333333;
  font-weight: 600;
  white-space: nowrap;
}

.nilai small {
  color: #888888;
  font-weight: 500;
}
</style>
