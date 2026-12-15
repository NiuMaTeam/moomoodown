<script setup>
import { useSettingsStore } from '@/stores/settings'
import { TABLE_DENSITY_OPTIONS, TableDensity } from '@/enums/app'

const props = defineProps({
  headers: { type: Array, default: () => [] },
  items: { type: Array, default: () => [] },
  loading: Boolean,
  totalItems: { type: Number, default: 0 },
  itemValue: { type: [String, Function], default: 'id' },
  page: { type: Number, default: 1 },
  itemsPerPage: { type: Number, default: 10 },
  title: { type: String, default: '' },
  createText: { type: String, default: '新增' },
  showCreate: { type: Boolean, default: true },
  showSelect: Boolean,
  /** 覆盖全局密度；不传则使用设置里的 tableDensity */
  density: {
    type: String,
    default: null,
    validator: (value) => value == null || Object.values(TableDensity).includes(value),
  },
})

const emit = defineEmits([
  'update:page', 'update:itemsPerPage', 'update:options',
  'create', 'refresh', 'batchDelete',
])

const settings = useSettingsStore()
const densityMenu = ref(false)
const columnsMenu = ref(false)
const hiddenColumns = ref([])

const resolvedDensity = computed(() => props.density || settings.tableDensity || TableDensity.DEFAULT)
const densityLabel = computed(() => (
  TABLE_DENSITY_OPTIONS.find(item => item.value === resolvedDensity.value)?.title || '标准'
))

const visibleHeaders = computed(() => props.headers.filter(header => !hiddenColumns.value.includes(header.key)))
const isInitialLoad = computed(() => props.loading && props.items.length === 0)

function toggleColumn(key) {
  hiddenColumns.value = hiddenColumns.value.includes(key)
    ? hiddenColumns.value.filter(item => item !== key)
    : [...hiddenColumns.value, key]
}

function chooseDensity(value) {
  if (props.density) return
  settings.setTableDensity(value)
  densityMenu.value = false
}
</script>

<template>
  <VCard border class="app-data-table-card" :class="`density-${resolvedDensity}`">
    <div class="table-toolbar">
      <div class="toolbar-left">
        <VBtn v-if="showCreate" color="primary" prepend-icon="mdi-plus" @click="$emit('create')">{{ createText }}</VBtn>
        <VBtn v-if="showSelect" variant="outlined" prepend-icon="mdi-delete-sweep-outline" disabled @click="$emit('batchDelete')">批量删除</VBtn>
        <slot name="toolbar-prepend" />
        <span>{{ title ? `${title} · ` : '' }}共 {{ totalItems }} 条数据</span>
      </div>
      <div class="toolbar-right">
        <slot name="toolbar-append" />
        <VTooltip text="刷新">
          <template #activator="{ props: tooltipProps }">
            <VBtn v-bind="tooltipProps" icon="mdi-refresh" variant="text" size="small" :loading="loading" @click="$emit('refresh')" />
          </template>
        </VTooltip>

        <VMenu v-model="densityMenu" location="bottom end" :close-on-content-click="false">
          <template #activator="{ props: menuProps }">
            <VTooltip text="表格密度">
              <template #activator="{ props: tooltipProps }">
                <VBtn
                  v-bind="{ ...menuProps, ...tooltipProps }"
                  icon="mdi-format-line-spacing"
                  variant="text"
                  size="small"
                  :title="`当前：${densityLabel}`"
                />
              </template>
            </VTooltip>
          </template>
          <VList density="compact" min-width="220" class="density-menu">
            <VListSubheader>表格密度</VListSubheader>
            <VListItem
              v-for="option in TABLE_DENSITY_OPTIONS"
              :key="option.value"
              :active="resolvedDensity === option.value"
              :prepend-icon="option.icon"
              :title="option.title"
              :subtitle="option.description"
              @click="chooseDensity(option.value)"
            >
              <template #append>
                <VIcon v-if="resolvedDensity === option.value" icon="mdi-check" size="18" color="primary" />
              </template>
            </VListItem>
          </VList>
        </VMenu>

        <VMenu v-model="columnsMenu" location="bottom end" :close-on-content-click="false">
          <template #activator="{ props: menuProps }">
            <VTooltip text="列设置">
              <template #activator="{ props: tooltipProps }">
                <VBtn v-bind="{ ...menuProps, ...tooltipProps }" icon="mdi-view-column-outline" variant="text" size="small" />
              </template>
            </VTooltip>
          </template>
          <VList density="compact" min-width="190" class="column-menu">
            <VListSubheader>显示字段</VListSubheader>
            <VListItem
              v-for="header in headers.filter(item => item.key !== 'actions')"
              :key="header.key"
              :title="header.title"
              @click="toggleColumn(header.key)"
            >
              <template #prepend>
                <VCheckboxBtn :model-value="!hiddenColumns.includes(header.key)" density="compact" />
              </template>
            </VListItem>
          </VList>
        </VMenu>
      </div>
    </div>
    <VDivider />

    <div class="table-body">
      <VDataTableServer
        :headers="visibleHeaders"
        :items="items"
        :items-length="totalItems"
        :item-value="itemValue"
        :page="page"
        :items-per-page="itemsPerPage"
        :density="resolvedDensity"
        fixed-header
        class="app-data-table"
        items-per-page-text="每页数量"
        no-data-text="暂无数据"
        page-text="{0}-{1}，共 {2} 条"
        first-page-label="第一页"
        prev-page-label="上一页"
        next-page-label="下一页"
        last-page-label="最后一页"
        @update:page="$emit('update:page', $event)"
        @update:items-per-page="$emit('update:itemsPerPage', $event)"
        @update:options="$emit('update:options', $event)"
      >
        <template #loading />
        <template v-for="(_, slotName) in $slots" #[slotName]="slotProps">
          <slot :name="slotName" v-bind="slotProps || {}" />
        </template>
      </VDataTableServer>

      <Transition name="table-overlay-fade">
        <div v-if="isInitialLoad" class="table-loading-mask skeleton-mask">
          <div class="skeleton-rows">
            <div v-for="n in 5" :key="n" class="skeleton-row" :style="{ animationDelay: `${n * 60}ms` }">
              <VSkeletonLoader v-for="c in visibleHeaders.length" :key="c" type="text" :width="`${Math.max(50, 140 - c * 15)}px`" />
            </div>
          </div>
        </div>
      </Transition>

      <Transition name="table-overlay-fade">
        <div v-if="loading && !isInitialLoad" class="table-loading-mask" role="status" aria-live="polite">
          <div class="table-loading-content">
            <VProgressCircular color="primary" indeterminate :size="26" :width="2.5" />
            <span>正在刷新数据</span>
          </div>
        </div>
      </Transition>
    </div>
  </VCard>
