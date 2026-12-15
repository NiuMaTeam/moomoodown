<script setup>
import {
  createConfigItem,
  createSettingsGroup,
  deleteConfigItem,
  deleteSettingsGroup,
  getConfigItems,
  getSettingsGroups,
  updateConfigItem,
  updateSettingsGroup,
} from '@/api/settings'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const notice = useNotificationStore()
const groups = ref([])
const current = ref(null)
const items = ref([])
const groupLoading = ref(false)
const itemLoading = ref(false)
const groupKeyword = ref('')
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)

const defaultItemFilters = () => ({ keyword: '' })
const itemFilters = ref(defaultItemFilters())
const appliedItemFilters = ref(defaultItemFilters())

const groupDialog = ref(false)
const itemDialog = ref(false)
const deleteDialog = ref(false)
const deleteTarget = ref(null)
const saving = ref(false)

const groupForm = reactive({
  id: null,
  name: '',
  code: '',
  icon: 'mdi-cog-outline',
  description: '',
  status: 1,
  sort: 0,
})

const itemForm = reactive({
  id: null,
  group: '',
  key: '',
  name: '',
  value: '',
  type: 'string',
  description: '',
  options: null,
  rules: null,
  is_public: 0,
  autoload: 1,
  status: 1,
  sort: 0,
})

const types = [
  { title: '文本', value: 'string' },
  { title: '整数', value: 'integer' },
  { title: '小数', value: 'decimal' },
  { title: '开关', value: 'boolean' },
  { title: 'JSON', value: 'json' },
  { title: '数组', value: 'array' },
]

const headers = [
  { title: '配置名称', key: 'name', minWidth: 180 },
  { title: '配置 Key', key: 'key', minWidth: 190 },
  { title: '配置值', key: 'value', minWidth: 180 },
  { title: '类型', key: 'type', width: 90 },
  { title: '状态', key: 'status', width: 80, align: 'center' },
  { title: '排序', key: 'sort', width: 70 },
  { title: '更新时间', key: 'updated_at', width: 165 },
  { title: '操作', key: 'actions', width: 100, sortable: false, align: 'end' },
]

const itemSearchFields = [
  { key: 'keyword', label: '配置 Key / 名称', type: 'text', placeholder: '输入 Key 或名称', icon: 'mdi-magnify' },
]

const filteredGroups = computed(() => {
  const q = groupKeyword.value.trim().toLowerCase()
  if (!q) return groups.value
  return groups.value.filter((g) => {
    const name = String(g.name || g.label || '').toLowerCase()
    const code = String(g.code || '').toLowerCase()
    const desc = String(g.description || '').toLowerCase()
    return name.includes(q) || code.includes(q) || desc.includes(q)
  })
})

const tableTitle = computed(() => {
  if (!current.value) return '配置列表'
  return `${current.value.name || current.value.label} · 配置列表`
})

async function loadGroups(select = true) {
  groupLoading.value = true
  try {
    groups.value = await getSettingsGroups() || []
    if (select && groups.value.length) {
      const still = current.value && groups.value.find(g => g.code === current.value.code)
      current.value = still || groups.value[0]
      await loadItems()
    }
  } catch (e) {
    notice.error(getApiError(e, '分组加载失败'))
  } finally {
    groupLoading.value = false
  }
}

async function loadItems() {
  if (!current.value) {
    items.value = []
    total.value = 0
    return
  }
  itemLoading.value = true
  try {
    const keyword = String(appliedItemFilters.value.keyword || '').trim()
    const data = await getConfigItems({
      group: current.value.code,
      keyword: keyword || undefined,
      page: page.value,
      page_size: pageSize.value,
    })
    items.value = data.items || []
    total.value = data.pagination?.total ?? data.total ?? items.value.length
  } catch (e) {
    notice.error(getApiError(e, '配置加载失败'))
  } finally {
    itemLoading.value = false
  }
}

function selectGroup(g) {
  if (current.value?.code === g.code) return
  current.value = g
  page.value = 1
  itemFilters.value = defaultItemFilters()
  appliedItemFilters.value = defaultItemFilters()
  loadItems()
}

function searchItems() {
  appliedItemFilters.value = { ...itemFilters.value }
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadItems()
}

