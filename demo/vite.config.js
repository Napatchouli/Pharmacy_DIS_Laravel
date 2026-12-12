import { defineConfig } from 'vite';

export default defineConfig({
  base: process.env.DEMO_BASE || '/Pharmacy_DIS_Laravel/',
  build: {
    outDir: 'dist',
    emptyOutDir: true,
  },
});
