<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { formatRibuan, parseRibuan } from '@/utils/format'

const props = defineProps({
  kategori: { type: Array, default: () => [] },
  transaksi: { type: Object, default: null },
  sedangSimpan: { type: Boolean, default: false },
  galatSimpan: { type: String, default: '' },
})

const judul = computed(() => (props.transaksi ? 'Ubah Transaksi' : 'Catat Transaksi Baru'))
const petunjuk = computed(() => (props.transaksi
  ? 'Perbarui data lalu simpan, atau tekan Batal Ubah untuk kembali ke mode catat.'
  : 'Isi data di bawah, lalu klik Simpan. Catatan langsung muncul di daftar.'))

const emit = defineEmits(['simpan', 'batal', 'ubah'])

function tanggalLokal() {
  const sekarang = new Date()
  const offset = sekarang.getTimezoneOffset() * 60000
  return new Date(sekarang.getTime() - offset).toISOString().slice(0, 10)
}

const form = reactive({
  judul: '',
  jenis: 'pengeluaran',
  kategori: '',
  nominalTeks: '',
  tanggal: tanggalLokal(),
})

const formEl = ref(null)

// Urutan ini juga urutan fokus saat submit gagal. Id elemen diturunkan dari kunci:
// judul -> #trxJudul dengan pesan #trxJudulGalat.
const URUTAN_FIELD = ['judul', 'kategori', 'nominal', 'tanggal']
const idField = (kunci) => `trx${kunci[0].toUpperCase()}${kunci.slice(1)}`
const idGalat = (kunci) => `${idField(kunci)}Galat`

const galat = reactive(Object.fromEntries(URUTAN_FIELD.map((kunci) => [kunci, ''])))

// Tanpa data kategori, select tidak bisa diisi pengguna: jangan tampilkan
// "wajib dipilih" untuk sesuatu yang tidak bisa mereka pilih.
const adaKategori = computed(() => props.kategori.length > 0)

function isiForm() {
  const t = props.transaksi
  form.judul = t?.judul ?? ''
  form.jenis = t?.jenis ?? 'pengeluaran'
  form.kategori = t?.kategori ?? props.kategori[0]?.nama_kategori ?? ''
  form.nominalTeks = t ? formatRibuan(Math.round(Number(t.nominal) || 0)) : ''
  form.tanggal = t?.tanggal ? String(t.tanggal).slice(0, 10) : tanggalLokal()
  kosongkanGalat()
}

watch(() => props.transaksi, isiForm, { immediate: true })

// Kategori bisa datang setelah form tampil (permintaan API selesai belakangan).
watch(
  () => props.kategori,
  (daftar) => {
    if ((!form.kategori || !daftar.some((k) => k.nama_kategori === form.kategori)) && daftar.length) {
      form.kategori = daftar[0].nama_kategori
      galat.kategori = ''
    }
  },
)

function kosongkanGalat() {
  URUTAN_FIELD.forEach((kunci) => {
    galat[kunci] = ''
  })
}

// Isian diperbaiki -> pesan field itu hilang, dan pesan galat server (milik induk)
// tidak boleh menetap karena sudah tidak menggambarkan isian terbaru.
function ubah(kunci) {
  galat[kunci] = ''
  emit('ubah')
}

function ubahNominal(event) {
  form.nominalTeks = formatRibuan(event.target.value)
  ubah('nominal')
}

// aria-invalid + aria-describedby muncul dan hilang bersama pesannya.
function ariaField(kunci) {
  return galat[kunci]
    ? { 'aria-invalid': 'true', 'aria-describedby': idGalat(kunci) }
    : {}
}

function validasi() {
  kosongkanGalat()

  if (!form.judul.trim()) galat.judul = 'Keterangan transaksi wajib diisi.'
  if (adaKategori.value && !form.kategori) galat.kategori = 'Kategori wajib dipilih.'
  if (parseRibuan(form.nominalTeks) <= 0) galat.nominal = 'Nominal harus lebih besar dari 0.'
  if (!form.tanggal) galat.tanggal = 'Tanggal wajib diisi.'

  return URUTAN_FIELD.find((kunci) => galat[kunci]) ?? null
}

async function kirim() {
  const bermasalah = validasi()
  if (bermasalah) {
    // Fokus pindah ke field pertama yang salah; aria-describedby dibacakan bersamanya.
    await nextTick()
    formEl.value?.querySelector(`#${idField(bermasalah)}`)?.focus()
    return
  }

  emit('simpan', {
    judul: form.judul.trim(),
    jenis: form.jenis,
    kategori: form.kategori,
    nominal: parseRibuan(form.nominalTeks),
    tanggal: form.tanggal,
  })
}
</script>