function resetItemSearch() {
  itemFilters.value = defaultItemFilters()
  appliedItemFilters.value = defaultItemFilters()
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadItems()
}

function openGroup(g = null) {
  Object.assign(groupForm, {
    id: g?.id || null,
    name: g?.name || g?.label || '',
    code: g?.code || '',
    icon: g?.icon || 'mdi-cog-outline',
    description: g?.description || '',
    status: g?.status ?? 1,
    sort: g?.sort || 0,
  })
  groupDialog.value = true
}

function openItem(x = null) {
  Object.assign(itemForm, {
    id: x?.id || null,
    group: x?.group || current.value?.code || '',
    key: x?.key || '',
    name: x?.name || '',
    value: typeof x?.value === 'object' ? JSON.stringify(x.value, null, 2) : (x?.value ?? ''),
    type: x?.type || 'string',
    description: x?.description || '',
    options: x?.options || null,
    rules: x?.rules || null,
    is_public: x?.is_public ?? 0,
    autoload: x?.autoload ?? 1,
    status: x?.status ?? 1,
    sort: x?.sort || 0,
  })
  itemDialog.value = true
}

async function saveGroup() {
  saving.value = true
  try {
    const payload = { ...groupForm }
    delete payload.id
    groupForm.id
      ? await updateSettingsGroup(groupForm.id, payload)
      : await createSettingsGroup(payload)
    groupDialog.value = false
    current.value = null
    await loadGroups(true)
    notice.success('分组已保存')
  } catch (e) {
    notice.error(getApiError(e, '保存失败'))
  } finally {
    saving.value = false
  }
}

async function saveItem() {
  saving.value = true
  try {
    const payload = { ...itemForm }
    delete payload.id
    if (['json', 'array'].includes(payload.type) && typeof payload.value === 'string') {
      try {
        payload.value = JSON.parse(payload.value)
      } catch {
        throw new Error('配置值不是有效的 JSON')
      }
    }
    itemForm.id
      ? await updateConfigItem(itemForm.id, payload)
      : await createConfigItem(payload)
    itemDialog.value = false
    await loadItems()
    await loadGroups(false)
    notice.success('配置项已保存')
  } catch (e) {
    notice.error(getApiError(e, '保存失败'))
  } finally {
    saving.value = false
  }
}

function askDelete(type, data) {
  deleteTarget.value = { type, data }
  deleteDialog.value = true
}

async function confirmDelete() {
  saving.value = true
  try {
    if (deleteTarget.value.type === 'group') {
      await deleteSettingsGroup(deleteTarget.value.data.id)
      current.value = null
      await loadGroups(true)
    } else {
      await deleteConfigItem(deleteTarget.value.data.id)
      await loadItems()
      await loadGroups(false)
    }
    deleteDialog.value = false
    notice.success('已删除')
  } catch (e) {
    notice.error(getApiError(e, '删除失败'))
  } finally {
    saving.value = false
  }
}

watch([page, pageSize], () => {
  loadItems()
})

onMounted(() => {
  loadGroups()
})
</script>

