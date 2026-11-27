<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = reactive({ login: '', password: '' })
const error = ref('')
const akunDiblokir = ref(false)
const sedangKirim = ref(false)

async function kirim() {
  error.value = ''
  akunDiblokir.value = false
  sedangKirim.value = true

  try {
    await auth.login(form.login, form.password)
    const tujuan = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    await router.replace(tujuan)
  } catch (err) {
    error.value = err.message
    akunDiblokir.value = err.payload?.code === 'akun_diblokir'
  } finally {
    sedangKirim.value = false
  }
}
</script>

<template>
  <div class="auth-body">
    <div class="auth-container">
      <h2>e-FINANCE</h2>
      <p class="subtitle">Masuk dengan username atau email Anda</p>

      <div v-if="route.query.pesan === 'sesi_berakhir'" class="alert-info">
        🔒 Session Anda telah berakhir. Silakan masuk kembali.
      </div>

      <div v-if="error" class="alert-error">
        ⚠️ {{ error }}
        <p v-if="akunDiblokir" class="blocked-hint">
          Silakan hubungi Administrator melalui halaman
          <RouterLink to="/bantuan">Pusat Bantuan</RouterLink> untuk
          mengajukan pembukaan blokir.
        </p>
      </div>

      <form @submit.prevent="kirim">
        <div class="form-group">
          <label for="login">Username atau Email</label>
          <input
            id="login"
            v-model.trim="form.login"
            type="text"
            placeholder="Masukkan username atau email"
            autocomplete="username"
            required
          />
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            placeholder="••••••••"
            autocomplete="current-password"
            required
          />
        </div>

        <button type="submit" class="btn-login" :disabled="sedangKirim">
          {{ sedangKirim ? 'Memeriksa...' : 'Masuk' }}
        </button>
      </form>

      <div class="auth-footer">
        Belum punya akun? <RouterLink to="/register">Daftar di sini</RouterLink>
        <br />
        <RouterLink to="/bantuan">Pusat Bantuan</RouterLink>
      </div>
    </div>
  </div>
</template>

<style scoped>
.auth-body {
  background-color: #f4f6f9;
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  padding: 1.5rem;
}

.auth-container {
  background: #ffffff;
  padding: 2.5rem;
  border-radius: 6px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 400px;
  border-top: 4px solid #3c8dbc;
}

.auth-container h2 {
  text-align: center;
  color: #333333;
  margin-bottom: 0.5rem;
  font-size: 1.5rem;
}

.subtitle {
  text-align: center;
  color: #666666;
  font-size: 0.9rem;
  margin-bottom: 1.5rem;
}

.form-group {
  margin-bottom: 1.25rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #333333;
}

.form-group input {
  width: 100%;
  padding: 0.75rem 1rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-size: 0.95rem;
  font-family: inherit;
}

.alert-error {
  background: #f8d7da;
  color: #721c24;
  padding: 0.85rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
  border: 1px solid #f5c6cb;
  line-height: 1.4;
}

.blocked-hint {
  margin-top: 0.5rem;
  font-size: 0.8rem;
}

.alert-info {
  background: #d9edf7;
  color: #31708f;
  padding: 0.85rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
  border: 1px solid #bce8f1;
  line-height: 1.4;
}

.btn-login {
  background: #3c8dbc;
  color: #ffffff;
  border: none;
  padding: 0.75rem;
  border-radius: 6px;
  width: 100%;
  font-weight: 600;
  font-size: 0.95rem;
  font-family: inherit;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-login:hover:not(:disabled) {
  background: #357ca5;
}

.btn-login:disabled {
  opacity: 0.7;
  cursor: progress;
}

.auth-footer {
  text-align: center;
  margin-top: 1.25rem;
  font-size: 0.8rem;
  color: #666666;
  line-height: 1.5;
}

.auth-footer a {
  color: #3c8dbc;
  text-decoration: none;
  font-weight: 600;
}

.auth-footer a:hover {
  text-decoration: underline;
}

.blocked-hint a {
  color: #721c24;
  font-weight: 700;
}
</style>
