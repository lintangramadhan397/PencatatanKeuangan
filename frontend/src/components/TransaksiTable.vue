<script setup>
import { computed, ref } from 'vue'
import { formatRupiah, formatTanggal, inisial } from '@/utils/format'
import SkeletonBaris from '@/components/SkeletonBaris.vue'
import DaftarKosong from '@/components/DaftarKosong.vue'

const props = defineProps({
  daftar: { type: Array, default: () => [] },
  tampilUser: { type: Boolean, default: false },
  tampilAksi: { type: Boolean, default: true },
  placeholder: { type: String, default: 'Cari transaksi...' },
  memuat: { type: Boolean, default: false },
  bolehTambah: { type: Boolean, default: false },
})

const emit = defineEmits(['edit', 'hapus', 'tambah', 'muatUlang'])

const cari = ref('')

const hasil = computed(() => {
  const kata = cari.value.trim().toLowerCase()
  if (!kata) return props.daftar

  return props.daftar.filter((t) =>
    [t.judul, t.kategori, t.jenis, t.nama_user, t.tanggal]
      .filter(Boolean)
      .some((nilai) => String(nilai).toLowerCase().includes(kata)),
  )
})

// Kategori tinggal di baris kedua identitas, jadi tidak perlu kolom sendiri.
const kolom = computed(() => (props.tampilAksi ? (props.tampilUser ? 6 : 5) : (props.tampilUser ? 5 : 4)))

const adaCari = computed(() => cari.value.trim().length > 0)

const kosong = computed(() => {
  if (adaCari.value) {
    return {
      ikon: '🔍',
      judul: 'Tidak ada yang cocok',
      teks: `Tidak ada transaksi yang cocok dengan “${cari.value.trim()}”.`,
      aksi: 'Hapus pencarian',
      sekunder: false,
    }
  }

  return {
    ikon: '🧾',
    judul: 'Belum ada transaksi',
    teks: 'Catat transaksi pertama pada bulan ini supaya ringkasan dan grafik ikut terisi.',
    aksi: props.bolehTambah ? '＋ Catat Transaksi' : 'Muat ulang',
    sekunder: !props.bolehTambah,
  }
})

function aksiKosong() {
  if (adaCari.value) {
    cari.value = ''
  } else if (props.bolehTambah) {
    emit('tambah')
  } else {
    emit('muatUlang')
  }
}
</script>

<template>
  <div class="cari-baris">
    <div class="cari-field">
      <span class="cari-ikon" aria-hidden="true">⌕</span>
      <input v-model="cari" type="search" class="filter-input" :placeholder="placeholder" />
    </div>
    <span class="jumlah-data">{{ hasil.length }} data</span>
  </div>

  <div class="list-scroll">
    <table class="tabel-transaksi tabel-kartu list-row">
      <thead>
        <tr>
          <th v-if="tampilUser">Pemilik</th>
          <th>Tanggal</th>
          <th>Keterangan</th>
          <th>Jenis</th>
          <th class="th-nominal">Nominal</th>
          <th v-if="tampilAksi">Aksi</th>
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
          <tr v-for="t in hasil" :key="t.id">
            <td v-if="tampilUser" data-label="Pemilik" class="sel-pemilik">
              <strong>{{ t.nama_user }}</strong>
            </td>
            <td data-label="Tanggal" class="sel-tanggal angka">{{ formatTanggal(t.tanggal) }}</td>
            <td data-label="Keterangan" class="sel-keterangan">
              <span class="sel-identitas">
                <span class="avatar" aria-hidden="true">{{ inisial(t.judul) }}</span>
                <span class="sel-teks">
                  <strong class="sel-judul">{{ t.judul }}</strong>
                  <span class="sel-sub">{{ t.kategori }}</span>
                </span>
              </span>
            </td>
            <td data-label="Jenis" class="sel-jenis">
              <span class="badge" :class="t.jenis">{{ t.jenis }}</span>
            </td>
            <td data-label="Nominal" class="nominal angka sel-nominal">{{ formatRupiah(t.nominal) }}</td>
            <td v-if="tampilAksi" class="aksi sel-aksi">
              <button type="button" class="btn-edit" @click="emit('edit', t, $event)">Edit</button>
              <button type="button" class="btn-delete" @click="emit('hapus', t)">Hapus</button>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.cari-baris {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
  flex-wrap: wrap;
}

.jumlah-data {
  font-size: 0.8rem;
  color: #888888;
}

.nominal {
  white-space: nowrap;
}

.aksi {
  white-space: nowrap;
}

button.btn-edit,
button.btn-delete {
  border: 0;
  cursor: pointer;
  font-family: inherit;
  margin-right: 0.35rem;
}

/* Kartu memakai struktur dari styles/tabel-kartu.css; di sini hanya urutan kolom. */
@media (max-width: 860px) {
  .tabel-transaksi td.sel-pemilik {
    order: 0;
    flex: 1 1 100%;
  }

  /* flex-basis 0 supaya judul menyusut dan nominal tetap sebaris di kanan. */
  .tabel-transaksi td.sel-keterangan {
    order: 1;
    flex: 1 1 0;
    min-width: 0;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
  }

  .tabel-transaksi td.sel-keterangan .sel-judul {
    overflow-wrap: anywhere;
  }

  .tabel-transaksi td.sel-nominal {
    order: 2;
    flex: 0 0 auto;
    margin-left: auto;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
  }

  .tabel-transaksi td[data-label].sel-keterangan::before,
  .tabel-transaksi td[data-label].sel-nominal::before {
    content: none;
  }

  .tabel-transaksi td.sel-tanggal,
  .tabel-transaksi td.sel-jenis {
    flex: 1 1 100%;
  }

  .tabel-transaksi td.sel-tanggal {
    order: 3;
  }

  .tabel-transaksi td.sel-jenis {
    order: 4;
  }

  .tabel-transaksi td.sel-aksi {
    order: 5;
  }
}
</style>