<template>
  <div class="config-page">
    <VCard border class="group-panel">
      <header>
        <strong>配置分组</strong>
        <VBtn icon="mdi-plus" size="small" variant="text" title="新增分组" @click="openGroup()" />
      </header>
      <div class="group-search">
        <VTextField
          v-model="groupKeyword"
          placeholder="搜索分组名称 / 编码"
          prepend-inner-icon="mdi-magnify"
          variant="outlined"
          density="compact"
          hide-details
          clearable
        />
      </div>
      <VDivider />
      <div class="groups">
        <div v-if="groupLoading" class="panel-loading">
          <VProgressCircular indeterminate color="primary" size="26" />
        </div>
        <button
          v-for="g in filteredGroups"
          :key="g.code"
          type="button"
          :class="{ active: current?.code === g.code }"
          @click="selectGroup(g)"
        >
          <AppCategoryIcon :name="g.icon" :size="19" weight="duotone" />
          <span>
            <strong>{{ g.name || g.label }}</strong>
            <small>{{ g.code }} · {{ g.count }} 项</small>
          </span>
          <VMenu location="bottom end">
            <template #activator="{ props }">
              <VBtn v-bind="props" icon="mdi-dots-horizontal" size="x-small" variant="text" @click.stop />
            </template>
            <VList density="compact">
              <VListItem title="编辑分组" prepend-icon="mdi-pencil-outline" @click="openGroup(g)" />
              <VListItem title="删除分组" prepend-icon="mdi-delete-outline" class="text-error" @click="askDelete('group', g)" />
            </VList>
          </VMenu>
        </button>
        <VEmptyState
          v-if="!groupLoading && !filteredGroups.length"
          class="admin-empty-state"
          :title="groupKeyword.trim() ? '未找到匹配分组' : '暂无分组'"
          :text="groupKeyword.trim() ? '试试其他关键词' : '点击右上角新增配置分组'"
          icon="mdi-folder-search-outline"
        />
      </div>
    </VCard>

    <section class="right-panel">
      <AppDataTableSearch
        v-model="itemFilters"
        :fields="itemSearchFields"
        title="搜索配置"
        :description="current ? `当前分组：${current.name || current.label}` : '请先选择左侧分组'"
        style="--search-columns: 2"
        @search="searchItems"
        @reset="resetItemSearch"
      />
      <AppDataTable
        v-model:page="page"
        v-model:items-per-page="pageSize"
        :headers="headers"
        :items="items"
        :total-items="total"
        :loading="itemLoading"
        :title="tableTitle"
        create-text="新增配置"
        :show-create="Boolean(current)"
        @create="openItem()"
        @refresh="loadItems"
      >
        <template #item.name="{ item }">
          <div class="config-name">
            <strong>{{ item.name }}</strong>
            <small>{{ item.description || '暂无说明' }}</small>
          </div>
        </template>
        <template #item.key="{ item }"><code>{{ item.key }}</code></template>
        <template #item.value="{ item }">
          <span class="value-text">{{ typeof item.value === 'object' ? 'JSON 数据' : String(item.value ?? '—') }}</span>
        </template>
        <template #item.type="{ item }"><VChip size="small" variant="tonal">{{ item.type }}</VChip></template>
        <template #item.status="{ item }">
          <VChip :color="item.status ? 'success' : 'default'" size="small" variant="tonal">{{ item.status ? '启用' : '停用' }}</VChip>
        </template>
        <template #item.actions="{ item }">
          <VBtn icon="mdi-pencil-outline" size="small" variant="text" @click="openItem(item)" />
          <VBtn icon="mdi-delete-outline" size="small" variant="text" color="error" @click="askDelete('item', item)" />
        </template>
      </AppDataTable>
    </section>

    <VDialog v-model="groupDialog" width="520">
      <VCard class="form-card admin-form">
        <VCardTitle>{{ groupForm.id ? '编辑' : '新增' }}配置分组</VCardTitle>
        <VCardText>
          <VTextField v-model="groupForm.name" label="分组名称" variant="outlined" density="compact" />
          <VTextField v-model="groupForm.code" label="分组编码" hint="小写字母、数字和下划线" persistent-hint variant="outlined" density="compact" />
          <AppCategoryIconPicker v-model="groupForm.icon" label="分组图标" />
          <VTextarea v-model="groupForm.description" label="说明" variant="outlined" density="compact" rows="2" />
          <div class="form-grid">
            <VTextField v-model.number="groupForm.sort" type="number" label="排序" variant="outlined" density="compact" />
            <VSwitch v-model="groupForm.status" :true-value="1" :false-value="0" label="启用" color="primary" />
          </div>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn variant="text" @click="groupDialog = false">取消</VBtn>
          <VBtn color="primary" :loading="saving" @click="saveGroup">保存</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog v-model="itemDialog" width="680" scrollable>
      <VCard class="form-card admin-form">
        <VCardTitle>{{ itemForm.id ? '编辑' : '新增' }}配置项</VCardTitle>
        <VCardText>
          <div class="form-grid">
            <VTextField v-model="itemForm.name" label="配置名称" variant="outlined" density="compact" />
            <VTextField v-model="itemForm.key" label="配置 Key" variant="outlined" density="compact" />
            <VSelect v-model="itemForm.group" :items="groups" item-title="name" item-value="code" label="所属分组" variant="outlined" density="compact" />
            <VSelect v-model="itemForm.type" :items="types" label="值类型" variant="outlined" density="compact" />
          </div>
          <VTextarea v-if="['json', 'array'].includes(itemForm.type)" v-model="itemForm.value" label="配置值" rows="5" variant="outlined" density="compact" />
          <VTextField v-else v-model="itemForm.value" label="配置值" variant="outlined" density="compact" />
          <VTextarea v-model="itemForm.description" label="配置说明" rows="2" variant="outlined" density="compact" />
          <div class="form-grid switches">
            <VSwitch v-model="itemForm.status" :true-value="1" :false-value="0" label="启用" color="primary" />
            <VSwitch v-model="itemForm.autoload" :true-value="1" :false-value="0" label="自动加载" color="primary" />
            <VSwitch v-model="itemForm.is_public" :true-value="1" :false-value="0" label="前台公开" color="primary" />
            <VTextField v-model.number="itemForm.sort" type="number" label="排序" variant="outlined" density="compact" />
          </div>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn variant="text" @click="itemDialog = false">取消</VBtn>
          <VBtn color="primary" :loading="saving" @click="saveItem">保存</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog v-model="deleteDialog" width="390">
      <VCard class="delete-card">
        <VCardText>
          <VIcon icon="mdi-alert-outline" color="error" size="30" />
          <h3>确认删除？</h3>
          <p>{{ deleteTarget?.type === 'group' ? '分组下存在配置项时将无法删除。' : '删除后该配置将立即失效。' }}</p>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn variant="text" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" :loading="saving" @click="confirmDelete">删除</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.config-page{display:grid;height:100%;min-height:0;padding:12px 0;grid-template-columns:270px minmax(0,1fr);gap:12px;overflow:hidden}
