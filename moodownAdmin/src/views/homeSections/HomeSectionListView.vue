<script setup>
import { useNotificationStore } from '@/stores/notification'
import {
  deleteHomeSection,
  getHomeSections,
  reorderHomeSections,
  updateHomeSectionStatus,
} from '@/api/homeSections'
import { getApiError } from '@/api/http'
import HomeSectionFormDrawer from './components/HomeSectionFormDrawer.vue'
import { dataSourceLabel, sectionTypeLabel } from './config/sectionOptions'

const notification = useNotificationStore()
const route = useRoute()
const loading = ref(false)
const items = ref([])
const drawer = ref(false)
const editing = ref(null)
const deleteDialog = ref(false)
const deleting = ref(null)
const isHomeDesign = computed(() => Boolean(route.meta.homeDesign))
const visibleItems = computed(() => items.value.filter(item => {
  const layout = item.config?.layout || ''
  return isHomeDesign.value ? layout !== 'feature_card' : layout === 'feature_card'
}))

const headers = [
  { title: '板块', key: 'section', sortable: false },
  { title: '类型', key: 'section_type', sortable: false },
  { title: '数据来源', key: 'data_source', sortable: false },
  { title: '数量', key: 'item_limit', align: 'center', sortable: false },
  { title: '排序', key: 'sort', align: 'center', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

async function loadItems(showFeedback = false) {
  loading.value = true
  try {
    const result = await getHomeSections()
    items.value = Array.isArray(result) ? result : (result?.items || [])
    if (showFeedback) notification.success('首页板块已刷新')
  } catch (error) {
    notification.error(getApiError(error, '板块加载失败'))
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  drawer.value = true
}

function openEdit(item) {
  editing.value = item
  drawer.value = true
}

function askDelete(item) {
  deleting.value = item
  deleteDialog.value = true
}

async function toggleStatus(item, enabled) {
  const next = enabled ? 1 : 0
  const prev = item.status
  item.status = next
  try {
    Object.assign(item, await updateHomeSectionStatus(item.id, next))
  } catch (error) {
    item.status = prev
    notification.error(getApiError(error, '状态更新失败'))
  }
}

async function confirmDelete() {
  try {
    await deleteHomeSection(deleting.value.id)
    deleteDialog.value = false
    notification.success('已删除')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  }
}

async function moveItem(item, offset) {
  const visible = visibleItems.value
  const visibleIndex = visible.findIndex(row => row.id === item.id)
  const targetVisibleIndex = visibleIndex + offset
  if (visibleIndex < 0 || targetVisibleIndex < 0 || targetVisibleIndex >= visible.length) return
  const index = items.value.findIndex(row => row.id === item.id)
  const target = items.value.findIndex(row => row.id === visible[targetVisibleIndex].id)
  const next = [...items.value]
  ;[next[index], next[target]] = [next[target], next[index]]
  items.value = next
  try {
    await reorderHomeSections(next.map((row, position) => ({ id: row.id, sort: next.length - position })))
    notification.success('首页顺序已更新')
  } catch (error) {
    notification.error(getApiError(error, '排序更新失败'))
    await loadItems()
  }
}

onMounted(loadItems)
</script>

<template>
  <div class="section-page">
    <AppDataTablePage
      :filters="{}"
      :headers="headers"
      :items="visibleItems"
      :total-items="visibleItems.length"
      :loading="loading"
      :table-title="isHomeDesign ? '首页模块' : '轮播下方入口板块'"
      create-text="新建板块"
      :page="1"
      :items-per-page="-1"
      @refresh="loadItems(true)"
      @create="openCreate"
    >
      <template #item.section="{ item }">
        <div class="section-cell">
          <div
            class="section-preview"
            :style="{ background: item.color || '#94a3b8' }"
            :title="item.color || '未设置主题色'"
          >
            <img v-if="item.image_url" :src="item.image_url" alt="" aria-hidden="true">
            <VIcon v-else icon="mdi-view-dashboard-outline" size="18" />
          </div>
          <div>
            <strong>{{ item.title }}</strong>
            <small>{{ item.code }}{{ item.subtitle ? ` · ${item.subtitle}` : '' }}</small>
          </div>
        </div>
      </template>
      <template #item.section_type="{ item }">
        <VChip size="small" variant="tonal">{{ sectionTypeLabel(item.section_type) }}</VChip>
      </template>
      <template #item.data_source="{ item }">
        <span class="text-cell">{{ dataSourceLabel(item.data_source) }}</span>
      </template>
      <template #item.item_limit="{ item }">
        <span class="text-cell">{{ item.item_limit }}</span>
      </template>
      <template #item.sort="{ item }">
        <span class="text-cell">{{ item.sort }}</span>
      </template>
      <template #item.status="{ item }">
        <VSwitch
          :model-value="Number(item.status) === 1"
          color="primary"
          density="compact"
          hide-details
          @update:model-value="toggleStatus(item, $event)"
        />
      </template>
      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn icon="mdi-arrow-up" variant="text" size="small" :disabled="visibleItems[0]?.id === item.id" @click="moveItem(item, -1)" />
          <VBtn icon="mdi-arrow-down" variant="text" size="small" :disabled="visibleItems[visibleItems.length - 1]?.id === item.id" @click="moveItem(item, 1)" />
          <VBtn icon="mdi-pencil-outline" variant="text" size="small" @click="openEdit(item)" />
          <VBtn icon="mdi-delete-outline" variant="text" size="small" color="error" @click="askDelete(item)" />
        </div>
      </template>
    </AppDataTablePage>

    <HomeSectionFormDrawer v-model="drawer" :section="editing" :home-design="isHomeDesign" @success="loadItems()" />

    <VDialog v-model="deleteDialog" width="420">
      <VCard class="confirm-card">
        <h3>删除板块</h3>
        <p>确定删除「{{ deleting?.title }}」吗？关联手动条目也会删除。</p>
        <div>
          <VBtn variant="text" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" @click="confirmDelete">确认删除</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.section-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}
.section-cell{display:flex;min-width:180px;align-items:center;gap:10px}
.section-cell>div:last-child{display:grid;gap:2px;min-width:0}
.section-cell strong{overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.section-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.section-preview{position:relative;display:flex;flex:none;width:56px;height:40px;align-items:center;justify-content:center;overflow:hidden;border-radius:10px;color:#fff;box-shadow:0 2px 8px rgba(35,50,80,.12)}
.section-preview img{position:absolute;right:-2px;bottom:-4px;width:70%;height:90%;object-fit:contain;pointer-events:none}
.text-cell{font-size:var(--admin-font-sm);color:var(--admin-heading)}
.row-actions{display:flex;justify-content:flex-end}
.confirm-card{padding:22px;display:grid;gap:12px}
.confirm-card h3{margin:0;color:var(--admin-heading)}
.confirm-card p{margin:0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.confirm-card>div{display:flex;justify-content:flex-end;gap:8px}
@media(max-width:700px){.section-page{height:auto;overflow:visible}}
</style>
