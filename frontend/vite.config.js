import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

// LOCAL DEVELOPMENT ONLY:
// Put the entire project folder inside XAMPP htdocs.
// Example: C:/xampp/htdocs/gabule-system
// The React app runs at localhost:5173, but PHP runs through Apache.
// This proxy forwards /api/... to /gabule-system/api/... automatically.
// In the built online app, Vite is no longer running: the browser requests
// /api/... directly from the same hosting domain.
const repoFolder = path.basename(
  path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
)

export default defineConfig({
  plugins: [react()],
  base: '/',
  server: {
    port: 5173,
    proxy: {
      '/api': {
        target: 'http://localhost',
        changeOrigin: true,
        rewrite: (requestPath) => `/${repoFolder}${requestPath}`,
      },
    },
  },
})
