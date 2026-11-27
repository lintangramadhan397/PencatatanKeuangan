<script setup>
import { useAuthStore } from '@/stores/auth'
import DashboardKlien from '@/views/DashboardKlien.vue'
import DashboardAdmin from '@/views/DashboardAdmin.vue'

const auth = useAuthStore()
</script>

<template>
  <DashboardAdmin v-if="auth.isAdmin" />
  <DashboardKlien v-else-if="auth.isKlien" />
  <div v-else class="container">
    <p>Memuat data pengguna...</p>
  </div>
</template>
