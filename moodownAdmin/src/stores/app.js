import { defineStore } from 'pinia'
import AppConfig from '@/config/app'

export const useAppStore = defineStore('app', () => {
  const appName = computed(() => AppConfig.systemInfo.name)
  const appDescription = computed(() => AppConfig.systemInfo.description)

  return { appName, appDescription }
})
