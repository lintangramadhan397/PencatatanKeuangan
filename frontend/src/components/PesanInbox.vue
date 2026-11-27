<script setup>
import { computed, ref } from 'vue'
import { api } from '@/api/client'
import { formatTanggalWaktu, inisial } from '@/utils/format'
import SkeletonBaris from '@/components/SkeletonBaris.vue'
import DaftarKosong from '@/components/DaftarKosong.vue'

const props = defineProps({
  pesan: { type: Array, default: () => [] },
  memuat: { type: Boolean, default: false },
})

const emit = defineEmits(['changed'])

const balasId = ref(null)
const balasan = ref('')
const error = ref('')
const sukses = ref('')
const sedang = ref(false)

const pesanAktif = computed(() => props.pesan.find((p) => p.id === balasId.value) || null)

function mulaiBalas(p) {
  error.value = ''
  sukses.value = ''
  balasId.value = p.id
  balasan.value = p.balasan ?? ''
}

function batal() {
  balasId.value = null
  balasan.value = ''
}

async function kirimBalasan() {
  error.value = ''
  sukses.value = ''

  if (!balasan.value.trim()) {
    error.value = 'Isi balasan tidak boleh kosong!'
    return
  }

  sedang.value = true
  try {
    await api('/api/pesan.php', {
      method: 'PUT',
      body: { id: balasId.value, balasan: balasan.value.trim() },
    })
    sukses.value = 'Balasan berhasil dikirim.'
    batal()
    emit('changed')
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}

async function hapus(p) {
  if (!window.confirm('Hapus pesan ini?')) return

  error.value = ''
  sukses.value = ''
  sedang.value = true
  try {
    await api(`/api/pesan.php?id=${p.id}`, { method: 'DELETE' })
    sukses.value = 'Pesan berhasil dihapus.'
    emit('changed')
  } catch (err) {
    error.value = err.message
  } finally {
    sedang.value = false
  }
}
</script>

<template>
  <div class="table-box" style="border-top-color: #f39c12">
    <div class="table-header">
      <h3>📩 Kotak Masuk Pengajuan &amp; Bantuan Klien</h3>
      <span class="jumlah">{{ pesan.length }} pesan</span>
    </div>

    <p v-if="error" class="pesan error">{{ error }}</p>
    <p v-if="sukses" class="pesan sukses">{{ sukses }}</p>

    <div v-if="pesanAktif" class="panel-balas">
      <h4>Balas Pesan dari {{ pesanAktif.nama_klien }}</h4>
      <p class="isi-asli">"{{ pesanAktif.pesan }}"</p>
      <textarea v-model="balasan" rows="4" maxlength="5000" placeholder="Ketik tanggapan untuk klien..."></textarea>
      <div class="aksi-balas">
        <button type="button" class="btn-filter" style="background: #f39c12" :disabled="sedang" @click="kirimBalasan">
          📤 Kirim Balasan
        </button>
        <button type="button" class="btn-reset-filter" @click="batal">Batal</button>
      </div>
    </div>

    <div class="list-scroll">
      <table class="tabel-pesan tabel-kartu list-row">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Nama Klien</th>
            <th>Pesan / Status</th>
            <th>Aksi Admin</th>
          </tr>
        </thead>
        <tbody>
          <SkeletonBaris v-if="memuat" :kolom="4" />

          <tr v-else-if="pesan.length === 0" class="baris-kosong">
            <td colspan="4">
              <DaftarKosong
                ikon="📭"
                judul="Kotak masuk kosong"
                teks="Belum ada pengajuan atau pertanyaan bantuan dari klien."
                aksi="Muat ulang"
                aksi-sekunder
                @aksi="emit('changed')"
              />
            </td>
          </tr>

          <template v-else>
            <tr v-for="p in pesan" :key="p.id">
              <td class="waktu sel-waktu angka">{{ formatTanggalWaktu(p.created_at) }}</td>
              <td class="sel-nama">
                <span class="sel-identitas">
                  <span class="avatar" aria-hidden="true">{{ inisial(p.nama_klien) }}</span>
                  <span class="sel-teks">
                    <strong class="sel-judul">{{ p.nama_klien }}</strong>
                    <span class="sel-sub">{{ p.email_klien }}</span>
                  </span>
                </span>
              </td>
              <td class="isi sel-isi">
                {{ p.pesan }}
                <div v-if="p.balasan" class="balasan">
                  ✓ Dibalas: {{ p.balasan }}
                </div>
                <div v-else class="menunggu">⏳ Menunggu balasan</div>
              </td>
              <td class="nowrap sel-aksi">
                <button type="button" class="btn-filter tombol" style="background: #f39c12" @click="mulaiBalas(p)">
                  💬 Balas
                </button>
                <button type="button" class="btn-delete tombol" :disabled="sedang" @click="hapus(p)">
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
.jumlah {
  font-size: 0.8rem;
  color: #888888;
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

.panel-balas {
  background: #f9fafc;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  padding: 1rem;
  margin-bottom: 1.25rem;
}

.panel-balas h4 {
  font-size: 0.95rem;
  margin-bottom: 0.5rem;
}

.isi-asli {
  font-size: 0.82rem;
  color: #666666;
  margin-bottom: 0.75rem;
}

.panel-balas textarea {
  width: 100%;
  padding: 0.7rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  font-family: inherit;
  font-size: 0.9rem;
  resize: vertical;
}

.aksi-balas {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.6rem;
  flex-wrap: wrap;
}

.waktu {
  font-size: 0.8rem;
  white-space: nowrap;
}

.isi {
  font-size: 0.88rem;
  max-width: 380px;
}

.balasan {
  margin-top: 0.4rem;
  color: #00a65a;
  font-size: 0.8rem;
  font-weight: 600;
}

.menunggu {
  margin-top: 0.4rem;
  color: #f39c12;
  font-size: 0.8rem;
  font-weight: 600;
}

.nowrap {
  white-space: nowrap;
}

.tombol {
  border: 0;
  cursor: pointer;
  font-family: inherit;
  padding: 0.3rem 0.6rem;
  font-size: 0.75rem;
  border-radius: 6px;
  font-weight: 600;
  color: #ffffff;
  margin-right: 0.25rem;
}

button.tombol:disabled {
  opacity: 0.6;
  cursor: progress;
}

/* Kartu memakai struktur dari styles/tabel-kartu.css; di sini hanya urutan kolom. */
@media (max-width: 860px) {
  .tabel-pesan td.sel-nama {
    order: 1;
    flex: 1 1 auto;
    min-width: 0;
    font-size: 1rem;
  }

  .tabel-pesan td.sel-waktu {
    order: 2;
    flex: 0 0 auto;
    font-size: 0.75rem;
    color: #7c8ba1;
  }

  /* Isi pesan + status balasan harus bertumpuk, bukan berjajar seperti sel lain. */
  .tabel-pesan td.sel-isi {
    order: 3;
    display: block;
    flex: 1 1 100%;
    max-width: none;
    margin-top: 0.25rem;
    font-size: 0.9rem;
    color: #475569;
  }

  .tabel-pesan td.sel-aksi {
    order: 4;
  }
}
</style>
