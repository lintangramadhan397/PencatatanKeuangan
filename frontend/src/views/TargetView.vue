<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { formatRibuan, formatRupiah, parseRibuan } from '@/utils/format'

const auth = useAuthStore()

const nominalTeks = ref(
  Number(auth.user?.target_anggaran) > 0
    ? formatRibuan(Math.round(Number(auth.user.target_anggaran)))
    : '',
)
const error = ref('')
const sukses = ref('')
const sedang = ref(false)

const targetSaatIni = computed(() => Number(auth.user?.target_anggaran) || 0)

function ubahNominal(event) {
  nominalTeks.value = formatRibuan(event.target.value)
}

async function simpan() {
  error.value = ''
  sukses.value = ''

  const nilai = parseRibuan(nominalTeks.value)

  if (nominalTeks.value.trim() === '') {
    error.value = 'Nominal target anggaran wajib diisi (isi 0 untuk mengosongkan).'
    return
  }

  sedang.value = true
  try {
    const hasil = await api('/api/target.php', {
      method: 'PUT',
      body: { target_anggaran: nilai },
    })
    if (auth.user) auth.user.target_anggaran = hasil.target_anggaran
    nominalTeks.value = hasil.target_anggaran > 0 ? formatRibuan(hasil.target_anggaran) : ''
    sukses.value = 'Target anggaran bulanan berhasil diperbarui!'
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}
</script>

<template>
  <div class="target-body">
    <div class="target-card">
      <h2>🎯 Pengaturan Target Anggaran</h2>
      <p class="subtitle">
        Tentukan batas maksimal pengeluaran bulanan Anda untuk kontrol keuangan
        yang lebih baik.
      </p>

      <div class="current-badge">
        <span>Target Saat Ini</span>
        <strong>{{ targetSaatIni > 0 ? formatRupiah(targetSaatIni) : 'Belum Atur Target' }}</strong>
      </div>

      <p v-if="error" class="alert-error">{{ error }}</p>
      <p v-if="sukses" class="alert-success">✅ {{ sukses }}</p>

      <form @submit.prevent="simpan">
        <div class="form-group">
          <label for="inputTarget">Nominal Target Anggaran Baru (Rp)</label>
          <input
            id="inputTarget"
            :value="nominalTeks"
            type="text"
            inputmode="numeric"
            placeholder="Contoh: 1.500.000"
            @input="ubahNominal"
          />
        </div>
        <button type="submit" class="btn-save" :disabled="sedang">
          {{ sedang ? 'Menyimpan...' : 'Simpan Target Anggaran' }}
        </button>
        <RouterLink to="/" class="btn-back">← Kembali ke Dashboard</RouterLink>
      </form>
    </div>
  </div>
</template>

<style scoped>
.target-body {
  background-color: #f4f6f9;
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  padding: 1.5rem;
  flex-direction: column;
}

.target-card {
  background: #ffffff;
  padding: 2.5rem;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  width: 100%;
  max-width: 460px;
  border-top: 4px solid #00c0ef;
}

.target-card h2 {
  text-align: center;
  color: #333333;
  margin-bottom: 0.4rem;
  font-size: 1.4rem;
}

.subtitle {
  text-align: center;
  color: #666666;
  font-size: 0.85rem;
  margin-bottom: 1.75rem;
  line-height: 1.5;
}

.current-badge {
  background: #f4f6f9;
  border: 1px solid #d2d6de;
  padding: 0.85rem 1rem;
  border-radius: 6px;
  margin-bottom: 1.5rem;
  text-align: center;
}

.current-badge span {
  display: block;
  font-size: 0.75rem;
  text-transform: uppercase;
  color: #666666;
  font-weight: 600;
  margin-bottom: 0.2rem;
}

.current-badge strong {
  font-size: 1.25rem;
  color: #3c8dbc;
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
  font-size: 1rem;
  font-family: inherit;
  background: #ffffff;
}

.alert-error {
  background: #f8d7da;
  color: #721c24;
  padding: 0.75rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
  border: 1px solid #f5c6cb;
}

.alert-success {
  background: #d4edda;
  color: #155724;
  padding: 0.75rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
  border: 1px solid #c3e6cb;
}

.btn-save {
  background: #00c0ef;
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
  margin-bottom: 0.75rem;
}

.btn-save:hover:not(:disabled) {
  background: #00acd7;
}

.btn-save:disabled {
  opacity: 0.7;
  cursor: progress;
}

.btn-back {
  display: block;
  text-align: center;
  background: #d2d6de;
  color: #333333;
  padding: 0.75rem;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.95rem;
  transition: background 0.2s;
}

.btn-back:hover {
  background: #b8c7ce;
}
</style>
