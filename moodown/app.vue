<script setup>
const nuxtApp = useNuxtApp()
const { vuetifyTheme, transition: themeTransition } = useThemeMode()
const isHydrated = ref(false)
const isLoading = ref(false)
const isInitialLoading = ref(true)
let hideTimer
let showTimer
let initialHideTimer
let scrollHideTimer

const showLoader = () => {
  if (themeTransition.value.active) return
  clearTimeout(showTimer)
  clearTimeout(hideTimer)
  showTimer = window.setTimeout(() => {
    if (!themeTransition.value.active) isLoading.value = true
  }, 200)
}

const hideLoader = () => {
  clearTimeout(showTimer)
  clearTimeout(hideTimer)
  hideTimer = setTimeout(() => { isLoading.value = false }, 120)
}

const onWindowScroll = () => {
  document.documentElement.classList.add('is-scrolling')
  clearTimeout(scrollHideTimer)
  scrollHideTimer = window.setTimeout(() => {
    document.documentElement.classList.remove('is-scrolling')
  }, 900)
}

if (import.meta.client) {
  nuxtApp.hook('page:start', showLoader)
  nuxtApp.hook('page:finish', hideLoader)
  nuxtApp.hook('page:loading:end', hideLoader)
  nuxtApp.hook('app:error', hideLoader)
  nuxtApp.hook('vue:error', hideLoader)
}

watch(isLoading, (loading) => {
  if (import.meta.client) document.documentElement.classList.toggle('is-page-loading', loading)
}, { immediate: true })

onMounted(() => {
  isHydrated.value = true
  initialHideTimer = window.setTimeout(() => {
    isInitialLoading.value = false
    document.documentElement.classList.remove('moodown-booting')
  }, 220)
  hideLoader()
  window.addEventListener('scroll', onWindowScroll, { passive: true })
})

onBeforeUnmount(() => {
  clearTimeout(hideTimer)
  clearTimeout(showTimer)
  clearTimeout(initialHideTimer)
  clearTimeout(scrollHideTimer)
  if (import.meta.client) {
    window.removeEventListener('scroll', onWindowScroll)
    document.documentElement.classList.remove('is-page-loading', 'is-scrolling')
  }
})
</script>

<template>
  <VApp :theme="vuetifyTheme">
    <Transition name="global-loader">
      <GlobalLoader v-if="isInitialLoading" />
    </Transition>
    <Transition name="route-loading">
      <div v-if="isLoading && isHydrated && !isInitialLoading && !themeTransition.active" class="route-loading" aria-label="页面加载中">
        <div class="route-loading-spinner" />
      </div>
    </Transition>
    <NuxtLayout><NuxtPage /></NuxtLayout>
    <LazyGlobalNoticeDialog v-if="isHydrated" />
  </VApp>
</template>

<style>
.global-loader-leave-active,.route-loading-enter-active,.route-loading-leave-active{transition:opacity 180ms ease}
.global-loader-leave-to,.route-loading-enter-from,.route-loading-leave-to{opacity:0}
.route-loading{position:fixed;z-index:10;top:calc(50% + 36px);left:50%;display:grid;width:58px;height:58px;transform:translate(-50%,-50%);place-items:center;border:1px solid rgba(var(--v-theme-on-background),.08);border-radius:16px;background:rgba(var(--v-theme-background),.88);box-shadow:0 10px 28px rgba(0,0,0,.12);backdrop-filter:blur(8px);pointer-events:none}
.route-loading-spinner{width:30px;height:30px;border:3px solid rgba(var(--v-theme-on-background),.14);border-top-color:rgb(var(--v-theme-primary));border-radius:50%;animation:route-spinner .72s linear infinite}
@keyframes route-spinner{to{transform:rotate(360deg)}}
@media(max-width:700px){.route-loading{top:calc(50% + 30px)}}
@media(prefers-reduced-motion:reduce){.route-loading-spinner{animation-duration:1.5s}}
</style>
