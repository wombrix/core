import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [vue()],
  test: {
    environment: 'jsdom',
    coverage: {
      include: ['src/**/*.{js,vue}'],
      exclude: ['src/**/*.test.js'],
      reporter: ['text', 'json-summary'],
      thresholds: { branches: 100 },
    },
  },
})
