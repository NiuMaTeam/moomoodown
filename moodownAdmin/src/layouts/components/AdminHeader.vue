<script setup>
import { useFullscreen } from '@vueuse/core'
import { PhArrowsClockwise, PhCornersIn, PhCornersOut, PhGearSix, PhList, PhMagnifyingGlass, PhMoon, PhSignOut, PhSun } from '@phosphor-icons/vue'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import { useWorktabsStore } from '@/stores/worktabs'
import { useThemeTransition } from '@/composables/useThemeTransition'
import AppBrand from '@/components/app/AppBrand.vue'
import AdminHorizontalNav from './AdminHorizontalNav.vue'

defineProps({ showBrand: { type: Boolean, default: false } })
defineEmits(['menu', 'logout'])
const route = useRoute()
const auth = useAuthStore()
const settings = useSettingsStore()
const worktabs = useWorktabsStore()
const { isFullscreen, toggle: toggleFullscreen } = useFullscreen()
const { toggleThemeWithAnimation } = useThemeTransition()
</script>

<template>
  <header class="admin-header" :class="settings.tabStyle">
    <div class="header-left">
      <template v-if="showBrand">
        <div class="header-brand"><AppBrand /></div>
        <AdminHorizontalNav embedded />
      </template>
      <template v-else>
        <div class="header-button-box"><VBtn icon variant="text" size="small" aria-label="展开或收起菜单" @click="$emit('menu')"><PhList /></VBtn></div>
        <div class="header-button-box refresh-box"><VBtn icon variant="text" size="small" title="刷新当前页面" @click="worktabs.refresh()"><PhArrowsClockwise /></VBtn></div>
        <div class="breadcrumbs"><span>首页</span><VIcon icon="mdi-chevron-right" size="15" /><strong>{{ route.meta.title || '控制台' }}</strong></div>
      </template>
    </div>

    <div class="header-right">
      <button class="header-search"><span><PhMagnifyingGlass />搜索</span><kbd>Ctrl K</kbd></button>
      <div class="header-button-box"><VBtn icon variant="text" size="small" title="全屏" @click="toggleFullscreen"><PhCornersIn v-if="isFullscreen" /><PhCornersOut v-else /></VBtn></div>
      <div class="header-button-box settings-box"><VBtn icon variant="text" size="small" title="界面设置" @click="settings.toggleSettingsDrawer(true)"><PhGearSix /></VBtn></div>
      <div class="header-button-box"><VBtn icon variant="text" size="small" title="切换主题" @click="toggleThemeWithAnimation"><PhSun v-if="settings.isDark" /><PhMoon v-else /></VBtn></div>
      <VMenu location="bottom end" :offset="8">
        <template #activator="{ props }"><button v-bind="props" class="user-trigger"><VAvatar color="primary" size="38">M</VAvatar></button></template>
        <VCard width="238" class="user-menu" elevation="8">
          <div class="user-profile"><VAvatar color="primary" size="42">M</VAvatar><div><strong>{{ auth.user?.name || '管理员' }}</strong><span>{{ auth.user?.email || 'admin@moodown.com' }}</span></div></div>
          <VDivider />
          <VList density="compact" class="user-menu__list"><VListItem title="个人资料" prepend-icon="mdi-account-outline" /><VListItem title="账户设置" prepend-icon="mdi-cog-outline" /></VList>
          <VDivider />
          <div class="logout-wrap"><VBtn block variant="tonal" color="error" size="small" @click="$emit('logout')"><PhSignOut />退出登录</VBtn></div>
        </VCard>
      </VMenu>
    </div>
  </header>
</template>

