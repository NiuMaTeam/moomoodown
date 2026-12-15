<script setup>
import { PhArrowRight, PhBellRinging, PhX } from '@phosphor-icons/vue'

const { fetchActiveNotices } = useNoticeApi()
const open = ref(false)
const notice = ref(null)
let timer

const versionKey = item => `${item.id}:${item.updated_at || ''}`
const sessionKey = item => `moodown-notice-session:${versionKey(item)}`
const snoozeKey = item => `moodown-notice-snooze:${versionKey(item)}`
const canShow = item => item.is_forced
  || (!sessionStorage.getItem(sessionKey(item))
    && Number(localStorage.getItem(snoozeKey(item)) || 0) <= Date.now())

function close() {
  // 强制公告只对当前这次展示关闭，刷新页面后必须再次弹出。
  if (notice.value && !notice.value.is_forced) sessionStorage.setItem(sessionKey(notice.value), '1')
  open.value = false
}

function snooze() {
  if (!notice.value || notice.value.is_forced || !notice.value.allow_snooze) return
  const days = Math.max(1, Number(notice.value.snooze_days || 7))
  localStorage.setItem(snoozeKey(notice.value), String(Date.now() + days * 86400000))
  close()
}

function action() {
  const url = String(notice.value?.button_url || '').trim()
  close()
  if (!url) return
  if (/^https?:\/\//i.test(url)) window.open(url, '_blank', 'noopener')
  else navigateTo(url)
}

onMounted(async () => {
  try {
    const rows = await fetchActiveNotices()
    notice.value = (Array.isArray(rows) ? rows : []).find(canShow) || null
    if (notice.value) timer = window.setTimeout(() => { open.value = true }, 650)
  } catch { /* 公告失败不能影响页面 */ }
})
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <VDialog v-model="open" width="500" :persistent="Boolean(notice?.is_forced)">
    <VCard v-if="notice" class="notice-dialog" elevation="18">
      <header>
        <VBtn v-if="!notice.is_forced" class="close-btn" icon variant="text" size="small" aria-label="关闭公告" @click="close"><PhX /></VBtn>
        <PhBellRinging class="hero-icon" weight="duotone" />
        <h2>{{ notice.title }}</h2>
      </header>
      <VImg v-if="notice.image_url" :src="notice.image_url" class="notice-image" height="190" cover />
      <div class="notice-content" v-html="notice.content" />
      <footer>
        <VBtn v-if="notice.allow_snooze && !notice.is_forced" variant="text" @click="snooze">{{ notice.snooze_days || 7 }} 天内不再提示</VBtn>
        <VBtn color="primary" @click="notice.button_url ? action() : close()">
          {{ notice.button_text || '我已阅读' }}<PhArrowRight v-if="notice.button_url" />
        </VBtn>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped lang="scss">
.notice-dialog{overflow:hidden;border:1px solid rgba(var(--v-theme-primary),.12);border-radius:22px!important;background:rgb(var(--v-theme-surface))}
.notice-dialog header{position:relative;display:grid;min-height:140px;padding:20px;place-items:center;align-content:center;overflow:hidden;background:radial-gradient(circle at 10% 0,rgba(255,255,255,.32) 0 64px,transparent 65px),radial-gradient(circle at 95% 5%,rgba(255,255,255,.3) 0 74px,transparent 75px),#dceeff;background-size:115% 115%,120% 120%,auto;color:#3195f5;animation:notice-bg-float 7s ease-in-out infinite alternate}
.notice-dialog header>*{position:relative;z-index:1}.hero-icon{width:38px;height:38px}
.notice-dialog h2{max-width:390px;margin:5px 0 0;color:#3195f5;font-size:18px;line-height:1.35;text-align:center}
.close-btn{position:absolute!important;top:8px;right:8px}.close-btn svg{width:18px;height:18px;transition:transform .25s ease}.close-btn:hover svg{transform:rotate(90deg)}
.notice-image{margin:18px 22px 0;border-radius:14px}.notice-content{max-height:380px;padding:22px 26px 6px;color:rgba(var(--v-theme-on-surface),.72);font-size:13px;line-height:1.9;overflow:auto}.notice-content :deep(p){margin:0 0 10px}.notice-content :deep(img){max-width:100%;height:auto;border-radius:10px}.notice-content :deep(a){color:rgb(var(--v-theme-primary))}
.notice-dialog footer{display:flex;padding:18px 22px 22px;justify-content:flex-end;gap:8px}.notice-dialog footer :deep(.v-btn__content){gap:6px}
@keyframes notice-bg-float{from{background-position:-5px -4px,calc(100% + 8px) -6px,0 0}to{background-position:18px 10px,calc(100% - 16px) 12px,0 0}}
@media(max-width:600px){.notice-dialog{border-radius:18px!important}.notice-dialog header{min-height:126px}.notice-dialog h2{font-size:17px}.notice-content{padding:19px 20px 5px}.notice-image{height:150px!important;margin:15px 16px 0}.notice-dialog footer{padding:15px 16px 18px;flex-wrap:wrap}}
@media(prefers-reduced-motion:reduce){.notice-dialog header{animation:none}}
:global(html.moodown-dark .notice-dialog),
:global(.v-theme--moodownDark .notice-dialog){border-color:rgba(96,165,250,.24)!important}
:global(html.moodown-dark .notice-dialog header),
:global(.v-theme--moodownDark .notice-dialog header){background:radial-gradient(circle at 10% 0,rgba(96,165,250,.13) 0 64px,transparent 65px),radial-gradient(circle at 95% 5%,rgba(56,189,248,.11) 0 74px,transparent 75px),linear-gradient(135deg,#17283d,#132131 58%,#182637)!important;color:#78b9ff}
:global(html.moodown-dark .notice-dialog header h2),
:global(.v-theme--moodownDark .notice-dialog header h2){color:#eef7ff!important;text-shadow:0 1px 12px rgba(96,165,250,.2)}
:global(html.moodown-dark .notice-dialog .hero-icon),
:global(.v-theme--moodownDark .notice-dialog .hero-icon){color:#69b4ff!important}
:global(html.moodown-dark .notice-dialog .close-btn),
:global(.v-theme--moodownDark .notice-dialog .close-btn){color:#a9c9e9!important}
:global(html.moodown-dark .notice-dialog .close-btn:hover),
:global(.v-theme--moodownDark .notice-dialog .close-btn:hover){background:rgba(96,165,250,.12);color:#fff!important}
</style>
