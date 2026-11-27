import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

/**
 * Tujuan proxy API.
 *
 * Default: aplikasi PHP di Apache XAMPP (http://localhost/expense_tracker).
 * Bisa diganti lewat environment variable, misalnya saat backend dijalankan
 * dengan PHP built-in server:
 *
 *   API_TARGET=http://127.0.0.1:8000 npm run dev
 *
 * Dengan proxy ini, browser hanya bicara ke http://127.0.0.1:5173, jadi
 * cookie session PHP tetap "same-origin" dan tidak perlu setting CORS.
 */
const apiTarget = process.env.API_TARGET || 'http://localhost/expense_tracker'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    host: '127.0.0.1',
    port: 5173,
    strictPort: true,
    fs: {
      // assets/style.css milik aplikasi lama berada di luar folder frontend/.
      allow: ['..'],
    },
    proxy: {
      '/api': {
        target: apiTarget,
        changeOrigin: true,
      },
    },
  },
})
