<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '@/api/client'
import { formatRupiah, formatTanggal, inisial } from '@/utils/format'
import SkeletonBaris from '@/components/SkeletonBaris.vue'
import DaftarKosong from '@/components/DaftarKosong.vue'

const props = defineProps({
  users: { type: Array, default: () => [] },
  currentId: { type: Number, default: 0 },
  memuat: { type: Boolean, default: false },
})

const emit = defineEmits(['changed'])

const cari = ref('')
const error = ref('')
const sedang = ref(false)

const hasil = computed(() => {
  const kata = cari.value.trim().toLowerCase()
  if (!kata) return props.users

  return props.users.filter((u) =>
    [u.nama, u.email, u.username, u.role, u.status]
      .filter(Boolean)
      .some((nilai) => String(nilai).toLowerCase().includes(kata)),
  )
})

// Email tinggal di baris kedua identitas, jadi kolomnya dihapus.
const kolom = 7

const kosong = computed(() => {
  const kata = cari.value.trim()
  if (kata) {
    return {
      ikon: '🔍',
      judul: 'Tidak ada pengguna yang cocok',
      teks: `Tidak ada nama, email, atau username yang cocok dengan “${kata}”.`,
      aksi: 'Hapus pencarian',
      sekunder: false,
    }
  }

  return {
    ikon: '👥',
    judul: 'Belum ada pengguna',
    teks: 'Daftar pengguna akan muncul di sini setelah ada akun terdaftar.',
    aksi: 'Muat ulang',
    sekunder: true,
  }
})

function aksiKosong() {
  if (cari.value.trim()) {
    cari.value = ''
  } else {
    emit('changed')
  }
}

function pesanError(err) {
  error.value = err.message
}

async function ubahStatus(u) {
  error.value = ''
  const aktifkan = u.status === 'diblokir'
  const tanya = aktifkan
    ? `Aktifkan kembali akun "${u.nama}"?`
    : `Blokir/suspend akun "${u.nama}"?`

  if (!window.confirm(tanya)) return

  sedang.value = true
  try {
    await api('/api/users.php', {
      method: 'PUT',
      body: { id: u.id, status: aktifkan ? 'aktif' : 'diblokir' },
    })
    emit('changed')
  } catch (err) {
    pesanError(err)
  } finally {
    sedang.value = false
  }
}

async function hapus(u) {
  error.value = ''

  if (!window.confirm(`Hapus pengguna "${u.nama}" beserta seluruh data transaksinya?`)) return

  sedang.value = true
  try {
    await api(`/api/users.php?id=${u.id}`, { method: 'DELETE' })
    emit('changed')
  } catch (err) {
    pesanError(err)
  } finally {
    sedang.value = false
  }
}
</script>

