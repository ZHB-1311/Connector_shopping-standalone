import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url'

// 构建产物输出到 dist；部署时整目录覆盖 public/backend（见 README.md）
export default defineConfig({
  base: './',
  plugins: [vue()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) }
  },
  build: {
    outDir: 'dist',
    assetsDir: 'js',
    chunkSizeWarningLimit: 2000
  },
  server: {
    host: '0.0.0.0',
    port: 5176,
    proxy: {
      '/merchant': { target: process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000', changeOrigin: true, secure: false },
      '/login': { target: process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000', changeOrigin: true, secure: false },
      '/admin': { target: process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000', changeOrigin: true, secure: false },
      '/addons': { target: process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000', changeOrigin: true, secure: false }
    }
  }
})