<template>
  <div class="form-box">
    <h3>{{ judul }}</h3>
    <p class="form-hint">{{ petunjuk }}</p>

    <div v-if="galatSimpan" class="alert-error" role="alert">
      {{ galatSimpan }}
    </div>

    <!-- novalidate: validasi milik kita yang berjalan, bukan tooltip bawaan browser. -->
    <form ref="formEl" class="form-trx" novalidate @submit.prevent="kirim">
      <div class="field">
        <label for="trxJudul">Keterangan</label>
        <input
          id="trxJudul"
          v-model.trim="form.judul"
          type="text"
          placeholder="misal: Gaji bulanan"
          maxlength="150"
          required
          v-bind="ariaField('judul')"
          @input="ubah('judul')"
        />
        <p v-if="galat.judul" :id="idGalat('judul')" class="pesan-field">{{ galat.judul }}</p>
      </div>

      <div class="field">
        <label for="trxJenis">Jenis Transaksi</label>
        <select id="trxJenis" v-model="form.jenis" class="select-jenis" :class="form.jenis" required>
          <option value="pengeluaran">Pengeluaran</option>
          <option value="pemasukan">Pemasukan</option>
        </select>
      </div>

      <div class="field">
        <label for="trxKategori">Kategori</label>
        <select
          id="trxKategori"
          v-model="form.kategori"
          required
          :disabled="!adaKategori"
          v-bind="ariaField('kategori')"
          @change="ubah('kategori')"
        >
          <option v-for="k in kategori" :key="k.id" :value="k.nama_kategori">
            {{ k.nama_kategori }}
          </option>
        </select>
        <p v-if="galat.kategori" :id="idGalat('kategori')" class="pesan-field">{{ galat.kategori }}</p>
        <p v-else-if="!adaKategori" class="petunjuk-field">
          Belum ada kategori. Tambahkan kategori lebih dulu, lalu muat ulang halaman.
        </p>
      </div>

      <div class="field">
        <label for="trxNominal">Nominal</label>
        <div class="input-prefix">
          <span>Rp</span>
          <input
            id="trxNominal"
            :value="form.nominalTeks"
            type="text"
            inputmode="numeric"
            placeholder="0"
            autocomplete="off"
            required
            v-bind="ariaField('nominal')"
            @input="ubahNominal"
          />
        </div>
        <p v-if="galat.nominal" :id="idGalat('nominal')" class="pesan-field">{{ galat.nominal }}</p>
      </div>

      <div class="field">
        <label for="trxTanggal">Tanggal</label>
        <input
          id="trxTanggal"
          v-model="form.tanggal"
          type="date"
          required
          v-bind="ariaField('tanggal')"
          @input="ubah('tanggal')"
        />
        <p v-if="galat.tanggal" :id="idGalat('tanggal')" class="pesan-field">{{ galat.tanggal }}</p>
      </div>

      <button type="submit" class="btn-simpan-trx" :disabled="sedangSimpan">
        {{ sedangSimpan ? 'Menyimpan...' : (transaksi ? 'Perbarui Transaksi' : 'Simpan Transaksi') }}
      </button>

      <button v-if="transaksi" type="button" class="btn-batal" :disabled="sedangSimpan" @click="emit('batal')">
        Batal Ubah
      </button>
    </form>
  </div>
</template>

<style scoped>
.alert-error {
  background: #f8d7da;
  color: #721c24;
  padding: 0.65rem 0.85rem;
  border-radius: 6px;
  font-size: 0.82rem;
  border: 1px solid #f5c6cb;
  margin-bottom: 0.9rem;
}

.pesan-field {
  margin: 0.3rem 0 0;
  font-size: 0.78rem;
  color: #c0392b;
}

.petunjuk-field {
  margin: 0.3rem 0 0;
  font-size: 0.78rem;
  color: #7a7a7a;
}

.field input[aria-invalid='true'],
.field select[aria-invalid='true'] {
  border-color: #dd4b39;
}

.btn-batal {
  width: 100%;
  padding: 0.6rem 1rem;
  border: 1px solid #d2d6de;
  border-radius: 6px;
  background: #f4f6f9;
  color: #333333;
  font-family: inherit;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-batal:hover:not(:disabled) {
  background: #e6eaef;
}

.btn-batal:disabled {
  opacity: 0.65;
  cursor: progress;
}

.btn-simpan-trx:disabled {
  opacity: 0.65;
  cursor: progress;
}
</style>
