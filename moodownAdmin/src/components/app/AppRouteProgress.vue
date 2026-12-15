<script setup>
const router = useRouter()
const visible = ref(false)
const progress = ref(0)
let progressTimer
let finishTimer

function startProgress() {
  clearInterval(progressTimer)
  clearTimeout(finishTimer)
  progress.value = 12
  visible.value = true
  progressTimer = window.setInterval(() => {
    progress.value = Math.min(88, progress.value + Math.max(1, (90 - progress.value) * 0.08))
  }, 120)
}

function finishProgress() {
  clearInterval(progressTimer)
  progress.value = 100
  finishTimer = window.setTimeout(() => {
    visible.value = false
    progress.value = 0
  }, 220)
}

const removeBeforeHook = router.beforeEach(() => startProgress())
const removeAfterHook = router.afterEach(() => finishProgress())
const removeErrorHook = router.onError(() => finishProgress())

onBeforeUnmount(() => {
  clearInterval(progressTimer)
  clearTimeout(finishTimer)
  removeBeforeHook()
  removeAfterHook()
  removeErrorHook()
})
</script>

<template>
  <Transition name="route-progress-fade">
    <VProgressLinear
      v-if="visible"
      class="app-route-progress"
      :model-value="progress"
      color="primary"
      height="3"
      rounded
    />
  </Transition>
</template>

<style scoped>
.app-route-progress{position:fixed!important;z-index:10000;top:0;right:0;left:0;pointer-events:none}.route-progress-fade-enter-active,.route-progress-fade-leave-active{transition:opacity .18s ease}.route-progress-fade-enter-from,.route-progress-fade-leave-to{opacity:0}
</style>
