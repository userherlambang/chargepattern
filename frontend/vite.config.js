import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  base: './',
  build: {
    outDir: '../dist',
    emptyOutDir: true,
    assetsDir: 'assets',
    rollupOptions: {
      output: {
        entryFileNames: 'assets/chargepattern.js',
        chunkFileNames: 'assets/[name].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.name && assetInfo.name.endsWith('.css')) {
            return 'assets/chargepattern.css';
          }
          return 'assets/[name][extname]';
        }
      }
    }
  },
  server: {
    port: 5173,
    proxy: {
      '/daming': {
        target: 'http://localhost',
        changeOrigin: true
      }
    }
  }
});
