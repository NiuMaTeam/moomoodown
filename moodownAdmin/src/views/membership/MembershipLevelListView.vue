<script setup>
import { useNotificationStore } from '@/stores/notification'
import {
  deleteMembershipLevel,
  getMembershipLevels,
  updateMembershipLevelStatus,
} from '@/api/membership'
import { getApiError } from '@/api/http'
import MembershipLevelFormDialog from './components/MembershipLevelFormDialog.vue'

const notification = useNotificationStore()
const loading = ref(false)
const items = ref([])
const drawer = ref(false)
const editing = ref(null)
const deleteDialog = ref(false)
const deleting = ref(null)

const headers = [
  { title: '档位', key: 'name', sortable: false },
  { title: '价格', key: 'price', sortable: false },
  { title: '有效期', key: 'duration', sortable: false },
  { title: '折扣', key: 'discount_rate', sortable: false },
  { title: '签到积分', key: 'daily_points', align: 'end', sortable: false },
  { title: '日下载', key: 'daily_download_limit', align: 'end', sortable: false },
  { title: '排序', key: 'sort', align: 'center', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

async function loadItems(showFeedback = false) {
  loading.value = true
  try {
    const result = await getMembershipLevels()
    items.value = Array.isArray(result) ? result : (result?.items || [])
    if (showFeedback) notification.success('VIP 档位已刷新')
  } catch (error) {
    notification.error(getApiError(error, 'VIP 档位加载失败'))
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
    const updated = await updateMembershipLevelStatus(item.id, next)
    Object.assign(item, updated)
  } catch (error) {
    item.status = prev
    notification.error(getApiError(error, '状态更新失败'))
  }
}

async function confirmDelete() {
  try {
    await deleteMembershipLevel(deleting.value.id)
    deleteDialog.value = false
    notification.success('已删除')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  }
}

function durationText(item) {
  return item.duration_days === 0 ? '永久' : `${item.duration_days} 天`
}

function downloadText(item) {
  return item.daily_download_limit === 0 ? '不限' : item.daily_download_limit
}

onMounted(loadItems)
</script>

<template>
  <div class="level-page">
    <AppDataTablePage
      :filters="{}"
      :headers="headers"
      :items="items"
      :total-items="items.length"
      :loading="loading"
      table-title="VIP 档位"
      create-text="新建档位"
      :page="1"
      :items-per-page="-1"
      @create="openCreate"
      @refresh="loadItems(true)"
    >
      <template #item.name="{ item }">
        <div class="name-cell">
          <img v-if="item.icon_url" class="level-icon" :src="item.icon_url" :alt="item.name">
          <span v-else class="color-dot" :style="{ background: item.color || '#94a3b8' }" />
          <div>
            <strong>{{ item.name }}</strong>
            <small>{{ item.code }}</small>
          </div>
        </div>
      </template>
      <template #item.price="{ item }">
        <div class="price-cell">
          <strong>¥{{ item.price }}</strong>
          <small v-if="item.original_price">原价 ¥{{ item.original_price }}</small>
        </div>
      </template>
      <template #item.duration="{ item }">{{ durationText(item) }}</template>
      <template #item.discount_rate="{ item }">{{ item.discount_rate }}%</template>
      <template #item.daily_download_limit="{ item }">{{ downloadText(item) }}</template>
      <template #item.status="{ item }">
        <div class="status-cell">
          <VSwitch
            :model-value="item.status === 1"
            color="success"
            density="compact"
            hide-details
            @update:model-value="toggleStatus(item, $event)"
          />
        </div>
      </template>
      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn icon="mdi-pencil-outline" variant="text" size="small" title="编辑" @click="openEdit(item)" />
          <VBtn icon="mdi-delete-outline" variant="text" size="small" color="error" title="删除" @click="askDelete(item)" />
        </div>
      </template>
    </AppDataTablePage>

    <MembershipLevelFormDialog v-model="drawer" :level="editing" @success="loadItems" />
    <VDialog v-model="deleteDialog" width="420">
      <VCard class="confirm-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>删除 VIP 档位</h3>
        <p>确定删除「{{ deleting?.name }}」吗？若已有订单或生效会员将无法删除，可改为停用。</p>
        <div>
          <VBtn variant="text" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" @click="confirmDelete">确认删除</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.level-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}
.name-cell{display:flex;align-items:center;gap:10px}
.name-cell>div,.price-cell{display:grid;gap:2px}
.level-icon{width:28px;height:28px;object-fit:contain;border-radius:6px;flex:none;background:rgb(var(--v-theme-background))}
.color-dot{width:12px;height:12px;border-radius:50%;flex:none}
.name-cell strong,.price-cell strong{font-size:var(--admin-font-md);font-weight:600;color:var(--admin-heading)}
.name-cell small,.price-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.status-cell{display:flex;justify-content:center;align-items:center}
.row-actions{display:flex;justify-content:flex-end}
.confirm-card{padding:24px;text-align:center}
.confirm-card>.v-icon{margin:auto}
.confirm-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.confirm-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.confirm-card>div{display:flex;justify-content:center;gap:8px}
@media(max-width:700px){.level-page{height:auto;overflow:visible}}
</style>
