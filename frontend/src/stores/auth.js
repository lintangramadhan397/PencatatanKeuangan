import { defineStore } from 'pinia'
import { api, muatTokenCsrf, setCsrfToken } from '@/api/client'

/**
 * Store auth: satu sumber kebenaran untuk "siapa yang sedang login".
 *
 * Catatan: store ini hanya untuk tampilan. Penjagaan sebenarnya tetap di
 * server (api/*.php memanggil wajib_login / wajib_role).
 */
export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    initialized: false,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => state.user !== null,
    isAdmin: (state) => state.user?.role === 'admin',
    isKlien: (state) => state.user?.role === 'klien',
    displayName: (state) => state.user?.nama ?? '',
  },

  actions: {
    /**
     * Dibaca sekali saat aplikasi dibuka (lihat router guard).
     * Memakai /api/session.php yang selalu 200, jadi tidak memicu error
     * di konsol saat pengunjung belum login.
     */
    async fetchSession() {
      this.loading = true

      try {
        const data = await api('/api/session.php')
        this.user = data?.authenticated ? data.user : null
        setCsrfToken(data?.csrf_token)
      } catch {
        this.user = null
      } finally {
        this.initialized = true
        this.loading = false
      }
    },

    async login(login, password) {
      const data = await api('/api/login.php', {
        method: 'POST',
        body: { login, password },
      })
      this.user = data.user
      setCsrfToken(data?.csrf_token)
      this.initialized = true
      return this.user
    },

    async logout() {
      try {
        await api('/api/logout.php', { method: 'POST', body: {} })
      } finally {
        this.user = null
        // Session di server sudah dihancurkan, jadi token lama tidak berlaku.
        // Ambil token baru untuk session kosong supaya permintaan berikutnya
        // (mis. login) tidak perlu ditolak 403 CSRF lebih dulu.
        setCsrfToken(null)
        await muatTokenCsrf()
      }
    },
  },
})
