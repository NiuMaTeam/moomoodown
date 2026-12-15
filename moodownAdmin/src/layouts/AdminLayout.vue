<script setup>
import { useDisplay } from 'vuetify'
import AppConfig from '@/config/app'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import AdminHeader from './components/AdminHeader.vue'
import AdminSettingsDrawer from './components/AdminSettingsDrawer.vue'
import AdminSidebar from './components/AdminSidebar.vue'
import AdminDualSidebar from './components/AdminDualSidebar.vue'
import AdminWorkTabs from './components/AdminWorkTabs.vue'
import { useWorktabsStore } from '@/stores/worktabs'
import { useNotificationStore } from '@/stores/notification'

const router = useRouter()
const route = useRoute()
const { mdAndDown } = useDisplay()
const auth = useAuthStore()
const settings = useSettingsStore()
const worktabs = useWorktabsStore()
const notification = useNotificationStore()
const mobileDrawer = ref(false)
const logoutDialog = ref(false)
const logoutLoading = ref(false)
const isHorizontal = computed(() => !mdAndDown.value && settings.layoutMode === 'horizontal')
const isDual = computed(() => !mdAndDown.value && settings.layoutMode === 'dual')

function handleMenu() {
  if (mdAndDown.value) mobileDrawer.value = true
  else if (!isHorizontal.value && !isDual.value) settings.toggleSidebar()
}
function navigateFromDual(path) { if (path) router.push(path) }
async function logout() {
  if (logoutLoading.value) return
  logoutLoading.value = true
  try {
    await auth.logout()
    notification.success('已安全退出后台，正在刷新')
  } catch {
    notification.warning('远程退出未响应，本地登录状态已清除')
  } finally {
    logoutDialog.value = false
    window.setTimeout(() => window.location.replace('/login'), 750)
  }
}
</script>

<template>
  <VLayout class="admin-shell" :class="`layout-${settings.layoutMode}`">
    <VNavigationDrawer
      v-if="!mdAndDown && !isHorizontal"
      :model-value="true"
      permanent
      :rail="!isDual && settings.sidebarCollapsed"
      :width="isDual ? 282 : settings.menuWidth"
      :rail-width="AppConfig.layout.menuCollapsedWidth"
    >
      <AdminDualSidebar v-if="isDual" @navigate="navigateFromDual" />
      <AdminSidebar v-else />
    </VNavigationDrawer>
    <VNavigationDrawer v-else-if="mdAndDown" v-model="mobileDrawer" temporary width="240">
      <AdminSidebar mobile @navigate="mobileDrawer = false" />
    </VNavigationDrawer>
    <VMain class="admin-stage">
      <div class="sticky-shell">
        <AdminHeader :show-brand="isHorizontal" @menu="handleMenu" @logout="logoutDialog = true" />
        <AdminWorkTabs v-if="settings.showTabs" />
      </div>
      <main class="admin-content" :class="{'is-fixed':route.meta.fixedContent}" :style="{ maxWidth: settings.containerWidth }"><RouterView v-slot="{ Component, route: contentRoute }"><Transition name="content-fade" mode="out-in"><Component :is="Component" :key="`${contentRoute.path}-${worktabs.refreshKey}`" /></Transition></RouterView></main>
    </VMain>
    <AdminSettingsDrawer />
    <VDialog v-model="logoutDialog" max-width="390" persistent>
      <VCard rounded="lg">
        <VCardTitle class="logout-title"><VIcon icon="mdi-logout-variant" color="error" />确认退出登录？</VCardTitle>
        <VCardText class="logout-copy">退出后会清理当前后台会话并刷新页面，需要重新登录后才能继续操作。</VCardText>
        <VCardActions class="logout-actions"><VBtn variant="text" :disabled="logoutLoading" @click="logoutDialog = false">取消</VBtn><VBtn color="error" variant="flat" :loading="logoutLoading" @click="logout">退出登录</VBtn></VCardActions>
      </VCard>
    </VDialog>
  </VLayout>
</template>

<style scoped>
.admin-shell{height:100dvh;min-height:0;overflow:hidden;background:rgb(var(--v-theme-background))}.admin-stage{display:flex;min-width:0;height:100dvh;min-height:0;padding-top:0!important;flex-direction:column;overflow:hidden}.sticky-shell{position:relative;z-index:200;flex:none;background:rgb(var(--v-theme-background))}.admin-content{width:calc(100% - 40px);min-height:0;margin:0 auto;padding-bottom:24px;flex:1;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:none}.admin-content::-webkit-scrollbar{display:none}.admin-shell :deep(.v-navigation-drawer){border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface))}.admin-shell :deep(.v-navigation-drawer--rail .v-list-group__items){display:none}@media(max-width:960px){.admin-content{width:calc(100% - 28px)}}
.content-fade-enter-active,.content-fade-leave-active{transition:opacity .14s ease}.content-fade-enter-from,.content-fade-leave-to{opacity:0}
.admin-content.is-fixed{overflow:hidden}
.logout-title{display:flex;padding:20px 20px 8px!important;align-items:center;gap:9px;font-size:17px}.logout-copy{padding:8px 20px!important;color:var(--admin-muted);font-size:13px;line-height:1.7}.logout-actions{padding:10px 16px 16px!important;justify-content:flex-end;gap:7px}.logout-actions .v-btn{min-width:78px;font-size:13px;letter-spacing:0}
</style>
