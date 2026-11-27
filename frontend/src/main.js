import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'

// Memakai ulang CSS yang sudah ada di aplikasi PHP lama (tidak disalin).
import '../../assets/style.css'
// Token & pola tile bento yang dipakai bersama dashboard klien dan admin.
import './styles/bento.css'
// Pola tabel lebar -> kartu di layar kecil untuk tabel transaksi, pesan, dan pengguna.
import './styles/tabel-kartu.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)
app.mount('#app')
