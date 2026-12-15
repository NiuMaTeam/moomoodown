<script setup>
import { adminMenus, filterAdminMenus } from '@/config/menu'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import AppBrand from '@/components/app/AppBrand.vue'
import AdminMenuItem from './AdminMenuItem.vue'
defineProps({ mobile: { type: Boolean, default: false } })
const emit = defineEmits(['navigate'])
const settings = useSettingsStore()
const auth = useAuthStore()
const visibleMenus = computed(() => filterAdminMenus(adminMenus, auth.can))
</script>

<template>
  <div class="admin-sidebar" :class="{ dark: settings.sidebarDark }">
    <div class="sidebar-brand"><AppBrand :compact="settings.sidebarCollapsed && !mobile" :light="settings.sidebarDark" /></div>
    <div class="sidebar-scroll">
      <span v-if="!settings.sidebarCollapsed || mobile" class="menu-caption">工作台</span>
      <VList nav density="compact" class="sidebar-menu"><AdminMenuItem v-for="item in visibleMenus" :key="item.title" :item="item" @navigate="emit('navigate')" /></VList>
    </div>
    <div v-if="!settings.sidebarCollapsed || mobile" class="sidebar-version">MOODOWN Admin · v0.1.0</div>
  </div>
</template>

<style scoped>
.admin-sidebar{display:flex;height:100%;min-height:0;flex-direction:column;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.sidebar-brand{display:flex;height:60px;padding:0 20px;align-items:center;flex:none}.sidebar-scroll{min-height:0;padding:12px 10px;flex:1;overflow-y:auto;scrollbar-gutter:stable;scrollbar-width:thin;scrollbar-color:transparent transparent}.sidebar-scroll:hover{scrollbar-color:rgba(var(--v-theme-on-surface),.24) transparent}.sidebar-scroll::-webkit-scrollbar{width:5px}.sidebar-scroll::-webkit-scrollbar-track{background:transparent}.sidebar-scroll::-webkit-scrollbar-thumb{border-radius:10px;background:transparent}.sidebar-scroll:hover::-webkit-scrollbar-thumb{background:rgba(var(--v-theme-on-surface),.24)}.sidebar-scroll::-webkit-scrollbar-thumb:hover{background:rgba(var(--v-theme-primary),.55)}.menu-caption{display:block;padding:5px 12px 10px;color:var(--admin-muted);font-size:10px;font-weight:600;letter-spacing:.08em}.sidebar-menu{padding:0;background:transparent}.sidebar-menu :deep(.v-list-item){min-height:42px;margin-bottom:3px;padding-inline:12px;color:var(--admin-muted);font-size:13px}.sidebar-menu :deep(.v-list-item__prepend){margin-right:12px}.sidebar-menu :deep(.v-list-item__prepend svg){width:18px;height:18px}.sidebar-menu :deep(.v-list-item__append svg){width:12px;height:12px;transition:transform .2s}.sidebar-menu :deep(.v-list-item--active){background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));font-weight:600}.sidebar-menu :deep(.v-list-group__items){position:relative;margin:2px 0 7px 18px;padding-left:8px;border-left:1px solid var(--admin-border)}.sidebar-menu :deep(.v-list-group__items .v-list-item){min-height:38px;padding-inline-start:12px!important}.submenu-dot{width:5px;height:5px;border-radius:50%;background:currentColor;opacity:.45}.sidebar-version{padding:15px;color:var(--admin-muted);font-size:10px;text-align:center}.dark{background:#111317;color:#eef0f5}.dark .sidebar-menu :deep(.v-list-group__items){border-color:rgba(255,255,255,.1)}.dark .sidebar-menu :deep(.v-list-item){color:rgba(255,255,255,.62)}.dark .sidebar-menu :deep(.v-list-item--active){background:rgba(123,156,255,.15);color:#91acff}
</style>
<style scoped>
.sidebar-menu :deep(.v-list-item svg){transition:transform .2s cubic-bezier(.2,.8,.2,1),color .2s ease}
.sidebar-menu :deep(.v-list-item:hover > .v-list-item__prepend svg),.sidebar-menu :deep(.v-list-item--active > .v-list-item__prepend svg){transform:scale(1.12)}
.sidebar-menu{overflow-anchor:none}.sidebar-menu :deep(.menu-level-2.v-list-item){min-height:35px;padding-inline-start:14px!important;font-size:var(--admin-font-sm)}.sidebar-menu :deep(.menu-level-2 .v-list-item__prepend svg){width:15px;height:15px;opacity:.75}.sidebar-menu :deep(.menu-caret){width:12px;height:12px}.sidebar-menu :deep(.v-list-item__append){margin-left:8px}
</style>
