<script setup>
import { useTheme } from 'vuetify'
import { PhMoon, PhSparkle, PhSun } from '@phosphor-icons/vue'
import { useSettingsStore } from '@stores/settings'

const theme = useTheme()
const settings = useSettingsStore()

watch(
  () => settings.theme,
  (value) => { theme.global.name.value = value },
  { immediate: true },
)

function toggleTheme() {
  settings.toggleTheme()
}
</script>

<template>
  <VMain>
    <VContainer class="demo-page">
      <VCard class="demo-card" border>
        <div class="demo-icon">
          <PhSparkle weight="duotone" />
        </div>
        <h1>MOODOWN Admin</h1>
        <p>Vuetify、Pinia 持久化和 Vue Router 已配置完成。</p>
        <div class="demo-actions">
          <VBtn color="primary" size="large" prepend-icon="">
            Vuetify 按钮
          </VBtn>
          <VBtn variant="tonal" size="large" @click="toggleTheme">
            <PhSun v-if="settings.theme === 'moodownDark'" />
            <PhMoon v-else />
            切换主题
          </VBtn>
        </div>
      </VCard>
    </VContainer>
  </VMain>
</template>

<style scoped>
.demo-page { display: grid; min-height: 100vh; place-items: center; }
.demo-card { width: min(560px, 100%); padding: 42px; text-align: center; }
.demo-icon { display: grid; width: 56px; height: 56px; margin: 0 auto 18px; place-items: center; border-radius: 16px; background: rgba(var(--v-theme-primary), .12); color: rgb(var(--v-theme-primary)); }
.demo-icon svg { width: 30px; height: 30px; }
h1 { margin: 0; font-size: 28px; }
p { margin: 10px 0 26px; color: rgba(var(--v-theme-on-surface), .65); }
.demo-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 12px; }
.demo-actions svg { width: 18px; height: 18px; margin-right: 7px; }
</style>
