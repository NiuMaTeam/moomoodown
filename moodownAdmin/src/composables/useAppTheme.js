import { useTheme } from 'vuetify'
import { useSettingsStore } from '@/stores/settings'

export function useAppTheme() {
  const vuetifyTheme = useTheme()
  const settings = useSettingsStore()

  watch(
    () => settings.vuetifyThemeName,
    (name) => { vuetifyTheme.global.name.value = name },
    { immediate: true },
  )

  watch(
    () => settings.primaryColor,
    (color) => {
      vuetifyTheme.themes.value.moodownLight.colors.primary = color
      vuetifyTheme.themes.value.moodownDark.colors.primary = color
    },
    { immediate: true },
  )

  return { settings }
}
