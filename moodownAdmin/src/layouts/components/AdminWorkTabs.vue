<script setup>
import { useWorktabsStore } from '@/stores/worktabs'
import { useSettingsStore } from '@/stores/settings'

const route = useRoute()
const router = useRouter()
const tabs = useWorktabsStore()
const settings = useSettingsStore()
const contextVisible = ref(false)
const contextTarget = ref([0, 0])
const contextTab = ref(null)

const activeTab = computed({
  get: () => route.path,
  set: path => { if (path && path !== route.path) router.push(path) },
})

const contextIndex = computed(() => tabs.opened.findIndex(item => item.path === contextTab.value?.path))
const canCloseLeft = computed(() => contextIndex.value > 1)
const canCloseRight = computed(() => contextIndex.value >= 0 && contextIndex.value < tabs.opened.length - 1)

watch(() => route.fullPath, () => tabs.add(route), { immediate: true })

function closeTab(item) {
  if (!item || item.fixed) return
  const index = tabs.opened.findIndex(tab => tab.path === item.path)
  tabs.remove(item.path)
  if (route.path !== item.path) return
  const target = tabs.opened[Math.min(index, tabs.opened.length - 1)] || tabs.opened[0]
  router.push(target.path)
}
function openContextMenu(event, item) {
  contextVisible.value = false
  contextTab.value = item
  contextTarget.value = [event.clientX, event.clientY]
  nextTick(() => { contextVisible.value = true })
}
function refreshTab() {
  if (contextTab.value?.path !== route.path) router.push(contextTab.value.path)
  nextTick(() => tabs.refresh())
}
function closeLeft() { tabs.removeLeft(contextTab.value.path) }
function closeRight() { tabs.removeRight(contextTab.value.path) }
function closeOthers() {
  tabs.removeOthers(contextTab.value.path)
  if (route.path !== contextTab.value.path) router.push(contextTab.value.path)
}
function closeAll() { tabs.removeAll(); router.push('/') }
</script>

<template>
  <div class="work-tabs" :class="settings.tabStyle">
    <VTabs v-model="activeTab" class="work-tabs__list" color="primary" density="compact" show-arrows>
      <VTab
        v-for="item in tabs.opened"
        :key="item.path"
        :value="item.path"
        class="work-tab"
        :ripple="{ class: 'work-tab-ripple' }"
        @contextmenu.prevent="openContextMenu($event, item)"
      >
        <span>{{ item.title }}</span>
        <span v-if="!item.fixed" class="work-tab__close" role="button" tabindex="0" @click.stop="closeTab(item)" @keydown.enter.stop="closeTab(item)"><VIcon icon="mdi-close" size="14" /></span>
      </VTab>
    </VTabs>
    <VMenu location="bottom end">
      <template #activator="{ props }"><VBtn v-bind="props" icon="mdi-menu-down" variant="text" size="small" class="tabs-more" aria-label="Tab 操作" /></template>
      <VList density="compact" min-width="158" class="tab-menu" rounded="lg">
        <VListItem title="刷新当前" prepend-icon="mdi-refresh" @click="tabs.refresh()" />
        <VDivider />
        <VListItem title="关闭其他" prepend-icon="mdi-close-box-multiple-outline" @click="tabs.removeOthers(route.path)" />
        <VListItem title="关闭全部" prepend-icon="mdi-close-box-outline" class="tab-menu__danger" @click="closeAll" />
      </VList>
    </VMenu>
    <VMenu v-model="contextVisible" :target="contextTarget" location="bottom start" :offset="4">
      <VList density="compact" min-width="164" class="tab-menu" rounded="lg">
        <VListItem title="刷新当前" prepend-icon="mdi-refresh" @click="refreshTab" />
        <VDivider />
        <VListItem title="关闭当前" prepend-icon="mdi-close" :disabled="contextTab?.fixed" @click="closeTab(contextTab)" />
        <VListItem title="关闭左侧" prepend-icon="mdi-arrow-collapse-left" :disabled="!canCloseLeft" @click="closeLeft" />
        <VListItem title="关闭右侧" prepend-icon="mdi-arrow-collapse-right" :disabled="!canCloseRight" @click="closeRight" />
        <VListItem title="关闭其他" prepend-icon="mdi-close-box-multiple-outline" @click="closeOthers" />
        <VListItem title="关闭全部" prepend-icon="mdi-close-box-outline" class="tab-menu__danger" @click="closeAll" />
      </VList>
    </VMenu>
  </div>
</template>

