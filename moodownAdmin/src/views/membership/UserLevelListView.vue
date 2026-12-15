<script setup>
import { useNotificationStore } from '@/stores/notification'
import {
  deleteUserLevel,
  getUserLevels,
  updateUserLevelStatus,
} from '@/api/membership'
import { getApiError } from '@/api/http'
import UserLevelFormDialog from './components/UserLevelFormDialog.vue'

const notification = useNotificationStore()
const loading = ref(false)
const items = ref([])
const drawer = ref(false)
const editing = ref(null)
const deleteDialog = ref(false)
const deleting = ref(null)

const headers = [
  { title: '等级', key: 'level', sortable: false },
  { title: '名称', key: 'name', sortable: false },
  { title: '经验区间', key: 'experience', sortable: false },
  { title: '说明', key: 'description', sortable: false },
  { title: '排序', key: 'sort', align: 'center', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

async function loadItems(showFeedback = false) {
  loading.value = true
  try {
    const result = await getUserLevels()
    items.value = Array.isArray(result) ? result : (result?.items || [])
    if (showFeedback) notification.success('用户等级已刷新')
  } catch (error) {
    notification.error(getApiError(error, '用户等级加载失败'))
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
    const updated = await updateUserLevelStatus(item.id, next)
    Object.assign(item, updated)
  } catch (error) {
    item.status = prev
    notification.error(getApiError(error, '状态更新失败'))
  }
}

async function confirmDelete() {
  try {
    await deleteUserLevel(deleting.value.id)
    deleteDialog.value = false
    notification.success('已删除')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  }
}

function experienceText(item) {
  if (item.max_experience == null) return `${item.min_experience}+`
  return `${item.min_experience} – ${item.max_experience}`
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
      table-title="用户等级"
      create-text="新建等级"
      :page="1"
      :items-per-page="-1"
      @create="openCreate"
      @refresh="loadItems(true)"
    >
      <template #item.level="{ item }">
        <VChip size="small" variant="tonal" :color="item.color ? undefined : 'primary'" :style="item.color ? { background: `${item.color}22`, color: item.color } : undefined">
          Lv.{{ item.level }}
        </VChip>
      </template>
      <template #item.name="{ item }">
        <div class="name-cell">
          <img v-if="item.icon_url" class="level-icon" :src="item.icon_url" :alt="item.name">
          <strong>{{ item.name }}</strong>
        </div>
      </template>
      <template #item.experience="{ item }">
        <span class="exp-cell">{{ experienceText(item) }} EXP</span>
      </template>
      <template #item.description="{ item }">
        <span class="desc-cell">{{ item.description || '—' }}</span>
      </template>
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

    <UserLevelFormDialog v-model="drawer" :level="editing" @success="loadItems" />
    <VDialog v-model="deleteDialog" width="420">
      <VCard class="confirm-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>删除用户等级</h3>
        <p>确定删除「{{ deleting?.name }}」吗？若仍有用户处于该等级将无法删除。</p>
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
.level-icon{width:28px;height:28px;object-fit:contain;border-radius:6px;flex:none;background:rgb(var(--v-theme-background))}
.name-cell strong{font-size:var(--admin-font-md);font-weight:600;color:var(--admin-heading)}
.exp-cell{font-variant-numeric:tabular-nums;font-size:var(--admin-font-sm)}
.desc-cell{display:inline-block;max-width:240px;color:var(--admin-muted);font-size:var(--admin-font-sm);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.status-cell{display:flex;justify-content:center;align-items:center}
.row-actions{display:flex;justify-content:flex-end}
.confirm-card{padding:24px;text-align:center}
.confirm-card>.v-icon{margin:auto}
.confirm-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.confirm-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.confirm-card>div{display:flex;justify-content:center;gap:8px}
@media(max-width:700px){.level-page{height:auto;overflow:visible}}
</style>
