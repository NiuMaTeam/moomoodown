<script setup>
definePageMeta({ layout: 'user-center' })
import { PhSignIn, PhUserCircle } from '@phosphor-icons/vue'
import { buildStatItems, EMPTY_ASSETS, EMPTY_ORDERS, EMPTY_STATS } from '~/utils/userCenter'

const { user, isLoggedIn, initAuth, updateProfile } = useAuthState()
const { openLogin } = useAuthDialog()
const { openRecharge } = useRechargeDialog()
const { fetchOverview, fetchAssets } = useUserApi()

const stats = ref({ ...EMPTY_STATS })
const orders = ref({ ...EMPTY_ORDERS })
const unreadCount = ref(0)
const assets = ref({ ...EMPTY_ASSETS })
const loading = ref(false)
const loadError = ref('')
const assetTab = ref('purchases')
const selectAssetTab = (key) => {
  assetTab.value = key
  nextTick(() => document.querySelector('.asset-panel')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))
}

const statItems = computed(() => buildStatItems(stats.value))

const loadDashboard = async () => {
  if (!isLoggedIn.value) return
  loading.value = true
  loadError.value = ''
  try {
    const overview = await fetchOverview()
    if (overview?.user) {
      updateProfile(overview.user)
    }
    stats.value = { ...EMPTY_STATS, ...(overview?.stats || {}) }
    orders.value = { ...EMPTY_ORDERS, ...(overview?.orders || {}) }
    unreadCount.value = Number(overview?.unread_notifications || 0)

    const types = ['purchases', 'favorites', 'downloads', 'published', 'comments']
    const results = await Promise.all(
      types.map(type => fetchAssets(type, { page: 1, pageSize: 8 }).catch(() => ({ items: [] })))
    )
    const next = { ...EMPTY_ASSETS }
    types.forEach((type, index) => {
      next[type] = results[index]?.items || []
    })
    assets.value = next
  } catch (error) {
    if (error?.code === 40101 || error?.code === 40301) {
      openLogin()
      return
    }
    loadError.value = error?.message || '加载用户中心失败'
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  initAuth()
  await loadDashboard()
  if (useRoute().query.recharge === '1') openRecharge()
})

watch(isLoggedIn, (loggedIn) => {
  if (loggedIn) loadDashboard()
})

useSeoMeta({
  title: '个人中心 - Moodown',
  description: '管理已购资源、收藏、下载记录和账户信息'
})
</script>

<template>
  <main class="user-page">
    <VContainer>
      <template v-if="isLoggedIn">
        <div v-if="loadError" class="load-error">{{ loadError }}</div>

        <div class="dashboard-layout desktop-dashboard">
          <UserDashboardNav
            :user="user"
            :stats="stats"
            :orders="orders"
            :unread-count="unreadCount"
          />
          <div class="dashboard-main">
            <UserMembershipPanel :user="user" />
            <UserStatsGrid :items="statItems" @select="selectAssetTab" />
            <UserAssetPanel v-model="assetTab" :assets="assets" :loading="loading" />
          </div>
        </div>
        <UserMobileDashboard
          class="mobile-dashboard-view"
          :user="user"
          :stats="stats"
          :orders="orders"
          :unread-count="unreadCount"
        />
      </template>

      <VCard v-else class="login-required" rounded="xl" elevation="0">
        <span class="guest-icon"><PhUserCircle weight="duotone" /></span>
        <h1>登录后进入个人中心</h1>
        <p>查看已购资源、收藏内容、下载记录和会员权益。</p>
        <VBtn color="primary" size="large" @click="openLogin">
          <PhSignIn />立即登录
        </VBtn>
      </VCard>
    </VContainer>
  </main>
</template>

<style scoped lang="scss">
.user-page{padding:26px 0 54px}.dashboard-layout{display:grid;margin-top:16px;grid-template-columns:272px minmax(0,1fr);align-items:start;gap:16px}.dashboard-main{display:grid;gap:14px}.mobile-dashboard-view{display:none}.load-error{margin-top:12px;padding:10px 14px;border-radius:10px;background:#fff0f3;color:#e2556d;font-size:12px}.login-required{display:grid;max-width:600px;min-height:360px;margin:60px auto;padding:45px;place-items:center;align-content:center;border:1px solid #e1e7ef;background:rgba(255,255,255,.92);text-align:center}.guest-icon{display:grid;width:78px;height:78px;place-items:center;border-radius:24px;background:#eaf3ff;color:#3b82f6}.guest-icon svg{width:44px;height:44px}.login-required h1{margin:20px 0 8px;font-size:23px}.login-required p{margin:0 0 24px;color:#818b98;font-size:13px}.login-required :deep(.v-btn__content){gap:7px}@media(max-width:900px){.dashboard-layout{grid-template-columns:1fr}}@media(max-width:700px){.user-page{padding:0 0 34px}.user-page :deep(.v-container){padding:0 10px}.desktop-dashboard{display:none}.mobile-dashboard-view{display:grid;margin-top:10px}.login-required{min-height:320px;margin:25px auto;padding:28px}}
.dashboard-layout{grid-template-columns:1fr!important}.dashboard-layout :deep(.dashboard-nav),.mobile-dashboard-view{display:none!important}.user-page{padding:0}
</style>
