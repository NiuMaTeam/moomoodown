import { defineStore } from 'pinia'
import { usePreferredDark } from '@vueuse/core'
import AppConfig from '@/config/app'
import { SystemTheme, TableDensity } from '@/enums/app'

export const useSettingsStore = defineStore('settings', () => {
  const prefersDark = usePreferredDark()
  const themeMode = ref(AppConfig.theme.defaultMode)
  const primaryColor = ref(AppConfig.theme.primary)
  const sidebarCollapsed = ref(false)
  const sidebarDark = ref(false)
  const layoutMode = ref('vertical')
  const tabStyle = ref('tab-default')
  const settingsDrawer = ref(false)
  const showBreadcrumbs = ref(AppConfig.layout.showBreadcrumbs)
  const showTabs = ref(AppConfig.layout.showTabs)
  const containerWidth = ref(AppConfig.layout.containerWidth)
  const menuWidth = ref(AppConfig.layout.menuWidth)
  const tableDensity = ref(TableDensity.DEFAULT)
  const watermarkEnabled = ref(false)
  const watermarkText = ref('MOODOWN ADMIN')
  const watermarkOpacity = ref(0.055)

  const isDark = computed(() => {
    if (themeMode.value === SystemTheme.SYSTEM) return prefersDark.value
    return themeMode.value === SystemTheme.DARK
  })

  const vuetifyThemeName = computed(() => (
    isDark.value ? AppConfig.theme.darkName : AppConfig.theme.lightName
  ))

  function setThemeMode(mode) {
    if (!Object.values(SystemTheme).includes(mode)) return
    themeMode.value = mode
  }

  function toggleTheme() {
    themeMode.value = isDark.value ? SystemTheme.LIGHT : SystemTheme.DARK
  }

  function setPrimaryColor(color) {
    primaryColor.value = color
  }

  function toggleSidebar() {
    sidebarCollapsed.value = !sidebarCollapsed.value
  }

  function toggleSettingsDrawer(force) {
    settingsDrawer.value = typeof force === 'boolean' ? force : !settingsDrawer.value
  }

  function setTableDensity(density) {
    if (!Object.values(TableDensity).includes(density)) return
    tableDensity.value = density
  }

  function resetSettings() {
    themeMode.value = AppConfig.theme.defaultMode
    primaryColor.value = AppConfig.theme.primary
    sidebarCollapsed.value = false
    sidebarDark.value = false
    layoutMode.value = 'vertical'
    tabStyle.value = 'tab-default'
    showBreadcrumbs.value = AppConfig.layout.showBreadcrumbs
    showTabs.value = AppConfig.layout.showTabs
    containerWidth.value = AppConfig.layout.containerWidth
    menuWidth.value = AppConfig.layout.menuWidth
    tableDensity.value = TableDensity.DEFAULT
    watermarkEnabled.value = false
    watermarkText.value = 'MOODOWN ADMIN'
    watermarkOpacity.value = 0.055
  }

  return {
    themeMode,
    primaryColor,
    sidebarCollapsed,
    sidebarDark,
    layoutMode,
    tabStyle,
    settingsDrawer,
    showBreadcrumbs,
    showTabs,
    containerWidth,
    menuWidth,
    tableDensity,
    watermarkEnabled,
    watermarkText,
    watermarkOpacity,
    isDark,
    vuetifyThemeName,
    setThemeMode,
    toggleTheme,
    setPrimaryColor,
    toggleSidebar,
    toggleSettingsDrawer,
    setTableDensity,
    resetSettings,
  }
}, {
  persist: {
    key: 'moodown_admin_settings',
    pick: [
      'themeMode',
      'primaryColor',
      'sidebarCollapsed',
      'sidebarDark',
      'layoutMode',
      'tabStyle',
      'showBreadcrumbs',
      'showTabs',
      'containerWidth',
      'menuWidth',
      'tableDensity',
      'watermarkEnabled',
      'watermarkText',
      'watermarkOpacity',
    ],
  },
})
