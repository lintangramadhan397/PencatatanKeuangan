<script setup>
import { reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '@/api/client'

const form = reactive({
  nama: '',
  username: '',
  email: '',
  password: '',
  konfirmasi: '',
})

const error = ref('')
const sukses = ref('')
const sedang = ref(false)

async function daftar() {
  error.value = ''
  sukses.value = ''

  if (!form.nama.trim() || !form.username.trim() || !form.email.trim() || !form.password) {
    error.value = 'Semua kolom wajib diisi!'
    return
  }
  if (!/^[A-Za-z0-9._]{3,50}$/.test(form.username.trim())) {
    error.value = 'Username 3-50 karakter, hanya huruf, angka, titik, dan garis bawah.'
    return
  }
  if (form.password.length < 6) {
    error.value = 'Password minimal 6 karakter!'
    return
  }
  if (form.password !== form.konfirmasi) {
    error.value = 'Konfirmasi password tidak sama!'
    return
  }

  sedang.value = true
  try {
    const hasil = await api('/api/register.php', {
      method: 'POST',
      body: {
        nama: form.nama.trim(),
        username: form.username.trim(),
        email: form.email.trim(),
        password: form.password,
        konfirmasi: form.konfirmasi,
      },
    })
    sukses.value = hasil.message
    form.nama = ''
    form.username = ''
    form.email = ''
    form.password = ''
    form.konfirmasi = ''
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}
</script>

<template>
  <div class="auth-body">
    <div class="auth-container">
      <h2>e-FINANCE</h2>
      <p class="subtitle">Daftar Akun Klien Baru</p>

      <p v-if="error" class="alert-error">⚠️ {{ error }}</p>
      <p v-if="sukses" class="alert-success">
        ✅ {{ sukses }}
        <RouterLink to="/login" class="tautan-masuk">Masuk sekarang →</RouterLink>
      </p>

      <form @submit.prevent="daftar">
        <div class="form-group">
          <label for="nama">Nama Lengkap</label>
          <input id="nama" v-model.trim="form.nama" type="text" placeholder="Contoh: Budi Santoso" autocomplete="name" required />
        </div>

        <div class="form-group">
          <label for="username">Username</label>
          <input
            id="username"
            v-model.trim="form.username"
            type="text"
            placeholder="Contoh: budi"
            minlength="3"
            maxlength="50"
            pattern="[A-Za-z0-9._]{3,50}"
            autocomplete="username"
            required
          />
          <small>3-50 karakter: huruf, angka, titik, atau garis bawah.</small>
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input id="email" v-model.trim="form.email" type="email" placeholder="contoh@email.com" autocomplete="email" required />
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input id="password" v-model="form.password" type="password" placeholder="Minimal 6 karakter" minlength="6" autocomplete="new-password" required />
        </div>

        <div class="form-group">
          <label for="konfirmasi">Konfirmasi Password</label>
          <input id="konfirmasi" v-model="form.konfirmasi" type="password" placeholder="Ulangi password" minlength="6" autocomplete="new-password" required />
        </div>

        <button type="submit" class="btn-daftar" :disabled="sedang">
          {{ sedang ? 'Mendaftar...' : 'Daftar' }}
        </button>
      </form>

      <div class="auth-footer">
        Sudah punya akun? <RouterLink to="/login">Masuk di sini</RouterLink>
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
  padding: 2.25rem;
  border-radius: 6px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 430px;
  border-top: 4px solid #3c8dbc;
}

.auth-container h2 {
  text-align: center;
  color: #333333;
  margin-bottom: 0.4rem;
  font-size: 1.5rem;
}

.subtitle {
  text-align: center;
  color: #666666;
  font-size: 0.9rem;
  margin-bottom: 1.5rem;
}

.form-group {
  margin-bottom: 1.1rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.45rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #333333;
}

.form-group input {
  width: 100%;
  padding: 0.7rem 1rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-size: 0.95rem;
  font-family: inherit;
  background: #ffffff;
}

.form-group small {
  display: block;
  margin-top: 0.3rem;
  color: #888888;
  font-size: 0.75rem;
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

.alert-success {
  background: #d4edda;
  color: #155724;
  padding: 0.85rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
  border: 1px solid #c3e6cb;
  line-height: 1.5;
}

.tautan-masuk {
  display: inline-block;
  margin-top: 0.4rem;
  color: #155724;
  font-weight: 700;
}

.btn-daftar {
  background: #00a65a;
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

.btn-daftar:hover:not(:disabled) {
  background: #008d4c;
}

.btn-daftar:disabled {
  opacity: 0.7;
  cursor: progress;
}

.auth-footer {
  text-align: center;
  margin-top: 1.25rem;
  font-size: 0.85rem;
  color: #666666;
}

.auth-footer a {
  color: #3c8dbc;
  text-decoration: none;
  font-weight: 600;
}
</style>