<template>
  <div class="table-box">
    <div class="table-header">
      <h3>Daftar Pengguna Sistem &amp; Aktivitas</h3>
      <div class="cari-field">
        <span class="cari-ikon" aria-hidden="true">⌕</span>
        <input
          v-model="cari"
          type="search"
          class="filter-input"
          placeholder="Cari nama, email, atau username..."
        />
      </div>
    </div>

    <p v-if="error" class="pesan-error">{{ error }}</p>

    <div class="list-scroll">
      <table class="tabel-pengguna tabel-kartu list-row">
        <thead>
          <tr>
            <th>Nama Lengkap</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th class="th-nominal">Transaksi</th>
            <th>Bergabung</th>
            <th>Aksi Admin</th>
          </tr>
        </thead>
        <tbody>
          <SkeletonBaris v-if="memuat" :kolom="kolom" nominal />

          <tr v-else-if="hasil.length === 0" class="baris-kosong">
            <td :colspan="kolom">
              <DaftarKosong
                :ikon="kosong.ikon"
                :judul="kosong.judul"
                :teks="kosong.teks"
                :aksi="kosong.aksi"
                :aksi-sekunder="kosong.sekunder"
                @aksi="aksiKosong"
              />
            </td>
          </tr>

          <template v-else>
            <tr v-for="u in hasil" :key="u.id">
              <td class="sel-nama">
                <span class="sel-identitas">
                  <span class="avatar" aria-hidden="true">{{ inisial(u.nama) }}</span>
                  <span class="sel-teks">
                    <strong class="sel-judul">{{ u.nama }}</strong>
                    <span class="sel-sub">{{ u.email }}</span>
                  </span>
                </span>
              </td>
              <td class="sel-username" data-label="Username"><strong>{{ u.username }}</strong></td>
              <td class="sel-role"><span class="badge" :class="u.role">{{ u.role }}</span></td>
              <td class="sel-status" data-label="Status">
                <span class="badge" :style="u.status === 'diblokir'
                  ? 'background:#dd4b39;color:#fff'
                  : 'background:#00a65a;color:#fff'">
                  {{ u.status === 'diblokir' ? 'Diblokir' : 'Aktif' }}
                </span>
              </td>
              <td class="nowrap angka sel-trx" data-label="Transaksi">
                {{ u.jumlah_transaksi }} data<br />
                <small>{{ formatRupiah(u.total_nominal) }}</small>
              </td>
              <td class="nowrap sel-gabung" data-label="Bergabung">{{ formatTanggal(u.created_at) }}</td>
              <td class="nowrap sel-aksi">
                <template v-if="u.role === 'klien'">
                  <RouterLink :to="`/admin/pengguna/${u.id}`" class="btn-filter tombol">
                    🔍 Detail
                  </RouterLink>
                  <button
                    type="button"
                    class="btn-filter tombol"
                    :style="{ background: u.status === 'diblokir' ? '#00a65a' : '#f39c12' }"
                    :disabled="sedang"
                    @click="ubahStatus(u)"
                  >
                    {{ u.status === 'diblokir' ? 'Aktifkan' : 'Blokir' }}
                  </button>
                </template>

                <span v-if="u.id === currentId" class="akun-sendiri">(Akun Anda)</span>
                <button
                  v-else
                  type="button"
                  class="btn-delete tombol"
                  :disabled="sedang"
                  @click="hapus(u)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.pesan-error {
  background: #f8d7da;
  color: #721c24;
  padding: 0.6rem 0.85rem;
  border-radius: 6px;
  font-size: 0.82rem;
  margin-bottom: 0.85rem;
  border: 1px solid #f5c6cb;
}

.nowrap {
  white-space: nowrap;
}

.tombol {
  display: inline-block;
  border: 0;
  cursor: pointer;
  font-family: inherit;
  padding: 0.35rem 0.65rem;
  font-size: 0.75rem;
  border-radius: 6px;
  font-weight: 600;
  text-decoration: none;
  color: #ffffff;
  margin-right: 0.25rem;
  margin-bottom: 0.25rem;
}

button.tombol:disabled {
  opacity: 0.6;
  cursor: progress;
}

small {
  color: #888888;
  font-size: 0.72rem;
}

.akun-sendiri {
  color: #888888;
  font-size: 0.75rem;
}

/* Kolom Transaksi rata kanan agar lurus dengan header-nya. */
@media (min-width: 861px) {
  .tabel-pengguna .sel-trx {
    text-align: right;
  }
}

/* Kartu memakai struktur dari styles/tabel-kartu.css; di sini hanya urutan kolom. */
@media (max-width: 860px) {
  .tabel-pengguna td.sel-nama {
    order: 1;
    flex: 1 1 auto;
    min-width: 0;
    font-size: 1rem;
    color: #0f172a;
  }

  .tabel-pengguna td.sel-role {
    order: 2;
    flex: 0 0 auto;
  }

  .tabel-pengguna td.sel-username,
  .tabel-pengguna td.sel-status,
  .tabel-pengguna td.sel-trx,
  .tabel-pengguna td.sel-gabung {
    flex: 1 1 100%;
  }

  .tabel-pengguna td.sel-username {
    order: 3;
  }

  .tabel-pengguna td.sel-status {
    order: 4;
  }

  .tabel-pengguna td.sel-trx {
    order: 5;
  }

  .tabel-pengguna td.sel-gabung {
    order: 6;
  }

  .tabel-pengguna td.sel-trx br {
    display: none;
  }

  .tabel-pengguna td.sel-trx small {
    margin-left: 0.35rem;
  }

  .tabel-pengguna td.sel-aksi {
    order: 7;
  }
}
</style>
