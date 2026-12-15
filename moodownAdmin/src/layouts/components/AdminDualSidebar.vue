<script setup>
import { adminMenus, filterAdminMenus } from '@/config/menu'
import { useAuthStore } from '@/stores/auth'
import AppBrand from '@/components/app/AppBrand.vue'
const emit = defineEmits(['navigate'])
const route = useRoute()
const auth = useAuthStore()
const visibleMenus = computed(() => filterAdminMenus(adminMenus, auth.can))
const activePath = computed(() => String(route.meta.activePath || route.path))
function isPathActive(path) {
  if (!path) return false
  if (path === '/') return activePath.value === '/'
  return activePath.value === path
}
function isTreeActive(item){return isPathActive(item.path)||item.children?.some(child=>isTreeActive(child))||false}
function flattenLeaves(items){return items.flatMap(item=>item.children?.length?flattenLeaves(item.children):[item])}
function firstLeafPath(item){return flattenLeaves([item])[0]?.path}
const activeParent = computed(() => visibleMenus.value.find(item => isTreeActive(item)) || visibleMenus.value[0] || { title: '', children: [] })
const activeChildren = computed(() => flattenLeaves(activeParent.value.children || [activeParent.value]))
function selectParent(item) { emit('navigate', item.path || firstLeafPath(item)) }
</script>

<template>
  <div class="dual-sidebar">
    <div class="dual-brand"><AppBrand /></div>
    <div class="dual-body">
      <VList nav density="compact" class="module-rail">
        <VListItem v-for="item in visibleMenus" :key="item.title" :active="activeParent.title === item.title" rounded="lg" @click="selectParent(item)"><template #prepend><Component :is="item.icon" /></template><VTooltip activator="parent" location="right">{{ item.title }}</VTooltip></VListItem>
      </VList>
      <section class="submenu-panel">
        <header><strong>{{ activeParent.title }}</strong><small>MOODOWN ADMIN</small></header>
        <VList nav density="compact" class="submenu-list">
          <VListItem v-for="item in activeChildren" :key="item.path" :to="item.path" :active="isPathActive(item.path)" :title="item.title" rounded="lg"><template #prepend><Component :is="item.icon" /></template></VListItem>
        </VList>
      </section>
    </div>
  </div>
</template>

<style scoped>
.dual-sidebar{display:flex;height:100%;min-height:0;flex-direction:column;background:rgb(var(--v-theme-surface))}.dual-brand{display:flex;height:60px;padding:0 18px;align-items:center;border-bottom:1px solid var(--admin-border);flex:none}.dual-body{display:flex;min-height:0;flex:1;overflow:hidden}.module-rail{width:72px;padding:12px 10px;border-right:1px solid var(--admin-border);background:rgba(var(--v-theme-on-surface),.018);overflow-y:auto}.module-rail :deep(.v-list-item){min-height:46px;margin-bottom:6px;padding:0;justify-content:center}.module-rail :deep(.v-list-item__prepend){margin:0}.module-rail :deep(.v-list-item__content){display:none}.module-rail :deep(svg){width:20px;height:20px}.module-rail :deep(.v-list-item--active){background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}.submenu-panel{display:flex;width:210px;min-height:0;padding:0 10px;flex-direction:column}.submenu-panel header{display:grid;height:75px;padding:18px 10px 10px;align-content:center;flex:none}.submenu-panel strong{font-size:14px;color:var(--admin-heading)}.submenu-panel small{margin-top:3px;color:var(--admin-muted);font-size:9px;letter-spacing:.08em}.submenu-list{min-height:0;padding:0;background:transparent;flex:1;overflow-y:auto}.module-rail,.submenu-list{scrollbar-width:thin;scrollbar-color:transparent transparent}.module-rail:hover,.submenu-list:hover{scrollbar-color:rgba(var(--v-theme-on-surface),.24) transparent}.module-rail::-webkit-scrollbar,.submenu-list::-webkit-scrollbar{width:5px}.module-rail::-webkit-scrollbar-thumb,.submenu-list::-webkit-scrollbar-thumb{border-radius:10px;background:transparent}.module-rail:hover::-webkit-scrollbar-thumb,.submenu-list:hover::-webkit-scrollbar-thumb{background:rgba(var(--v-theme-on-surface),.24)}.module-rail :deep(.v-list-item){min-height:46px;margin-bottom:6px;padding:0;justify-content:center}.submenu-list :deep(.v-list-item){min-height:40px;margin-bottom:4px;color:var(--admin-muted);font-size:13px}.submenu-list :deep(svg){width:17px;height:17px}.submenu-list :deep(.v-list-item--active){background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));font-weight:600}
</style>
<style scoped>
.module-rail :deep(.v-list-item svg),.submenu-list :deep(.v-list-item__prepend svg){transition:transform .2s cubic-bezier(.2,.8,.2,1),color .2s ease}
.module-rail :deep(.v-list-item:hover svg),.module-rail :deep(.v-list-item--active svg),.submenu-list :deep(.v-list-item:hover .v-list-item__prepend svg),.submenu-list :deep(.v-list-item--active .v-list-item__prepend svg){transform:scale(1.12)}
</style>
