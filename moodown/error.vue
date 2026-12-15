<script setup>
import { PhArrowLeft, PhHouse, PhMagnifyingGlass, PhWarningCircle } from '@phosphor-icons/vue'
import { useAuthState } from '~/composables/useAuthState'
import { useSiteState } from '~/composables/useSiteState'
import { useThemeMode } from '~/composables/useThemeMode'

const props = defineProps({
  error: {
    type: Object,
    required: true
  }
})

const { vuetifyTheme } = useThemeMode()
const { ensureSite, site } = useSiteState()
const { initAuth } = useAuthState()

await ensureSite()
onMounted(initAuth)
onMounted(() => window.scrollTo({ top: 0, left: 0, behavior: 'auto' }))

const statusCode = computed(() => Number(props.error?.statusCode || 500))
const isNotFound = computed(() => statusCode.value === 404)
const isForbidden = computed(() => statusCode.value === 401 || statusCode.value === 403)

const title = computed(() => {
  if (isNotFound.value) return '找不到这个页面'
  if (isForbidden.value) return '暂时无法访问'
  return '服务开小差了'
})

const description = computed(() => {
  if (props.error?.statusMessage && ![404, 500].includes(statusCode.value)) {
    return props.error.statusMessage
  }
  if (isNotFound.value) {
    return '链接可能写错了，或者内容已经下架。你可以返回首页继续浏览，或从顶部导航进入其他分类。'
  }
  if (isForbidden.value) {
    return props.error?.statusMessage || '当前账号没有访问权限，登录或开通会员后再试试。'
  }
  return props.error?.statusMessage || props.error?.message || '请稍后再试，或先回到首页看看别的内容。'
})

useSeoMeta({
  title: () => `${statusCode.value} ${title.value} - ${site.value?.name || 'Moodown'}`,
  description: () => description.value
})

const goHome = () => clearError({ redirect: '/' })

const retry = () => {
  clearError({ redirect: useRoute().fullPath })
}

const goBack = () => {
  if (!import.meta.client) {
    clearError({ redirect: '/' })
    return
  }
  const currentPath = `${window.location.pathname}${window.location.search}${window.location.hash}`
  const historyBack = String(window.history.state?.back || '')
  const sameOriginReferrer = (() => {
    try {
      const url = new URL(document.referrer)
      return url.origin === window.location.origin
        ? `${url.pathname}${url.search}${url.hash}`
        : ''
    } catch {
      return ''
    }
  })()
  const target = [historyBack, sameOriginReferrer]
    .find(path => path && path !== currentPath) || '/'

  sessionStorage.setItem('moodown-scroll-top-on-next-route', '1')
  clearError({ redirect: target })
}
</script>

<template>
  <VApp :theme="vuetifyTheme">
    <div class="site-shell">
      <AppHeader />
      <main class="error-main">
        <VContainer>
          <section class="error-panel" :data-code="statusCode">
            <div class="error-copy">
              <p class="eyebrow">
                <PhWarningCircle weight="duotone" />
                {{ statusCode }} · {{ isNotFound ? 'Not Found' : (isForbidden ? 'Forbidden' : 'Server Error') }}
              </p>
              <h1>{{ title }}</h1>
              <p class="desc">{{ description }}</p>
              <div class="actions">
                <VBtn color="primary" @click="goHome">
                  <PhHouse :size="18" weight="bold" />
                  返回首页
                </VBtn>
                <VBtn variant="tonal" @click="retry">
                  <PhMagnifyingGlass :size="18" weight="bold" />
                  再试一次
                </VBtn>
                <VBtn variant="text" @click="goBack">
                  <PhArrowLeft :size="18" weight="bold" />
                  返回上页
                </VBtn>
              </div>
            </div>

            <div class="error-visual" aria-hidden="true">
              <strong>{{ statusCode }}</strong>
              <span>{{ isNotFound ? '页面走丢了' : '先休息一下' }}</span>
            </div>
          </section>
        </VContainer>
      </main>
      <AppFooter />
      <AuthDialog />
      <ThemeBurst />
    </div>
  </VApp>
</template>

<style scoped>
.error-main {
  min-height: calc(100vh - 72px);
  padding: 28px 0 64px;
  background: rgb(var(--v-theme-background));
  color: rgb(var(--v-theme-on-background));
}

.error-panel {
  display: grid;
  min-height: min(62vh, 560px);
  padding: 36px 40px;
  grid-template-columns: minmax(0, 1.2fr) minmax(220px, 0.8fr);
  align-items: center;
  gap: 28px;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.1);
  border-radius: 22px;
  background:
    radial-gradient(circle at 88% 18%, rgba(59, 130, 246, 0.12), transparent 28%),
    radial-gradient(circle at 12% 88%, rgba(14, 165, 233, 0.08), transparent 26%),
    rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.1);
}

.eyebrow {
  display: inline-flex;
  margin: 0 0 12px;
  align-items: center;
  gap: 6px;
  color: rgb(var(--v-theme-primary));
  font-size: 12px;
  font-weight: 700;
}

.eyebrow svg {
  width: 18px;
  height: 18px;
}

h1 {
  margin: 0;
  font-size: clamp(28px, 4vw, 40px);
  letter-spacing: -0.03em;
  line-height: 1.2;
}

.desc {
  max-width: 46ch;
  margin: 14px 0 0;
  color: rgba(var(--v-theme-on-surface), 0.66);
  font-size: 15px;
  line-height: 1.8;
}

.actions {
  display: flex;
  margin-top: 28px;
  flex-wrap: wrap;
  gap: 10px;
}

.actions :deep(.v-btn) {
  gap: 6px;
}

.error-visual {
  display: grid;
  min-height: 220px;
  padding: 24px;
  place-items: center;
  align-content: center;
  gap: 6px;
  border-radius: 18px;
  border: 1px solid rgba(var(--v-theme-primary), 0.12);
  background: linear-gradient(145deg, rgba(var(--v-theme-primary), 0.14), rgba(var(--v-theme-primary), 0.045));
  color: rgb(var(--v-theme-primary));
  text-align: center;
}

.error-visual strong {
  font-size: clamp(72px, 10vw, 108px);
  font-weight: 850;
  letter-spacing: -0.06em;
  line-height: 0.9;
}

.error-visual span {
  color: rgba(var(--v-theme-on-surface), 0.62);
  font-size: 14px;
}

.error-panel[data-code="500"] .error-visual,
.error-panel[data-code="502"] .error-visual,
.error-panel[data-code="503"] .error-visual {
  background: linear-gradient(145deg, rgba(239, 90, 72, 0.12), rgba(237, 108, 2, 0.06));
  color: #ef5a48;
}

@media (max-width: 800px) {
  .error-panel {
    min-height: 0;
    padding: 24px 18px;
    grid-template-columns: 1fr;
  }

  .error-visual {
    min-height: 140px;
    order: -1;
  }

  .error-visual strong {
    font-size: 64px;
  }

  .actions {
    width: 100%;
  }

  .actions :deep(.v-btn) {
    flex: 1;
  }
}
</style>
