<script setup>
defineProps({
  ikon: { type: String, default: '📄' },
  judul: { type: String, required: true },
  teks: { type: String, default: '' },
  aksi: { type: String, default: '' },
  aksiSekunder: { type: Boolean, default: false },
})

defineEmits(['aksi'])
</script>

<template>
  <div class="kosong">
    <span class="kosong-ikon" aria-hidden="true">{{ ikon }}</span>
    <p class="kosong-judul">{{ judul }}</p>
    <p v-if="teks" class="kosong-teks">{{ teks }}</p>
    <button
      v-if="aksi"
      type="button"
      class="kosong-cta"
      :class="aksiSekunder ? 'btn-reset-filter' : 'btn-filter'"
      @click="$emit('aksi')"
    >
      {{ aksi }}
    </button>
  </div>
</template>
