<script setup>
import { useRouter } from 'vue-router'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const hariIni = new Date().toLocaleDateString('id-ID', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
})

async function keluar() {
  await auth.logout()
  router.replace({ name: 'login' })
}
</script>

<template>
  <nav class="navbar">
    <RouterLink to="/" class="navbar-brand">e-FINANCE</RouterLink>
    <div class="navbar-right">
      <RouterLink v-if="auth.isKlien" to="/target" class="nav-link">🎯 Target</RouterLink>
      <RouterLink v-if="auth.isKlien" to="/bantuan" class="nav-link">💬 Bantuan</RouterLink>
      <span>📅 {{ hariIni }}</span>
      <span>
        👤 Halo, <strong>{{ auth.displayName }}</strong>
        <span class="badge-role" :class="auth.user?.role">
          {{ (auth.user?.role || '').toUpperCase() }}
        </span>
      </span>
      <button type="button" class="btn-logout" :disabled="auth.loading" @click="keluar">
        Logout
      </button>
    </div>
  </nav>
</template>

<style scoped>
.navbar-brand {
  color: #ffffff;
  text-decoration: none;
}

.nav-link {
  color: #ffffff;
  text-decoration: none;
  font-size: 0.85rem;
  font-weight: 600;
  opacity: 0.9;
}

.nav-link:hover {
  opacity: 1;
  text-decoration: underline;
}

.btn-logout {
  border: none;
  cursor: pointer;
  font-family: inherit;
}

.btn-logout:disabled {
  opacity: 0.6;
  cursor: progress;
}

@media (max-width: 720px) {
  .navbar {
    flex-direction: column;
    gap: 0.5rem;
    align-items: flex-start;
  }

  .navbar-right {
    flex-wrap: wrap;
    gap: 0.75rem;
  }
}
</style>
