import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react()],
  // Build the SPA shell into backend/public/spa — Laravel serves it with
  // injected SEO meta for crawlable routes. (emptyOutDir scoped to spa/ only,
  // so Laravel's index.php & .htaccess survive.)
  build: {
    outDir: '../backend/public/spa',
    emptyOutDir: true,
  },
  server: {
    port: 5173,
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
      '/storage': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
})
