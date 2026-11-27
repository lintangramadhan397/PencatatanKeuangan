<script setup>
import { computed } from 'vue'
import { formatBulan, formatRupiah } from '@/utils/format'

const props = defineProps({
  data: { type: Object, default: null },
  // ringkas: kolom Selisih dilebur ke Perubahan ("+Rp 20.000 (+23%)").
  ringkas: { type: Boolean, default: false },
})

const baris = computed(() => props.data?.kategori ?? [])
const labelSekarang = computed(() => formatBulan(props.data?.bulan))
const labelLalu = computed(() => formatBulan(props.data?.bulan_lalu))
const totalSelisih = computed(
  () => (Number(props.data?.total_sekarang) || 0) - (Number(props.data?.total_lalu) || 0),
)

/** "+Rp 20.000" / "-Rp 50.000" / "Rp 0" tanpa tanda minus ganda. */
function teksSelisih(nilai) {
  const angka = Number(nilai) || 0
  if (angka === 0) return formatRupiah(0)
  return (angka > 0 ? '+' : '-') + formatRupiah(Math.abs(angka))
}

function teksPersen(nilai) {
  if (nilai === null || nilai === undefined) return 'baru'
  const tanda = nilai > 0 ? '+' : ''
  return `${tanda}${String(nilai).replace('.', ',')}%`
}

/** Selisih dan persen dalam satu sel supaya tabel hemat satu kolom. */
function teksPerubahan(b) {
  return `${teksSelisih(b.selisih)} (${teksPersen(b.persen)})`
}
</script>

<template>
  <div v-if="data" class="table-box">
    <div class="table-header">
      <h3>Perbandingan Pengeluaran per Kategori</h3>
      <span class="sub">{{ labelSekarang }} vs {{ labelLalu }}</span>
    </div>

    <table v-if="baris.length" class="tabel-kartu tabel-perbandingan">
      <thead>
        <tr>
          <th>Kategori</th>
          <th class="angka">{{ labelSekarang }}</th>
          <th class="angka">{{ labelLalu }}</th>
          <th v-if="!ringkas" class="angka">Selisih</th>
          <th class="angka">Perubahan</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="b in baris" :key="b.nama">
          <td data-label="Kategori">{{ b.nama }}</td>
          <td class="angka" :data-label="labelSekarang">{{ formatRupiah(b.sekarang) }}</td>
          <td class="angka" :data-label="labelLalu">{{ formatRupiah(b.lalu) }}</td>
          <td
            v-if="!ringkas"
            class="angka"
            data-label="Selisih"
            :class="{ naik: b.selisih > 0, turun: b.selisih < 0 }"
          >
            {{ teksSelisih(b.selisih) }}
          </td>
          <td
            class="angka"
            data-label="Perubahan"
            :class="{ naik: b.selisih > 0, turun: b.selisih < 0 }"
          >
            {{ ringkas ? teksPerubahan(b) : teksPersen(b.persen) }}
          </td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <td data-label="Kategori"><strong>Total</strong></td>
          <td class="angka" :data-label="labelSekarang">{{ formatRupiah(data.total_sekarang) }}</td>
          <td class="angka" :data-label="labelLalu">{{ formatRupiah(data.total_lalu) }}</td>
          <td
            v-if="!ringkas"
            class="angka"
            data-label="Selisih"
            :class="{ naik: totalSelisih > 0, turun: totalSelisih < 0 }"
          >
            {{ teksSelisih(totalSelisih) }}
          </td>
          <td
            v-if="ringkas"
            class="angka"
            data-label="Perubahan"
            :class="{ naik: totalSelisih > 0, turun: totalSelisih < 0 }"
          >
            {{ teksSelisih(totalSelisih) }}
          </td>
          <td v-else class="angka sel-kosong"></td>
        </tr>
      </tfoot>
    </table>

    <p v-else class="kosong">
      Belum ada pengeluaran pada {{ labelSekarang }} maupun {{ labelLalu }}.
    </p>

    <!-- Di HP tabel diganti tiga baris saja: nama, nominal bulan ini, perubahan. -->
    <ul v-if="baris.length" class="banding-hp">
      <li v-for="b in baris" :key="b.nama">
        <p class="bh-nama">{{ b.nama }}</p>
        <p class="bh-nominal">{{ formatRupiah(b.sekarang) }}</p>
        <p class="bh-ubah" :class="{ naik: b.selisih > 0, turun: b.selisih < 0 }">
          {{ teksPerubahan(b) }}
        </p>
      </li>
      <li class="bh-total">
        <p class="bh-nama">Total</p>
        <p class="bh-nominal">{{ formatRupiah(data.total_sekarang) }}</p>
        <p class="bh-ubah" :class="{ naik: totalSelisih > 0, turun: totalSelisih < 0 }">
          {{ teksSelisih(totalSelisih) }}
        </p>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.sub {
  font-size: 0.8rem;
  color: #888888;
}

.angka {
  text-align: right;
  white-space: nowrap;
}

.naik {
  color: #dd4b39;
  font-weight: 600;
}

.turun {
  color: #00a65a;
  font-weight: 600;
}

.kosong {
  color: #666666;
  font-size: 0.88rem;
}

tfoot td {
  background: #f9fafc;
}

/* Daftar 3 baris hanya untuk HP; desktop dan tablet tetap memakai tabel. */
.banding-hp {
  display: none;
}

@media (max-width: 780px) {
  .tabel-perbandingan {
    display: none;
  }

  .banding-hp {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
  }

  .banding-hp li {
    padding: 0.85rem 1rem;
    border: 1px solid #e6ecf4;
    border-radius: 14px;
    background: #ffffff;
  }

  .banding-hp .bh-nama {
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #7c8ba1;
  }

  .banding-hp .bh-nominal {
    margin-top: 0.15rem;
    font-size: 1.1rem;
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
  }

  .banding-hp .bh-ubah {
    margin-top: 0.15rem;
    font-size: 0.82rem;
    font-weight: 600;
    color: #64748b;
  }

  .banding-hp .bh-total {
    background: #f9fafc;
  }
}

/* Di mode kartu, latar tfoot per sel akan terlihat belang; samakan saja. */
@media (max-width: 860px) {
  tfoot td {
    background: transparent;
  }

  /* Satu kolom satu baris supaya label dan nilai tidak berdampingan acak. */
  .tabel-perbandingan td {
    flex: 1 1 100%;
  }
}
</style>
