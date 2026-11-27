<script setup>
import { RouterView } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppNavbar from '@/components/AppNavbar.vue'

const auth = useAuthStore()
</script>

<template>
  <AppNavbar v-if="auth.isAuthenticated" />
  <RouterView />
</template>
