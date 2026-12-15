<script setup>
import { mapResourceCard } from '~/utils/apiMappers'

const route = useRoute()
const { fetchPublicProfile, toggleFollow } = useUserApi()
const { isLoggedIn, initAuth } = useAuthState()
const { openLogin } = useAuthDialog()
const { toastSuccess, toastError } = useAppToast()
const page = ref(1)
const followLoading = ref(false)
const clientReady = ref(false)
const pageSize = 12
const { data, pending, error, refresh } = await useAsyncData(
  () => `public-user-${route.params.id}-${page.value}`,
  () => fetchPublicProfile(route.params.id, { page: page.value, pageSize }),
  { watch: [page] }
)
const profile = computed(() => data.value?.user || null)
const resources = computed(() => (data.value?.items || []).map(mapResourceCard).filter(Boolean))
const pages = computed(() => Number(data.value?.pagination?.total_pages || 1))
const handleFollow = async () => {
  if (!isLoggedIn.value) return openLogin({ redirect: route.fullPath })
  if (!profile.value || followLoading.value) return
  followLoading.value = true
  try {
    const result = await toggleFollow(profile.value.id)
    profile.value.is_following = Boolean(result?.is_following)
    profile.value.follower_count = Number(result?.follower_count || 0)
    toastSuccess(profile.value.is_following ? '关注成功' : '已取消关注')
  } catch (err) {
    toastError(err?.message || '操作失败，请稍后重试')
  } finally {
    followLoading.value = false
  }
}
onMounted(async () => {
  initAuth()
  if (isLoggedIn.value) await refresh()
  clientReady.value = true
})
watch(isLoggedIn, async (loggedIn, previous) => {
  if (clientReady.value && loggedIn !== previous) await refresh()
})
useHead(() => ({ title: profile.value ? `${profile.value.name}的个人主页` : '个人主页' }))
</script>

<template>
  <main class="public-profile page-container">
    <VCard v-if="profile" class="profile-card" rounded="xl" elevation="0">
      <div class="profile-banner" :style="profile.profile_banner_url ? {backgroundImage:`url(${profile.profile_banner_url})`} : {}" />
      <div class="profile-main">
        <UserAvatarBadge :user="profile" :avatar="profile.avatar_url" :name="profile.name" :size="86" :show-vip="false" />
        <div class="profile-copy"><UserIdentityLine :user="profile" :name="profile.name" :link="false" name-tag="h1" size="lg"/><p>{{profile.bio||'这位用户还没有填写个人简介。'}}</p><div><span>{{profile.resource_count}} 个作品</span><span>{{profile.follower_count}} 位关注者</span><span v-if="profile.level_name">{{profile.level_name}}</span></div></div>
        <VBtn v-if="!profile.is_self" class="follow-btn" :loading="followLoading" :variant="profile.is_following ? 'tonal' : 'flat'" color="primary" rounded="lg" @click="handleFollow">{{ profile.is_following ? '已关注' : '关注' }}</VBtn>
      </div>
    </VCard>
    <section v-if="profile" class="works"><header><div><h2>发布的作品</h2><p>仅展示已公开发布的内容</p></div><strong>{{data?.pagination?.total||0}}</strong></header><div v-if="pending" class="loading"><VProgressCircular indeterminate color="primary"/></div><div v-else-if="resources.length" class="resource-grid"><ResourceCard v-for="item in resources" :key="item.id" :resource="item" :detail-to="item.detailTo" publisher-mode="avatar"/></div><VEmptyState v-else title="暂无公开作品" text="该用户暂时没有发布公开内容" icon="mdi-package-variant"/><VPagination v-if="pages>1" v-model="page" :length="pages" density="comfortable"/></section>
    <VEmptyState v-else-if="error" title="用户不存在" text="该用户不存在或已停止公开展示" icon="mdi-account-off-outline"/>
  </main>
</template>

<style scoped>
.public-profile{padding-top:28px;padding-bottom:40px}.profile-card{overflow:hidden;border:1px solid rgba(var(--v-theme-on-surface),.1);background:rgb(var(--v-theme-surface))}.profile-banner{height:220px;background:linear-gradient(135deg,rgba(var(--v-theme-primary),.26),rgba(var(--v-theme-secondary),.1)),url('/images/site-background.png') center/cover}.profile-main{display:flex;min-height:118px;padding:18px 26px 20px;align-items:center;gap:18px}.profile-main :deep(.user-avatar-badge){margin-top:-76px;border:5px solid rgb(var(--v-theme-surface));box-shadow:0 8px 24px rgba(15,23,42,.18)}.profile-copy{display:grid;min-width:0;gap:7px}.profile-copy p{margin:0;color:rgba(var(--v-theme-on-surface),.58);font-size:12px}.profile-copy>div{display:flex;gap:16px;color:rgba(var(--v-theme-on-surface),.55);font-size:11px}.works{margin-top:18px;padding:22px;border:1px solid rgba(var(--v-theme-on-surface),.09);border-radius:16px;background:rgb(var(--v-theme-surface))}.works>header{display:flex;margin-bottom:18px;align-items:center;justify-content:space-between}.works h2{margin:0;font-size:18px}.works header p{margin:4px 0 0;color:rgba(var(--v-theme-on-surface),.5);font-size:11px}.works header>strong{color:rgb(var(--v-theme-primary));font-size:20px}.resource-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.works>.v-pagination{margin-top:22px}.loading{display:grid;min-height:240px;place-items:center}@media(max-width:1000px){.resource-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:700px){.public-profile{padding-top:0}.profile-banner{height:150px}.profile-main{align-items:flex-start;flex-direction:column}.profile-copy{margin-top:-8px}.resource-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.works{padding:14px;border-radius:0}.profile-card{border-radius:0!important}.profile-main :deep(.user-avatar-badge){margin-top:-62px}}
.public-profile{width:min(1160px,calc(100% - 32px));margin:0 auto}.profile-banner{height:190px}.profile-main{min-height:110px;padding:16px 28px 20px}.works{padding:20px}.resource-grid{grid-template-columns:repeat(3,minmax(0,1fr));align-items:stretch;gap:16px}.resource-grid :deep(.resource-card){height:100%}@media(max-width:1000px){.public-profile{width:min(920px,calc(100% - 24px))}.resource-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.public-profile{width:100%}.works{padding:14px}.resource-grid{gap:10px}}
.follow-btn{margin-left:auto;min-width:88px}.profile-copy :deep(h1){font-size:22px}@media(max-width:700px){.follow-btn{position:absolute;right:18px;margin-top:4px}.profile-main{position:relative}}
</style>
