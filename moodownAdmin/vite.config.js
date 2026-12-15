import path from 'node:path'
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import vuetify from 'vite-plugin-vuetify'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, import.meta.dirname, '')
  const root = import.meta.dirname
  return {
  plugins: [
    vue(),
    // Vuetify 3/4 由本插件按需导入；勿再用 VuetifyResolver（面向 Vuetify 2，路径会错）
    vuetify({ autoImport: true }),
    AutoImport({
      imports: ['vue', 'vue-router', 'pinia'],
      dts: false,
    }),
    Components({
      dirs: ['src/components'],
      extensions: ['vue'],
      deep: true,
      dts: false,
    }),
  ],
  resolve: {
    alias: {
      '@': path.resolve(root, 'src'),
      '@api': path.resolve(root, 'src/api'),
      '@assets': path.resolve(root, 'src/assets'),
      '@components': path.resolve(root, 'src/components'),
      '@layouts': path.resolve(root, 'src/layouts'),
      '@router': path.resolve(root, 'src/router'),
      '@stores': path.resolve(root, 'src/stores'),
      '@styles': path.resolve(root, 'src/styles'),
      '@utils': path.resolve(root, 'src/utils'),
      '@views': path.resolve(root, 'src/views'),
      '@moodown/detail-widgets': path.resolve(root, '../packages/detail-widgets/src'),
      '@phosphor-icons/vue': path.resolve(root, 'node_modules/@phosphor-icons/vue/dist/index.mjs'),
    },
    // 勿把整个 `vuetify` 指到目录：会破坏 `vuetify/styles` 等 exports 子路径
    dedupe: ['vue', 'vuetify'],
  },
  server: {
    host: true,
    proxy: {
      '/admin': {
        target: env.VITE_API_PROXY_TARGET || 'http://127.0.0.1:8787',
        changeOrigin: true,
      },
      '/api': {
        target: env.VITE_API_PROXY_TARGET || 'http://127.0.0.1:8787',
        changeOrigin: true,
      },
      // 画布里要显示前台真实封面/头像，这些资源由接口同源提供
      '/uploads': {
        target: env.VITE_API_PROXY_TARGET || 'http://127.0.0.1:8787',
        changeOrigin: true,
      },
    },
    fs: {
      allow: [path.resolve(import.meta.dirname, '..')],
    },
  },
  }
})