<style scoped>
.admin-header{display:flex;height:60px;align-items:center;justify-content:space-between;background:rgb(var(--v-theme-surface));transition:background .2s ease}.admin-header.tab-card,.admin-header.tab-google{border-bottom:1px solid var(--admin-border)}.header-left,.header-right{display:flex;min-width:0;height:60px;align-items:center}.header-left{flex:1}.header-brand{display:flex;height:60px;padding:0 18px;align-items:center;cursor:pointer}.header-button-box{display:flex;width:46px;height:60px;align-items:center;justify-content:center}.header-button-box :deep(.v-btn){width:38px;height:38px;border-radius:6px}.header-button-box :deep(.v-btn:hover){background:rgba(var(--v-theme-on-surface),.055)}.header-button-box :deep(svg){width:19px;height:19px;color:var(--admin-muted)}.refresh-box{margin-left:6px}.refresh-box :deep(.v-btn:hover svg){transform:rotate(180deg);transition:transform .45s ease}.breadcrumbs{display:flex;margin-left:12px;align-items:center;gap:7px;font-size:13px;white-space:nowrap}.breadcrumbs span,.breadcrumbs .v-icon{color:var(--admin-muted)}.breadcrumbs strong{color:var(--admin-heading);font-weight:500}.header-right{padding-right:8px}.header-search{display:flex;width:160px;height:36px;margin-right:12px;padding:0 10px;align-items:center;justify-content:space-between;border:1px dashed var(--admin-border);border-radius:7px;background:transparent;color:var(--admin-muted);cursor:pointer}.header-search>span{display:flex;align-items:center;gap:9px;font-size:13px}.header-search svg{width:15px;height:15px}.header-search kbd{padding:2px 6px;border:1px solid var(--admin-border);border-radius:4px;background:rgb(var(--v-theme-background));font-size:10px;font-family:inherit}.user-trigger{display:flex;width:58px;height:60px;padding:0;align-items:center;justify-content:center;border:0;background:transparent;cursor:pointer}.user-trigger:hover{background:rgba(var(--v-theme-on-surface),.04)}.user-trigger :deep(.v-avatar){border:3px solid rgb(var(--v-theme-surface));box-shadow:0 3px 12px rgba(15,23,42,.12)}.user-menu{border:1px solid var(--admin-border);border-radius:11px!important}.user-profile{display:flex;padding:16px;align-items:center;gap:11px}.user-profile>div{display:grid;min-width:0}.user-profile strong{color:var(--admin-heading);font-size:13px}.user-profile span{margin-top:3px;color:var(--admin-muted);font-size:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.user-menu__list{padding:6px}.user-menu__list :deep(.v-list-item){min-height:36px;border-radius:6px;font-size:12px}.logout-wrap{padding:9px}.logout-wrap .v-btn{font-size:11px;letter-spacing:0}.logout-wrap svg{width:15px;margin-right:6px}@media(max-width:1024px){.header-search{display:none}}@media(max-width:960px){.refresh-box{display:none}.breadcrumbs{margin-left:4px}}@media(max-width:600px){.header-button-box{width:40px}.header-right .header-button-box:first-of-type{display:none}.breadcrumbs span,.breadcrumbs .v-icon{display:none}.user-trigger{width:48px}.user-trigger :deep(.v-avatar){width:30px!important;height:30px!important}}
.settings-box :deep(svg){transition:transform .55s cubic-bezier(.2,.8,.2,1),color .2s ease}.settings-box:hover :deep(svg){transform:rotate(120deg);color:rgb(var(--v-theme-primary))}.header-search{transition:width .22s ease,border-color .2s ease,background .2s ease,color .2s ease,box-shadow .2s ease}.header-search svg{transition:transform .25s ease,color .2s ease}.header-search kbd{transition:border-color .2s ease,background .2s ease,color .2s ease}.header-search:hover{width:172px;border-color:rgba(var(--v-theme-primary),.55);background:rgba(var(--v-theme-primary),.055);color:rgb(var(--v-theme-primary));box-shadow:0 0 0 3px rgba(var(--v-theme-primary),.06)}.header-search:hover svg{transform:scale(1.16) rotate(-8deg);color:rgb(var(--v-theme-primary))}.header-search:hover kbd{border-color:rgba(var(--v-theme-primary),.3);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary))}
</style>
<style scoped>
.admin-header{background:rgb(var(--v-theme-background))!important}
.user-menu{font-family:inherit}.user-profile{padding:14px;gap:10px}.user-profile strong{font-size:var(--admin-font-md);font-weight:600;line-height:var(--admin-line-compact)}.user-profile span{margin-top:4px;font-size:var(--admin-font-sm);line-height:var(--admin-line-compact)}.user-menu__list{padding:5px}.user-menu__list :deep(.v-list-item){min-height:34px;font-size:var(--admin-font-sm);font-weight:500}.user-menu__list :deep(.v-list-item-title){font-size:var(--admin-font-sm);font-weight:500}.user-menu__list :deep(.v-list-item__prepend){margin-right:9px}.user-menu__list :deep(.v-icon){font-size:17px}.logout-wrap{padding:8px}.logout-wrap .v-btn{font-size:var(--admin-font-sm);font-weight:500}.header-search>span,.breadcrumbs{font-size:var(--admin-font-md)}.header-search kbd{font-size:var(--admin-font-xs)}
</style>
