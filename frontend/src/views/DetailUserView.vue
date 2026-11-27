<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { formatRupiah, formatTanggal } from '@/utils/format'
import TransaksiTable from '@/components/TransaksiTable.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const data = ref(null)
const memuat = ref(true)
const error = ref('')

// Kartu ringkasan tetap dirender saat memuat agar tabel tidak melompat
// posisinya ketika data datang.
const kartuRingkasan = computed(() => {
  const r = data.value?.ringkasan
  return [
    { kelas: 'income', judul: 'Total Pemasukan Klien', nilai: r?.pemasukan },
    { kelas: 'expense', judul: 'Total Pengeluaran Klien', nilai: r?.pengeluaran },
    { kelas: 'balance', judul: 'Saldo / Sisa Kas', nilai: r?.saldo },
  ]
})

async function muat() {
  memuat.value = true
  error.value = ''
  try {
    data.value = await api(`/api/users.php?id=${Number(route.params.id)}`)
  } catch (err) {
    if (err.status === 401) {
      auth.user = null
      router.replace({ name: 'login', query: { pesan: 'sesi_berakhir' } })
      return
    }
    error.value = err.message
  } finally {
    memuat.value = false
  }
}

onMounted(muat)
</script>

<template>
  <div class="container">
    <div class="client-hero-banner">
      <div class="hero-content">
        <div class="hero-text">
          <h2>
            Detail Aktivitas Pengguna:
            {{ data?.user?.nama ?? (memuat ? 'memuat...' : '-') }}
          </h2>
          <p v-if="data?.user">
            Email: <strong>{{ data.user.email }}</strong> &middot;
            Status: <strong>{{ data.user.status }}</strong> &middot;
            Bergabung sejak: {{ formatTanggal(data.user.created_at) }}
          </p>
          <!-- Baris meta selalu ada supaya tinggi hero tidak berubah saat data datang. -->
          <p v-else class="sk-hero" aria-hidden="true"><span class="sk"></span></p>
        </div>
        <div class="hero-action-area">
          <RouterLink to="/" class="btn-edit-saldo" style="background: #3c8dbc">
            ← Kembali ke Dashboard
          </RouterLink>
        </div>
      </div>
    </div>

    <div v-if="error" class="alert-api error">
      <span>{{ error }}</span>
      <button type="button" class="btn-filter" @click="muat">Coba lagi</button>
    </div>

    <div class="summary-grid">
      <div v-for="k in kartuRingkasan" :key="k.kelas" class="card" :class="k.kelas">
        <h4>{{ k.judul }}</h4>
        <p v-if="data">{{ formatRupiah(k.nilai) }}</p>
        <p v-else-if="memuat" class="sk sk-nilai" aria-hidden="true"></p>
        <p v-else aria-hidden="true">—</p>
      </div>
    </div>

    <!-- Tabel dirender sejak muat awal supaya skeleton tampil; saat gagal
         dimuat, biarkan alert error + tombol coba lagi yang tampil. -->
    <div v-if="data || memuat" class="table-box" :aria-busy="memuat">
      <div class="table-header">
        <h3>
          Riwayat Seluruh Transaksi<span v-if="data"> ({{ data.ringkasan.jumlah }} Data)</span>
        </h3>
      </div>
      <TransaksiTable
        :daftar="data?.transaksi ?? []"
        :memuat="memuat"
        :tampil-aksi="false"
        placeholder="Cari transaksi..."
        @muat-ulang="muat"
      />
    </div>
  </div>
</template>

<style scoped>
.alert-api.error {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.85rem;
  margin-bottom: 1.25rem;
}

/* Skeleton nominal di kartu berwarna: netral, tanpa shimmer. */
.card .sk-nilai {
  background: rgba(255, 255, 255, 0.35);
  animation: none;
}

/* Tinggi baris meta dikunci ke dua baris teks memakai satuan lh (mengikuti
   line-height), bukan angka per breakpoint. Placeholder dan teks asli
   memakai aturan min-height yang sama, jadi tinggi hero tidak berubah baik
   saat memuat maupun setelah data datang di lebar berapa pun. */
.hero-text p {
  line-height: 1.3;
  min-height: 2.5rem; /* fallback peramban tanpa satuan lh */
  min-height: 2lh;
}

.hero-text p.sk-hero {
  display: flex;
  align-items: center;
}

.hero-text p.sk-hero .sk {
  width: min(20rem, 70%);
  height: 0.75rem;
}

/* Di HP, padding 2rem container + 1.75rem table-box menyisakan ruang
   terlalu sempit untuk judul + nominal sebaris. */
@media (max-width: 780px) {
  .container {
    padding: 1rem 0.75rem;
  }

  .client-hero-banner {
    padding: 1.25rem 1rem;
    margin-bottom: 1.25rem;
  }

  .hero-text h2 {
    font-size: 1.3rem;
  }

  .table-box {
    padding: 1.1rem 0.9rem;
  }

  .alert-api.error .btn-filter {
    min-height: 44px;
  }
}
</style>
