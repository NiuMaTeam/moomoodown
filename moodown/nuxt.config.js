import { fileURLToPath } from 'node:url'
import { zhHans } from 'vuetify/locale'

const apiUpstream = process.env.NUXT_API_BASE || 'http://127.0.0.1:8787'

export default defineNuxtConfig({
  // Nuxt 4 defaults application source files to app/. Keep the existing
  // production-tested directory layout during the framework upgrade; the
  // physical app/ migration can then be handled independently.
  srcDir: '.',

  compatibilityDate: '2026-07-30',

  runtimeConfig: {
    apiUpstream,
    public: { apiBase: '/api' }
  },

  // 关闭 appManifest，避免开发态竞态报错：
  // Failed to resolve import "#app-manifest"（尤其启用了 routeRules 时）
  experimental: {
    appManifest: false
  },

  routeRules: {
    '/api/**': { proxy: `${apiUpstream}/api/**` }
  },

  alias: {
    '@moodown/detail-widgets': fileURLToPath(new URL('../packages/detail-widgets/src', import.meta.url))
  },

  components: [
    {
      path: '~/components',
      pathPrefix: false
    }
  ],

  // 开发态可按需开；默认关能明显缩短冷启动
  devtools: {
    enabled: process.env.NUXT_DEVTOOLS === '1'
  },

  modules: [
    'vuetify-nuxt-module'
  ],

  css: [
    '@mdi/font/css/materialdesignicons.css',
    '~/assets/styles/main.scss'
  ],

  vuetify: {
    moduleOptions: {
      styles: true,
      // Nuxt 4.5 ships its own useLayout composable. Prefix Vuetify's
      // composables to prevent its auto-import from shadowing Nuxt's API.
      prefixComposables: true
    },

    vuetifyOptions: {
      locale: {
        locale: 'zhHans',
        fallback: 'zhHans',
        messages: { zhHans }
      },
      theme: {
        defaultTheme: 'moodownLight',
        themes: {
          moodownLight: {
            dark: false,
            colors: {
              background: '#f6f7fb',
              surface: '#ffffff',
              'surface-bright': '#ffffff',
              'surface-light': '#f4f7fb',
              'surface-variant': '#e9eef5',
              'on-surface': '#202733',
              'on-surface-variant': '#5f6b7a',
              'on-background': '#202733',
              primary: '#3b82f6',
              secondary: '#64748b',
              accent: '#0ea5e9',
              error: '#b3261e',
              info: '#1976d2',
              success: '#2e7d32',
              warning: '#ed6c02'
            }
          },
          moodownDark: {
            dark: true,
            colors: {
              background: '#0d1118',
              surface: '#151b24',
              'surface-bright': '#263140',
              'surface-light': '#1b2430',
              'surface-variant': '#27313f',
              'on-surface': '#e8edf4',
              'on-surface-variant': '#a4afbd',
              'on-background': '#e8edf4',
              primary: '#60a5fa',
              secondary: '#94a3b8',
              accent: '#38bdf8',
              error: '#ef6a62',
              info: '#60a5fa',
              success: '#4ade80',
              warning: '#fbbf24'
            }
          }
        }
      },

      defaults: {
        VBtn: {
          rounded: 'lg',
          elevation: 0
        },
        VCard: {
          rounded: 'xl',
          elevation: 0
        },
        VTextField: {
          variant: 'outlined',
          density: 'comfortable',
          rounded: 'lg'
        }
      }
    }
  },

  app: {
    head: {
      htmlAttrs: {
        lang: 'zh-CN'
      },
      script: [
        {
          key: 'moodown-theme-init',
          innerHTML: `(function(){document.documentElement.classList.add('moodown-booting');try{var t=localStorage.getItem('moodown-theme');var d=t==='dark'||(t!=='light'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.classList.toggle('moodown-dark',d);document.documentElement.style.colorScheme=d?'dark':'light'}catch(e){}})()`
        }
      ],
      style: [
        {
          key: 'moodown-boot-loader-critical',
          innerHTML: `html.moodown-booting,html.moodown-booting body{overflow:hidden}html.moodown-booting .global-loader{position:fixed!important;z-index:9999!important;inset:0!important;display:grid!important;place-items:center!important;background:#f6f7fb}html.moodown-dark.moodown-booting .global-loader{background:#0d1118}`
        }
      ],
      meta: [
        {
          name: 'viewport',
          content: 'width=device-width, initial-scale=1, viewport-fit=cover'
        }
      ]
    }
  }
})
