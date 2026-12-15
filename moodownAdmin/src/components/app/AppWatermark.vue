<script setup>
import { useSettingsStore } from '@/stores/settings'

const settings = useSettingsStore()

const watermarkStyle = computed(() => {
  const text = String(settings.watermarkText || 'MOODOWN ADMIN').slice(0, 32)
  const color = settings.isDark ? '#ffffff' : '#172033'
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="260" height="180"><text x="20" y="92" fill="${color}" fill-opacity="${settings.watermarkOpacity}" font-family="Arial,sans-serif" font-size="15" font-weight="600" transform="rotate(-24 130 90)">${text.replace(/[<>&'\"]/g, '')}</text></svg>`
  return { backgroundImage: `url("data:image/svg+xml,${encodeURIComponent(svg)}")` }
})
</script>

<template>
  <div v-if="settings.watermarkEnabled" class="app-watermark" :style="watermarkStyle" aria-hidden="true" />
</template>

<style scoped>
.app-watermark{position:fixed;z-index:1500;inset:0;pointer-events:none;background-repeat:repeat;transition:opacity .2s ease}
</style>
