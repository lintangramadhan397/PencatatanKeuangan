<script setup>
import { ref } from 'vue'
import { api } from '@/api/client'
import { inisial } from '@/utils/format'
import SkeletonBaris from '@/components/SkeletonBaris.vue'
import DaftarKosong from '@/components/DaftarKosong.vue'

defineProps({
  kategori: { type: Array, default: () => [] },
  memuat: { type: Boolean, default: false },
})

const emit = defineEmits(['changed'])

const namaBaru = ref('')
const editId = ref(null)
const editNama = ref('')
const error = ref('')
const sukses = ref('')
const sedang = ref(false)
const inputBaru = ref(null)

function resetPesan() {
  error.value = ''
  sukses.value = ''
}

async function tambah() {
  resetPesan()

  if (!namaBaru.value.trim()) {
    error.value = 'Nama kategori tidak boleh kosong.'
    return
  }

  sedang.value = true
  try {
    await api('/api/kategori.php', {
      method: 'POST',
      body: { nama_kategori: namaBaru.value.trim() },
    })
    namaBaru.value = ''
    sukses.value = 'Kategori baru berhasil ditambahkan.'
    emit('changed')
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}

function mulaiUbah(k) {
  resetPesan()
  editId.value = k.id
  editNama.value = k.nama_kategori
}

function batalUbah() {
  editId.value = null
  editNama.value = ''
}

function fokusTambah() {
  inputBaru.value?.focus()
}

async function simpanUbah(k) {
  resetPesan()

  if (!editNama.value.trim()) {
    error.value = 'Nama kategori tidak boleh kosong.'
    return
  }

  sedang.value = true
  try {
    const hasil = await api('/api/kategori.php', {
      method: 'PUT',
      body: { id: k.id, nama_kategori: editNama.value.trim() },
    })
    const jumlah = hasil?.transaksi_diperbarui ?? 0
    sukses.value = jumlah > 0
      ? `Kategori diubah. ${jumlah} transaksi ikut diperbarui.`
      : 'Kategori berhasil diubah.'
    batalUbah()
    emit('changed')
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}

async function hapus(k) {
  resetPesan()

  if (!window.confirm(`Yakin ingin menghapus kategori "${k.nama_kategori}"?`)) return

  sedang.value = true
  try {
    await api(`/api/kategori.php?id=${k.id}`, { method: 'DELETE' })
    sukses.value = 'Kategori berhasil dihapus.'
    emit('changed')
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}
</script>

<template>
  <div class="table-box">
    <div class="table-header">
      <h3>Kelola Master Kategori Transaksi</h3>
      <div class="tambah-kategori">
        <input
          ref="inputBaru"
          v-model="namaBaru"
          type="text"
          maxlength="100"
          placeholder="Nama kategori baru..."
          @keyup.enter="tambah"
        />
        <button type="button" class="btn-filter" style="background: #00a65a" :disabled="sedang" @click="tambah">
          + Tambah
        </button>
      </div>
    </div>

    <p v-if="error" class="pesan error">{{ error }}</p>
    <p v-if="sukses" class="pesan sukses">{{ sukses }}</p>

    <div class="list-scroll">
      <table class="tabel-kategori tabel-kartu list-row">
        <thead>
          <tr>
            <th>Nama Kategori</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <SkeletonBaris v-if="memuat" :kolom="2" :jumlah="3" />

          <tr v-else-if="kategori.length === 0" class="baris-kosong">
            <td colspan="2">
              <DaftarKosong
                ikon="🏷️"
                judul="Belum ada kategori"
                teks="Tambahkan kategori supaya transaksi bisa dikelompokkan di ringkasan dan grafik."
                aksi="＋ Tambah kategori"
                @aksi="fokusTambah"
              />
            </td>
          </tr>

          <template v-else>
            <tr v-for="k in kategori" :key="k.id">
              <td class="sel-nama">
                <span class="sel-identitas">
                  <span class="avatar" aria-hidden="true">{{ inisial(k.nama_kategori, 1) }}</span>
                  <span class="sel-teks">
                    <template v-if="editId === k.id">
                      <input
                        v-model="editNama"
                        type="text"
                        maxlength="100"
                        class="input-ubah"
                        @keyup.enter="simpanUbah(k)"
                      />
                    </template>
                    <template v-else>
                      <strong class="sel-judul">{{ k.nama_kategori }}</strong>
                      <span class="sel-sub">Kategori #{{ k.id }}</span>
                    </template>
                  </span>
                </span>
              </td>
              <td class="sel-aksi">
                <template v-if="editId === k.id">
                  <button type="button" class="btn-filter" :disabled="sedang" @click="simpanUbah(k)">Simpan</button>
                  <button type="button" class="btn-reset-filter" @click="batalUbah">Batal</button>
                </template>
                <template v-else>
                  <button type="button" class="btn-edit" @click="mulaiUbah(k)">Ubah</button>
                  <button type="button" class="btn-delete" @click="hapus(k)">Hapus</button>
                </template>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <p class="catatan">
      Kategori yang dihapus tidak mengubah transaksi lama; nama kategori yang tidak
      terdaftar dihitung sebagai "Lainnya" pada grafik.
    </p>
  </div>
</template>

<style scoped>
.tambah-kategori {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.tambah-kategori input {
  width: 240px;
  max-width: 100%;
  padding: 0.5rem 0.75rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-size: 0.9rem;
  font-family: inherit;
  transition: border-color 0.15s, box-shadow 0.15s;
}

.tambah-kategori input:focus {
  outline: none;
  border-color: #3c8dbc;
  box-shadow: 0 0 0 3px rgba(60, 141, 188, 0.15);
}

.input-ubah {
  width: 100%;
  max-width: 320px;
  padding: 0.4rem 0.6rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-family: inherit;
  font-size: 0.9rem;
}

.pesan {
  padding: 0.6rem 0.85rem;
  border-radius: 6px;
  font-size: 0.82rem;
  margin-bottom: 0.85rem;
}

.pesan.error {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

.pesan.sukses {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

button.btn-edit,
button.btn-delete,
button.btn-filter,
button.btn-reset-filter {
  border: 0;
  cursor: pointer;
  font-family: inherit;
  margin-right: 0.3rem;
}

button:disabled {
  opacity: 0.6;
  cursor: progress;
}

.catatan {
  margin-top: 0.85rem;
  font-size: 0.78rem;
  color: #888888;
}

/* Kartu di layar kecil: aksi di baris sendiri. */
@media (max-width: 860px) {
  .tambah-kategori,
  .tambah-kategori input {
    width: 100%;
  }

  .table-header {
    align-items: stretch;
  }

  .tabel-kategori td.sel-nama {
    order: 1;
    flex: 1 1 100%;
  }

  .tabel-kategori td.sel-aksi {
    order: 2;
  }
}
</style>