.group-panel,.right-panel{display:flex;min-height:0;flex-direction:column}
.group-panel{border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow)}
.group-panel header{display:flex;min-height:52px;padding:0 14px;align-items:center;justify-content:space-between;flex:none}
.group-panel header strong{font-size:var(--admin-font-md)}
.group-search{padding:0 12px 10px;flex:none}
.groups{position:relative;display:grid;padding:8px;align-content:start;gap:4px;overflow-y:auto;flex:1}
.groups>button{display:flex;min-height:58px;padding:8px 9px;align-items:center;gap:10px;border:1px solid transparent;border-radius:7px;background:transparent;color:var(--admin-heading);text-align:left;cursor:pointer}
.groups>button:hover{background:rgb(var(--v-theme-background))}
.groups>button.active{border-color:rgba(var(--v-theme-primary),.22);background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary))}
.groups>button>span{display:grid;min-width:0;margin-right:auto}
.groups strong{font-size:var(--admin-font-sm);font-weight:600}
.groups small{margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.panel-loading{position:absolute;z-index:2;display:grid;inset:0;place-items:center;background:rgba(var(--v-theme-surface),.75)}
.right-panel{gap:12px;min-height:0;overflow:hidden}
.config-name{display:grid}
.config-name strong{font-size:var(--admin-font-sm)}
.config-name small{max-width:220px;margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs);overflow:hidden;text-overflow:ellipsis}
.right-panel code{color:rgb(var(--v-theme-primary));font-family:Consolas,monospace;font-size:11px}
.value-text{display:block;max-width:220px;overflow:hidden;text-overflow:ellipsis}
.form-card{padding:6px}
.form-card :deep(.v-card-title){font-size:var(--admin-font-lg);font-weight:650}
.form-card :deep(.v-card-text){display:grid;padding-top:12px;gap:6px}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.switches{align-items:center}
.delete-card{text-align:center;padding:12px}
.delete-card h3{margin:10px 0 0}
.delete-card p{color:var(--admin-muted);font-size:var(--admin-font-sm)}
@media(max-width:900px){.config-page{height:auto;grid-template-columns:1fr;overflow:visible}.groups{display:flex;overflow-x:auto}.groups>button{min-width:180px}.right-panel{min-height:650px}}
@media(max-width:600px){.form-grid{grid-template-columns:1fr}}
</style>