</template>

<style scoped>
.app-data-table-card{display:flex;min-height:0;flex:1;overflow:hidden;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);flex-direction:column}
.table-toolbar{display:flex;min-height:54px;padding:8px 12px;align-items:center;justify-content:space-between;gap:16px;flex:none}
.toolbar-left,.toolbar-right{display:flex;align-items:center;gap:8px}
.toolbar-left>span{margin-left:5px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.toolbar-left :deep(.v-btn){font-size:var(--admin-font-sm);font-weight:500;letter-spacing:0}
.toolbar-right{padding-left:10px;border-left:1px solid var(--admin-border)}
.toolbar-right :deep(.v-btn){color:var(--admin-muted)}
.toolbar-right :deep(.v-btn:hover){color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.07)}
.table-body{position:relative;display:flex;min-height:0;flex:1;overflow:hidden}
.app-data-table{display:flex;min-height:0;flex:1;background:transparent;flex-direction:column}
.app-data-table :deep(.v-table__wrapper){min-height:0;flex:1;overflow:auto;scrollbar-width:thin;scrollbar-color:transparent transparent}
.app-data-table:hover :deep(.v-table__wrapper){scrollbar-color:rgba(var(--v-theme-on-surface),.22) transparent}
.app-data-table :deep(th){color:var(--admin-muted)!important;font-size:var(--admin-font-xs)!important;font-weight:600!important;white-space:nowrap}
.app-data-table :deep(td){color:var(--admin-heading);font-size:var(--admin-font-sm);white-space:nowrap}
.app-data-table :deep(.v-data-table-footer){min-height:50px;border-top:1px solid var(--admin-border);flex:none}
.app-data-table :deep(.v-data-table__tr){transition:background .16s ease}
.app-data-table :deep(.v-data-table__tr:hover){background:rgba(var(--v-theme-primary),.03)}

/* 标准 */
.density-default .app-data-table :deep(th){height:42px!important}
.density-default .app-data-table :deep(td){height:62px}
.density-default .skeleton-row{min-height:58px}

/* 宽松 */
.density-comfortable .app-data-table :deep(th){height:48px!important}
.density-comfortable .app-data-table :deep(td){height:76px}
.density-comfortable .skeleton-row{min-height:72px}

/* 紧凑 */
.density-compact .app-data-table :deep(th){height:36px!important}
.density-compact .app-data-table :deep(td){height:48px}
.density-compact .skeleton-row{min-height:44px}

.table-loading-mask{position:absolute;z-index:5;display:grid;inset:0;place-items:center;backdrop-filter:blur(1.5px)}
.skeleton-mask{place-items:start;background:rgb(var(--v-theme-surface))}
.skeleton-mask .skeleton-rows{width:100%;padding:50px 0 0}
.skeleton-row{display:flex;padding:0 16px;align-items:center;gap:20px;animation:skeleton-fade-in .35s ease both;border-bottom:1px solid rgba(var(--v-theme-on-surface),.04)}
.skeleton-row:last-child{border-bottom:none}
@keyframes skeleton-fade-in{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.table-loading-mask:not(.skeleton-mask){background:rgba(var(--v-theme-surface),.72)}
.table-loading-content{display:flex;padding:11px 18px;align-items:center;gap:10px;border:1px solid var(--admin-border);border-radius:9px;background:rgb(var(--v-theme-surface));color:var(--admin-heading);box-shadow:var(--admin-shadow);font-size:var(--admin-font-sm);font-weight:550}
.table-overlay-fade-enter-active{transition:opacity .22s ease}
.table-overlay-fade-leave-active{transition:opacity .18s ease}
.table-overlay-fade-enter-from,.table-overlay-fade-leave-to{opacity:0}
.column-menu,.density-menu{padding:5px;border:1px solid var(--admin-border)}
.column-menu :deep(.v-list-item),.density-menu :deep(.v-list-item){min-height:34px;border-radius:6px;font-size:var(--admin-font-sm)}
.density-menu :deep(.v-list-item){min-height:52px}
.density-menu :deep(.v-list-item-subtitle){opacity:.72;white-space:normal}
@media(max-width:700px){.app-data-table-card{min-height:520px;overflow:visible}.table-toolbar{align-items:flex-start;gap:10px;flex-direction:column}.toolbar-right{padding-left:0;border-left:0}}
</style>
