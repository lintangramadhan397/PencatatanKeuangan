<script setup>
defineProps({
  kolom: { type: Number, required: true },
  jumlah: { type: Number, default: 4 },
  nominal: { type: Boolean, default: false },
})
</script>

<template>
  <tr v-for="n in jumlah" :key="n" class="baris-skeleton" aria-hidden="true">
    <td :colspan="kolom">
      <span class="sk-isi">
        <span class="sk sk-avatar"></span>
        <span class="sk-teks">
          <span class="sk sk-bar sk-judul"></span>
          <span class="sk sk-bar sk-sub"></span>
        </span>
        <span v-if="nominal" class="sk sk-bar sk-nominal"></span>
      </span>
    </td>
  </tr>
</template>