<style scoped>
.work-tabs__list{min-width:0;flex:1}.work-tabs__list :deep(.v-slide-group__content){gap:6px}.work-tabs__list :deep(.v-tab__slider){display:none}.work-tabs__list :deep(.v-slide-group__prev),.work-tabs__list :deep(.v-slide-group__next){min-width:30px;max-width:30px;height:30px;margin:auto 3px;border:1px solid var(--admin-border);border-radius:7px;background:rgb(var(--v-theme-surface));color:var(--admin-muted);transition:background .18s ease,color .18s ease,border-color .18s ease}.work-tabs__list :deep(.v-slide-group__prev:hover),.work-tabs__list :deep(.v-slide-group__next:hover){border-color:rgba(var(--v-theme-primary),.28);background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary))}.work-tabs__list :deep(.v-slide-group__prev--disabled),.work-tabs__list :deep(.v-slide-group__next--disabled){opacity:.35}.work-tabs__list :deep(.v-slide-group__prev .v-icon),.work-tabs__list :deep(.v-slide-group__next .v-icon){font-size:18px}.work-tab{position:relative;min-width:auto!important;height:32px!important;padding:0 12px!important;overflow:hidden;border:1px solid transparent;border-radius:7px!important;background:rgb(var(--v-theme-background));color:var(--admin-muted);font-size:13px!important;font-weight:400;letter-spacing:0;text-transform:none}.work-tab :deep(.v-btn__content){z-index:1;gap:7px}.work-tab :deep(.v-ripple__container){color:rgb(var(--v-theme-primary));opacity:.22}.work-tab:hover{color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.055)}.work-tab.v-tab--selected{color:rgb(var(--v-theme-primary));font-weight:500}.work-tab__close{display:grid;width:18px;height:18px;place-items:center;border-radius:50%;color:currentColor;opacity:.65;transition:background .16s ease,opacity .16s ease}.work-tab__close:hover{background:rgba(var(--v-theme-on-surface),.11);opacity:1}.tabs-more{width:32px!important;height:32px!important;margin-left:7px;border:1px solid var(--admin-border);border-radius:7px!important;background:rgb(var(--v-theme-surface))!important;color:var(--admin-muted)}.tabs-more:hover{border-color:rgba(var(--v-theme-primary),.28);background:rgba(var(--v-theme-primary),.08)!important;color:rgb(var(--v-theme-primary))}.tabs-more :deep(.v-icon){font-size:19px}.tab-menu{padding:7px;border:1px solid var(--admin-border);background:rgb(var(--v-theme-surface));color:var(--admin-heading);font-family:inherit;box-shadow:0 12px 34px rgba(15,23,42,.14)}.tab-menu :deep(.v-list-item){min-height:39px;margin:2px 0;padding-inline:11px;border-radius:7px;color:var(--admin-heading);font-family:inherit;font-size:13px;font-weight:500;line-height:1.35;letter-spacing:0}.tab-menu :deep(.v-list-item__content){opacity:1}.tab-menu :deep(.v-list-item-title){font-size:13px;font-weight:500;line-height:1.35;letter-spacing:0}.tab-menu :deep(.v-list-item__prepend){margin-right:11px}.tab-menu :deep(.v-list-item__prepend .v-icon){font-size:18px;color:var(--admin-muted);opacity:1}.tab-menu :deep(.v-list-item:hover){background:rgba(var(--v-theme-primary),.075);color:rgb(var(--v-theme-primary))}.tab-menu :deep(.v-list-item:hover .v-icon){color:rgb(var(--v-theme-primary))}.tab-menu :deep(.v-list-item--disabled){color:var(--admin-muted);opacity:.42}.tab-menu :deep(.v-divider){margin:6px 3px;border-color:var(--admin-border);opacity:1}.tab-menu__danger{color:rgb(var(--v-theme-error))!important}.tab-menu__danger :deep(.v-list-item-title),.tab-menu__danger :deep(.v-icon){color:rgb(var(--v-theme-error))!important}.tab-menu__danger:hover{background:rgba(var(--v-theme-error),.08)!important;color:rgb(var(--v-theme-error))!important}.tab-card .work-tab{border-color:var(--admin-border);background:rgb(var(--v-theme-surface))}.tab-card .work-tab.v-tab--selected{border-color:rgba(var(--v-theme-primary),.22);background:rgba(var(--v-theme-primary),.08)}.tab-google .work-tabs__list :deep(.v-slide-group__content){gap:0;padding-left:5px}.tab-google .work-tab{position:relative;height:37px!important;padding-inline:15px!important;border:0;border-radius:9px 9px 0 0!important;background:transparent}.tab-google .work-tab::before{position:absolute;top:10px;bottom:10px;left:0;width:1px;background:var(--admin-border);content:''}.tab-google .work-tab:first-child::before,.tab-google .work-tab.v-tab--selected::before,.tab-google .work-tab.v-tab--selected+.work-tab::before{opacity:0}.tab-google .work-tab:hover{background:rgba(var(--v-theme-on-surface),.045)}.tab-google .work-tab.v-tab--selected{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}
</style>
<style scoped>
.work-tab{background:rgb(var(--v-theme-surface))!important}
.tab-google .work-tab{background:transparent!important}
.tab-google .work-tab:hover{background:rgba(var(--v-theme-on-surface),.045)!important}
.tab-google .work-tab.v-tab--selected{background:rgba(var(--v-theme-primary),.1)!important}
</style>
<style scoped>
.tab-menu{padding:5px!important;box-shadow:0 8px 24px rgba(15,23,42,.12)!important}
.tab-menu :deep(.v-list-item){min-height:32px!important;margin:1px 0!important;padding-inline:8px!important;border-radius:6px!important;font-size:12px!important}
.tab-menu :deep(.v-list-item-title){font-size:12px!important;font-weight:500!important;line-height:1.2!important}
.tab-menu :deep(.v-list-item__prepend){margin-right:8px!important}
.tab-menu :deep(.v-list-item__prepend .v-icon){font-size:16px!important}
.tab-menu :deep(.v-divider){margin:4px 2px!important}
</style>
