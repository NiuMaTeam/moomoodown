import { defineStore } from 'pinia'
import { useSettingsStore } from '@/stores/settings'

export const useThemeStore = defineStore('theme', () => {
  const settings = useSettingsStore()
  const theme = computed(() => (settings.isDark ? 'dark' : 'light'))

  function toggleTheme() {
    settings.toggleTheme()
  }

  return { theme, toggleTheme }
})
