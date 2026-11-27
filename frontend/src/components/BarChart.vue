<script setup>
import { computed } from 'vue'
import { formatRupiah } from '@/utils/format'

const props = defineProps({
  items: { type: Array, default: () => [] },
})

const maks = computed(() => {
  const nilai = props.items.map((i) => Math.abs(Number(i.value) || 0))
  return Math.max(1, ...nilai)
})

function tinggi(value) {
  const nilai = Math.abs(Number(value) || 0)
  if (nilai === 0) return 0
  return Math.max(2, (nilai / maks.value) * 100)
}
</script>

<template>
  <div class="bar-chart">
    <div v-for="item in items" :key="item.label" class="bar-col">
      <span class="bar-value">{{ formatRupiah(item.value) }}</span>
      <div class="bar-track">
        <div
          class="bar-fill"
          :style="{ height: tinggi(item.value) + '%', background: item.color }"
        ></div>
      </div>
      <span class="bar-label">{{ item.label }}</span>
    </div>
  </div>
</template>

<style scoped>
.bar-chart {
  display: flex;
  align-items: flex-end;
  gap: 1.5rem;
  height: 100%;
  padding: 0.5rem 0.5rem 0;
}

.bar-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  height: 100%;
  min-width: 0;
}

.bar-value {
  font-size: 0.72rem;
  font-weight: 700;
  color: #5a6570;
  margin-bottom: 0.35rem;
  white-space: nowrap;
}

.bar-track {
  flex: 1;
  width: 70%;
  max-width: 90px;
  display: flex;
  align-items: flex-end;
  background: #f4f6f9;
  border-radius: 6px 6px 0 0;
  overflow: hidden;
}

.bar-fill {
  width: 100%;
  border-radius: 6px 6px 0 0;
  transition: height 0.4s ease;
}

.bar-label {
  margin-top: 0.45rem;
  font-size: 0.75rem;
  color: #666666;
  text-align: center;
}
</style>
