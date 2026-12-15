import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'
import { createVuetify } from 'vuetify'
import { aliases, mdi } from 'vuetify/iconsets/mdi'
import { zhHans } from 'vuetify/locale'

const moodownLight = {
  dark: false,
  colors: {
    background: '#fafbfc', surface: '#ffffff', primary: '#5d87ff', secondary: '#071437',
    success: '#17b26a', warning: '#f79009', error: '#f04438', info: '#2e90fa',
  },
}

const moodownDark = {
  dark: true,
  colors: {
    background: '#070707', surface: '#161618', primary: '#7b9cff', secondary: '#f5f5f5',
    success: '#47cd89', warning: '#fdb022', error: '#f97066', info: '#53b1fd',
  },
}

export default createVuetify({
  locale: {
    locale: 'zhHans',
    fallback: 'en',
    messages: { zhHans },
  },
  theme: { defaultTheme: 'moodownLight', themes: { moodownLight, moodownDark } },
  icons: {
    defaultSet: 'mdi',
    aliases,
    sets: { mdi },
  },
  defaults: {
    VBtn: { rounded: 'lg', elevation: 0 },
    VCard: { rounded: 'lg', elevation: 0 },
    VTextField: { color: 'primary', variant: 'outlined', density: 'comfortable' },
    VSelect: { color: 'primary', variant: 'outlined', density: 'comfortable' },
    VTextarea: { color: 'primary', variant: 'outlined', density: 'comfortable' },
    VSwitch: { color: 'primary', density: 'compact', hideDetails: true },
  },
})
