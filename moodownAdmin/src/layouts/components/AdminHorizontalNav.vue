<script setup>
import { PhCaretDown } from '@phosphor-icons/vue'
import { adminMenus, filterAdminMenus } from '@/config/menu'
import { useAuthStore } from '@/stores/auth'
defineProps({ embedded: { type: Boolean, default: false } })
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
function isGroupActive(item) { return item.children?.some(child => isTreeActive(child)) || false }
function flattenLeaves(items){return items.flatMap(item=>item.children?.length?flattenLeaves(item.children):[item])}
</script>

<template>
  <nav class="horizontal-nav" :class="{ embedded }">
    <template v-for="item in visibleMenus" :key="item.title">
      <VMenu v-if="item.children" open-on-hover location="bottom start" :offset="6">
        <template #activator="{ props }">
          <VBtn v-bind="props" :active="isGroupActive(item)" variant="text" rounded="lg" class="nav-button"><Component :is="item.icon" />{{ item.title }}<PhCaretDown class="caret" /></VBtn>
        </template>
        <VList density="compact" min-width="190" rounded="lg" class="nav-popup">
          <VListItem v-for="child in flattenLeaves(item.children)" :key="child.path" :to="child.path" :active="isPathActive(child.path)" :title="child.title" rounded="lg"><template #prepend><Component :is="child.icon" /></template></VListItem>
        </VList>
      </VMenu>
      <VBtn v-else :to="item.path" :active="isPathActive(item.path)" variant="text" rounded="lg" class="nav-button"><Component :is="item.icon" />{{ item.title }}</VBtn>
    </template>
  </nav>
</template>

<style scoped>
.horizontal-nav{display:flex;height:48px;padding:0 20px 4px;align-items:center;gap:4px;border-bottom:1px solid var(--admin-border);background:rgb(var(--v-theme-surface));overflow-x:auto;overflow-y:hidden;scrollbar-width:thin;scrollbar-color:transparent transparent}.horizontal-nav:hover{scrollbar-color:rgba(var(--v-theme-on-surface),.22) transparent}.horizontal-nav::-webkit-scrollbar{height:4px}.horizontal-nav::-webkit-scrollbar-track{background:transparent}.horizontal-nav::-webkit-scrollbar-thumb{border-radius:10px;background:transparent}.horizontal-nav:hover::-webkit-scrollbar-thumb{background:rgba(var(--v-theme-on-surface),.22)}.nav-button{height:34px!important;padding-inline:12px!important;color:var(--admin-muted);font-size:13px!important;font-weight:500;letter-spacing:0;text-transform:none}.nav-button :deep(.v-btn__content){gap:7px}.nav-button svg{width:17px;height:17px}.nav-button .caret{width:12px;height:12px}.nav-button.v-btn--active{background:rgba(var(--v-theme-primary),.09);color:rgb(var(--v-theme-primary))}.nav-popup{padding:7px}.nav-popup :deep(.v-list-item){min-height:38px;font-size:13px}.nav-popup :deep(svg){width:17px;height:17px}
.horizontal-nav.embedded{height:60px;padding:0 8px;border:0;flex:1;background:transparent}.embedded .nav-button{height:38px!important}
</style>
<style scoped>
.nav-button svg,.nav-popup :deep(.v-list-item__prepend svg){transition:transform .2s cubic-bezier(.2,.8,.2,1),color .2s ease}
.nav-button:hover svg,.nav-button.v-btn--active svg,.nav-popup :deep(.v-list-item:hover .v-list-item__prepend svg),.nav-popup :deep(.v-list-item--active .v-list-item__prepend svg){transform:scale(1.12)}
.nav-button:hover .caret,.nav-button.v-btn--active .caret{transform:scale(1.08) rotate(2deg)}
</style>
