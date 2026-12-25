import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  build: {
    // Keep fonts as separate files: our security policy forbids inlined ones.
    assetsInlineLimit: 0,
  },
  server: {
    host: true,
    // While developing, /api requests go to nginx, which passes them to PHP.
    proxy: { '/api': process.env.API_URL ?? 'http://localhost:8080' },
  },
})
