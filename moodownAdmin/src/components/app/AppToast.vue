<script setup>
import { storeToRefs } from 'pinia'
import { useNotificationStore } from '@/stores/notification'

const notification = useNotificationStore()
const { id, visible, message, type, timeout } = storeToRefs(notification)
const progress = ref(100)
let progressTimer

const icon = computed(() => ({
  success: 'mdi-check-circle-outline',
  error: 'mdi-alert-circle-outline',
  warning: 'mdi-alert-outline',
  info: 'mdi-information-outline',
}[type.value]))

function startProgress() {
  clearInterval(progressTimer)
  progress.value = 100
  const interval = 30
  const step = 100 / (timeout.value / interval)
  progressTimer = window.setInterval(() => {
    progress.value = Math.max(0, progress.value - step)
    if (progress.value === 0) {
      clearInterval(progressTimer)
      notification.close()
    }
  }, interval)
}

watch(id, startProgress)
watch(visible, value => { if (!value) clearInterval(progressTimer) })
onBeforeUnmount(() => clearInterval(progressTimer))
</script>

<template>
  <VSnackbar
    v-model="visible"
    location="top"
    :color="type"
    variant="flat"
    transition="slide-y-transition"
    :timeout="-1"
    class="app-toast"
  >
    <div class="app-toast__content">
      <VIcon :icon="icon" size="20" />
      <span>{{ message }}</span>
    </div>
    <VProgressLinear class="app-toast__progress" :model-value="progress" color="white" height="3" />
    <template #actions>
      <VBtn icon="mdi-close" variant="text" size="small" @click="notification.close()" />
    </template>
  </VSnackbar>
</template>

<style scoped>
.app-toast__content{display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500}.app-toast :deep(.v-snackbar__wrapper){min-width:340px;overflow:hidden;border-radius:9px;box-shadow:0 12px 36px rgba(15,23,42,.18)}.app-toast :deep(.v-snackbar__content){position:relative;padding-bottom:16px}.app-toast__progress{position:absolute!important;right:0;bottom:0;left:0;opacity:.72}.app-toast__progress :deep(.v-progress-linear__background){opacity:.2}
</style>
