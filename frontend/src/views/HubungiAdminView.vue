<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { formatTanggalWaktu } from '@/utils/format'

const auth = useAuthStore()

const pesanBaru = ref('')
const riwayat = ref([])
const namaKlien = ref('')
const error = ref('')
const sukses = ref('')
const sedang = ref(false)
const sudahCari = ref(false)

async function muatRiwayat() {
  error.value = ''

  if (!auth.user) {
    error.value = 'Masuk ke akun Anda terlebih dahulu untuk melihat riwayat pesan.'
    return
  }

  try {
    // Tanpa parameter email: server memakai akun dari session.
    const hasil = await api('/api/pesan.php')
    riwayat.value = hasil.pesan
    namaKlien.value = hasil.nama_klien ?? auth.user?.nama ?? ''
    sudahCari.value = true
  } catch (err) {
    riwayat.value = []
    sudahCari.value = false
    error.value = err.message
  }
}

async function kirim() {
  error.value = ''
  sukses.value = ''

  if (!auth.user) {
    error.value = 'Masuk ke akun Anda terlebih dahulu untuk mengirim pesan.'
    return
  }
  if (!pesanBaru.value.trim()) {
    error.value = 'Tulis pesan yang ingin dikirim.'
    return
  }

  sedang.value = true
  try {
    // Server memakai identitas dari session, bukan email di body.
    const hasil = await api('/api/pesan.php', {
      method: 'POST',
      body: { pesan: pesanBaru.value.trim() },
    })
    pesanBaru.value = ''
    sukses.value = hasil.message || 'Pesan berhasil dikirim ke Administrator!'
    await muatRiwayat()
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}
</script>

<template>
  <div class="bantuan-body">
    <div class="bantuan-card">
      <h2>Pusat Bantuan &amp; Status Pesan</h2>
      <p class="subtitle">Kirim permohonan atau cek balasan dari Administrator.</p>

      <p v-if="!auth.user" class="alert-error">
        Anda belum masuk. <RouterLink to="/login">Masuk</RouterLink> untuk mengirim pesan
        dan melihat riwayat.
      </p>

      <p v-if="error" class="alert-error">{{ error }}</p>
      <p v-if="sukses" class="alert-success">✅ {{ sukses }}</p>

      <form @submit.prevent="kirim">
        <div v-if="auth.user" class="form-group">
          <label>Email Akun Anda</label>
          <p class="email-terkunci">
            {{ auth.user.email }}
            <small>(pesan dan riwayat terikat ke akun yang sedang masuk)</small>
          </p>
        </div>

        <div class="form-group">
          <label for="pesanBaru">
            Kirim Pesan / Banding Baru
            <small>(opsional jika hanya ingin melihat status)</small>
          </label>
          <textarea
            id="pesanBaru"
            v-model="pesanBaru"
            rows="3"
            maxlength="5000"
            placeholder="Tulis pesan kendala atau permohonan buka blokir..."
          ></textarea>
        </div>

        <button type="submit" class="btn-kirim" :disabled="sedang">
          {{ sedang ? 'Mengirim...' : '📩 Kirim / Cek Status Pesan' }}
        </button>
      </form>

      <button type="button" class="btn-cek" @click="muatRiwayat">
        🔄 Muat ulang riwayat pesan
      </button>

      <template v-if="sudahCari">
        <hr />
        <h3 class="judul-riwayat">
          Riwayat Pesan &amp; Tanggapan Admin
          <span v-if="namaKlien">— {{ namaKlien }}</span>
        </h3>

        <p v-if="riwayat.length === 0" class="kosong">
          Belum ada riwayat pesan untuk email ini.
        </p>

        <div v-for="p in riwayat" :key="p.id" class="pesan-card">
          <div class="pesan-meta">
            <span>📅 {{ formatTanggalWaktu(p.created_at) }}</span>
            <span>
              Status:
              <strong>{{ p.status_pesan === 'dibalas' ? '🟢 Sudah Dibalas' : '⏳ Menunggu' }}</strong>
            </span>
          </div>
          <p><strong>Pesan Anda:</strong><br />{{ p.pesan }}</p>

          <div v-if="p.balasan" class="balasan-box">
            <p class="balasan-judul">💬 Balasan dari Administrator:</p>
            <p>{{ p.balasan }}</p>
          </div>
        </div>
      </template>

      <div class="auth-footer">
        <RouterLink v-if="!auth.user" to="/login">← Kembali ke Halaman Login</RouterLink>
        <RouterLink v-else to="/">← Kembali ke Dashboard</RouterLink>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bantuan-body {
  background-color: #f4f6f9;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  min-height: 100vh;
  margin: 0;
  padding: 1.5rem;
}

.bantuan-card {
  background: #ffffff;
  padding: 2.25rem;
  border-radius: 6px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 620px;
  border-top: 4px solid #f39c12;
  margin-top: 1rem;
}

.bantuan-card h2 {
  text-align: center;
  color: #333333;
  margin-bottom: 0.4rem;
  font-size: 1.4rem;
}

.subtitle {
  text-align: center;
  color: #666666;
  font-size: 0.85rem;
  margin-bottom: 1.5rem;
}

.form-group {
  margin-bottom: 1.2rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.4rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #333333;
}

.form-group label small {
  font-weight: 400;
  color: #888888;
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-size: 0.9rem;
  font-family: inherit;
  resize: vertical;
}

.email-terkunci {
  margin: 0;
  padding: 0.7rem 0.75rem;
  background: #f4f6f9;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-size: 0.9rem;
  color: #333333;
}

.email-terkunci small {
  color: #888888;
}

.alert-error {
  background: #f8d7da;
  color: #721c24;
  padding: 0.75rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1rem;
  border: 1px solid #f5c6cb;
}

.alert-success {
  background: #d4edda;
  color: #155724;
  padding: 0.85rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1rem;
  border: 1px solid #c3e6cb;
}

.btn-kirim {
  background: #f39c12;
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

.btn-kirim:hover:not(:disabled) {
  background: #e08e0b;
}

.btn-kirim:disabled {
  opacity: 0.7;
  cursor: progress;
}

.btn-cek {
  margin-top: 0.6rem;
  width: 100%;
  padding: 0.6rem;
  background: #f4f6f9;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-family: inherit;
  font-size: 0.85rem;
  font-weight: 600;
  color: #333333;
  cursor: pointer;
}

.btn-cek:hover {
  background: #e6eaef;
}

hr {
  margin: 1.5rem 0;
  border: 0;
  border-top: 1px solid #d2d6de;
}

.judul-riwayat {
  font-size: 1rem;
  margin-bottom: 1rem;
  color: #333333;
}

.kosong {
  font-size: 0.85rem;
  color: #666666;
  text-align: center;
}

.pesan-card {
  background: #f9fafc;
  border: 1px solid #d2d6de;
  padding: 1rem;
  border-radius: 6px;
  margin-bottom: 1rem;
  font-size: 0.85rem;
}

.pesan-meta {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
  color: #666666;
  font-size: 0.75rem;
  flex-wrap: wrap;
}

.balasan-box {
  background: #eef9f2;
  border-left: 4px solid #00a65a;
  padding: 0.75rem;
  margin-top: 0.75rem;
  border-radius: 4px;
}

.balasan-judul {
  color: #00a65a;
  font-weight: 600;
  margin-bottom: 0.2rem;
}

.auth-footer {
  text-align: center;
  margin-top: 1.25rem;
  font-size: 0.85rem;
}

.auth-footer a {
  color: #3c8dbc;
  text-decoration: none;
  font-weight: 600;
}
</style>
