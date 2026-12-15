<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getCategoryTree } from '@/api/categories'
import {
  copyNavigationsFrom,
  createNavigation,
  createNavigationsFromCategories,
  deleteNavigation,
  getNavigations,
  reorderNavigations,
  updateNavigation,
} from '@/api/navigations'
import { getApiError } from '@/api/http'
import AppCategoryIconPicker from '@/components/common/icon/AppCategoryIconPicker.vue'
import AppFileField from '@/components/common/file/AppFileField.vue'
import NavigationTree from './components/NavigationTree.vue'
import {
  NAV_LOCATIONS,
  OPEN_TARGETS,
  PERMISSIONS,
  TARGET_TYPES,
  emptyNavForm,
  flattenTreeForReorder,
  itemToForm,
} from './config/navigationOptions'

const notification = useNotificationStore()
const location = ref('header')
const tree = ref([])
const locations = ref(NAV_LOCATIONS)
const loading = ref(false)
const saving = ref(false)
const reordering = ref(false)
const copying = ref(false)
const selectedId = ref(null)
const form = reactive(emptyNavForm())
const categoryOptions = ref([])
const navCategoryOptions = ref([])
const categoryDialog = ref(false)
const selectedCategoryIds = ref([])
const addingCategories = ref(false)

let reorderTimer = null

const isEditing = computed(() => Boolean(form.id))
const needCategory = computed(() => form.target_type === 'category')
const needResource = computed(() => ['resource', 'article'].includes(form.target_type))
const needUrl = computed(() => form.target_type === 'url' || form.target_type === 'home')
const canCopyFromHeader = computed(() => location.value !== 'header')

const parentOptions = computed(() => {
  const rows = [{ id: null, title: '无（顶级菜单）' }]
  const blocked = new Set()

  if (form.id) {
    blocked.add(Number(form.id))
    const markDescendants = (list) => {
      for (const c of list || []) {
        blocked.add(Number(c.id))
        markDescendants(c.children)
      }
    }
    const findAndMark = (nodes) => {
      for (const n of nodes || []) {
        if (Number(n.id) === Number(form.id)) {
          markDescendants(n.children)
          return true
        }
        if (findAndMark(n.children)) return true
      }
      return false
    }
    findAndMark(tree.value)
  }

  const walk = (nodes, depth = 0) => {
    for (const node of nodes || []) {
      if (!blocked.has(Number(node.id))) {
        rows.push({
          id: node.id,
          title: `${depth ? `${'—'.repeat(depth)} ` : ''}${node.title}`,
        })
        walk(node.children, depth + 1)
      }
    }
  }
  walk(tree.value)
  return rows
})

function ensureChildren(nodes) {
  return (nodes || []).map((node) => ({
    ...node,
    children: ensureChildren(node.children || []),
  }))
}

function findInTree(nodes, id) {
  for (const node of nodes || []) {
    if (Number(node.id) === Number(id)) return node
    const found = findInTree(node.children, id)
    if (found) return found
  }
  return null
}

function resetForm(parentId = null) {
  Object.assign(form, emptyNavForm(location.value))
  form.parent_id = parentId
  selectedId.value = null
}

function selectItem(item) {
  selectedId.value = item.id
  Object.assign(form, itemToForm(item, location.value))
}

async function loadTree(showFeedback = false) {
  loading.value = true
  try {
    const result = await getNavigations({ location: location.value })
    tree.value = ensureChildren(result?.items || [])
    if (Array.isArray(result?.locations) && result.locations.length) {
      locations.value = result.locations.map((loc) => ({
        ...loc,
        hint: NAV_LOCATIONS.find((n) => n.value === loc.value)?.hint || '',
      }))
    }
    if (selectedId.value) {
      const current = findInTree(tree.value, selectedId.value)
      if (current) selectItem(current)
      else resetForm()
    }
    if (showFeedback) notification.success('菜单已刷新')
  } catch (error) {
    notification.error(getApiError(error, '菜单加载失败'))
  } finally {
    loading.value = false
  }
}

async function loadCategories() {
  try {
    const result = await getCategoryTree({ status: 1 })
    const nodes = Array.isArray(result) ? result : (result?.items || [])
    const all = []
    const navOnly = []
    const walk = (list, depth = 0) => {
      for (const node of list || []) {
        const row = {
          id: node.id,
          title: `${depth ? `${'—'.repeat(depth)} ` : ''}${node.name}`,
        }
        all.push(row)
        if (Number(node.is_navigation ?? 1) === 1) navOnly.push(row)
        if (node.children?.length) walk(node.children, depth + 1)
      }
    }
    walk(nodes)
    categoryOptions.value = all
    navCategoryOptions.value = navOnly.length ? navOnly : all
  } catch {
    categoryOptions.value = []
    navCategoryOptions.value = []
  }
}

function scheduleReorder() {
  clearTimeout(reorderTimer)
  reorderTimer = setTimeout(persistReorder, 280)
}

async function persistReorder() {
  if (reordering.value) return
  const items = flattenTreeForReorder(tree.value)
  if (!items.length) return
  reordering.value = true
  try {
    const result = await reorderNavigations({ location: location.value, items })
    tree.value = ensureChildren(result?.items || tree.value)
  } catch (error) {
    notification.error(getApiError(error, '排序保存失败'))
    await loadTree()
  } finally {
    reordering.value = false
  }
}

function openCreate(parent = null) {
  resetForm(parent?.id || null)
  if (parent) form.parent_id = parent.id
}

async function saveItem() {
  if (!form.title.trim()) {
    notification.error('请填写菜单名称')
    return
  }
  if (needCategory.value && !form.target_category_id) {
    notification.error('请选择目标分类')
    return
  }
  if (needResource.value && !form.target_resource_id) {
    notification.error('请填写目标资源 ID')
    return
  }
  if (form.target_type === 'url' && !form.target_url.trim()) {
    notification.error('请填写跳转链接')
    return
  }

  saving.value = true
  try {
    const payload = {
      location: location.value,
      parent_id: form.parent_id || null,
      title: form.title.trim(),
      icon_name: (form.icon_name || '').trim(),
      icon_file_id: form.icon_file?.id || form.icon_file_id || null,
      icon_color: (form.icon_color || '').trim(),
      badge_text: (form.badge_text || '').trim(),
      badge_color: form.badge_color || '#ff5b70',
      badge_text_color: form.badge_text_color || '#ffffff',
      text_effect: form.text_effect || 'default',
      text_color: form.text_color || '',
      text_gradient_color: form.text_gradient_color || '#8b5cf6',
      badge_effect: form.badge_effect || 'solid',
      badge_gradient_color: form.badge_gradient_color || '#ff9f43',
      target_type: form.target_type,
      target_category_id: needCategory.value ? form.target_category_id : null,
      target_resource_id: needResource.value ? form.target_resource_id : null,
      target_url: needUrl.value ? form.target_url.trim() : '',
      open_target: form.open_target || '_self',
      permission: form.permission || '',
      status: form.status ? 1 : 0,
      sort: Number(form.sort || 0),
    }

    const saved = form.id
      ? await updateNavigation(form.id, payload)
      : await createNavigation(payload)

    notification.success(form.id ? '菜单已更新' : '菜单已创建')
    await loadTree()
    if (saved?.id) {
      const node = findInTree(tree.value, saved.id)
      if (node) selectItem(node)
    }
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

async function removeItem(item) {
  if (!confirm(`确定删除「${item.title}」及其子菜单吗？`)) return
  try {
    await deleteNavigation(item.id)
    notification.success('已删除')
    if (selectedId.value === item.id) resetForm()
    await loadTree()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  }
}

async function addFromCategories() {
  if (!selectedCategoryIds.value.length) {
    notification.error('请选择分类')
    return
  }
  addingCategories.value = true
  try {
    const result = await createNavigationsFromCategories({
      location: location.value,
      category_ids: selectedCategoryIds.value,
      parent_id: form.id || undefined,
    })
    tree.value = ensureChildren(result?.items || [])
    categoryDialog.value = false
    const createdCount = result?.created || selectedCategoryIds.value.length
    selectedCategoryIds.value = []
    notification.success(`已添加 ${createdCount} 个分类菜单`)
  } catch (error) {
    notification.error(getApiError(error, '添加失败'))
  } finally {
    addingCategories.value = false
  }
}

async function copyFromHeader() {
  const tip = tree.value.length
    ? '将用「主导航」覆盖当前位置的全部菜单，确定继续？'
    : '将把「主导航」完整复制到当前位置，确定继续？'
  if (!confirm(tip)) return
  copying.value = true
  try {
    const result = await copyNavigationsFrom({
      location: location.value,
      source_location: 'header',
      replace: 1,
    })
    tree.value = ensureChildren(result?.items || [])
    resetForm()
    notification.success(`已复制 ${result?.copied || 0} 个菜单项`)
  } catch (error) {
    notification.error(getApiError(error, '复制失败'))
  } finally {
    copying.value = false
  }
}

watch(location, () => {
  resetForm()
  loadTree()
})

onMounted(async () => {
  await Promise.all([loadTree(), loadCategories()])
})
</script>

<template>
  <div class="nav-page">
    <aside class="nav-locations">
      <h3>菜单位置</h3>
      <button
        v-for="item in locations"
        :key="item.value"
        type="button"
        class="loc-btn"
        :class="{ active: location === item.value }"
        @click="location = item.value"
      >
        <strong>{{ item.title }}</strong>
        <small>{{ item.hint || '' }}</small>
      </button>
    </aside>

    <section class="nav-main">
      <header class="nav-main__head">
        <div>
          <h2>菜单结构</h2>
          <p>按住左侧拖动手柄排序；拖到其他菜单下方的虚线区域可变为子菜单</p>
        </div>
        <div class="nav-main__actions">
          <VBtn variant="tonal" size="small" :loading="loading" @click="loadTree(true)">刷新</VBtn>
          <VBtn
            v-if="canCopyFromHeader"
            variant="tonal"
            size="small"
            :loading="copying"
            prepend-icon="mdi-content-copy"
            @click="copyFromHeader"
          >
            从主导航复制
          </VBtn>
          <VBtn variant="tonal" size="small" @click="categoryDialog = true">从分类添加</VBtn>
          <VBtn color="primary" size="small" prepend-icon="mdi-plus" @click="openCreate()">新增菜单</VBtn>
        </div>
      </header>

      <div v-if="loading && !tree.length" class="nav-empty">加载中…</div>
      <template v-else>
        <p v-if="!tree.length" class="nav-empty">
          暂无菜单。可点「新增菜单」，或使用「从主导航复制 / 从分类添加」
        </p>
        <NavigationTree
          v-model="tree"
          :selected-id="selectedId"
          @select="selectItem"
          @add-child="openCreate"
          @remove="removeItem"
          @change="scheduleReorder"
        />
      </template>
      <p v-if="reordering" class="reorder-hint">正在保存排序…</p>
    </section>

    <aside class="nav-editor">
      <h3>{{ isEditing ? '编辑菜单' : '新建菜单' }}</h3>
      <p class="editor-tip">前台导航图标只在此配置。建子菜单：点条目右侧「+」，或下方选择「父级菜单」。</p>
      <div class="editor-form">
        <VSelect
          v-model="form.parent_id"
          :items="parentOptions"
          item-title="title"
          item-value="id"
          label="父级菜单"
          clearable
          variant="outlined"
          density="comfortable"
          hide-details="auto"
        />
        <VTextField v-model="form.title" label="菜单名称" variant="outlined" density="comfortable" hide-details="auto" />
        <AppCategoryIconPicker
          v-model="form.icon_name"
          label="菜单图标"
          clearable
          hint="前台导航图标只在这里配置（分类页不再单独设图标）"
          persistent-hint
        />
        <AppFileField
          v-model="form.icon_file"
          label="自定义图片图标（优先于组件图标）"
          file-type="image"
          accept="image/*"
          subdir="navigation-icons"
          variant="inline"
          placeholder="上传或从文件库选择"
          @update:model-value="form.icon_file_id = $event?.id || null"
        />
        <div class="personal-grid">
          <VTextField v-model="form.icon_color" label="图标颜色" type="color" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form.badge_text" label="角标文字" placeholder="NEW / 优惠" maxlength="12" counter variant="outlined" density="comfortable" hide-details="auto" />
          <VSelect v-model="form.text_effect" :items="[{ title: '默认文字', value: 'default' }, { title: '渐变文字', value: 'gradient' }, { title: '流光文字', value: 'shine' }]" label="导航文字效果" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form.text_color" label="导航主颜色" type="color" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-if="form.text_effect !== 'default'" v-model="form.text_gradient_color" label="导航渐变颜色" type="color" variant="outlined" density="comfortable" hide-details="auto" />
          <VSelect v-if="form.badge_text" v-model="form.badge_effect" :items="[{ title: '纯色角标', value: 'solid' }, { title: '渐变角标', value: 'gradient' }, { title: '流光角标', value: 'shine' }]" label="角标效果" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form.badge_color" label="角标底色" type="color" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-if="form.badge_effect !== 'solid'" v-model="form.badge_gradient_color" label="角标渐变颜色" type="color" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form.badge_text_color" label="角标文字颜色" type="color" variant="outlined" density="comfortable" hide-details="auto" />
        </div>
        <VSelect v-model="form.target_type" :items="TARGET_TYPES" label="跳转类型" variant="outlined" density="comfortable" hide-details="auto" />
        <VSelect
          v-if="needCategory"
          v-model="form.target_category_id"
          :items="categoryOptions"
          item-title="title"
          item-value="id"
          label="目标分类"
          variant="outlined"
          density="comfortable"
          hide-details="auto"
        />
        <VTextField
          v-if="needResource"
          v-model.number="form.target_resource_id"
          type="number"
          label="目标资源 ID"
          variant="outlined"
          density="comfortable"
          hide-details="auto"
        />
        <VTextField
          v-if="needUrl"
          v-model="form.target_url"
          :label="form.target_type === 'home' ? '首页路径（可留空为 /）' : '自定义链接'"
          placeholder="/ 或 https://"
          variant="outlined"
          density="comfortable"
          hide-details="auto"
        />
        <VSelect v-model="form.open_target" :items="OPEN_TARGETS" label="打开方式" variant="outlined" density="comfortable" hide-details="auto" />
        <VSelect v-model="form.permission" :items="PERMISSIONS" label="显示权限" variant="outlined" density="comfortable" hide-details="auto" />
        <VSwitch v-model="form.status" :true-value="1" :false-value="0" color="primary" density="compact" hide-details label="启用" />
        <div class="editor-actions">
          <VBtn variant="text" @click="resetForm()">清空</VBtn>
          <VBtn color="primary" :loading="saving" @click="saveItem">{{ isEditing ? '保存修改' : '创建菜单' }}</VBtn>
        </div>
      </div>
    </aside>

    <VDialog v-model="categoryDialog" max-width="480">
      <VCard class="cat-dialog">
        <VCardTitle>从分类添加菜单</VCardTitle>
        <VCardText>
          <p class="cat-hint">将分类加入当前位置{{ form.id ? '（作为当前选中项的子菜单）' : '' }}</p>
          <VSelect
            v-model="selectedCategoryIds"
            :items="navCategoryOptions"
            item-title="title"
            item-value="id"
            label="选择分类"
            multiple
            chips
            closable-chips
            variant="outlined"
            density="comfortable"
          />
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn variant="text" @click="categoryDialog = false">取消</VBtn>
          <VBtn color="primary" :loading="addingCategories" @click="addFromCategories">添加</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.nav-page{
  display:grid;grid-template-columns:200px minmax(0,1fr) 300px;gap:14px;
  height:100%;min-height:0;padding:12px 0 0;
}
.nav-locations,.nav-main,.nav-editor{
  min-height:0;border:1px solid var(--admin-border);border-radius:12px;
  background:rgb(var(--v-theme-surface));overflow:auto;
}
.nav-locations{display:grid;align-content:start;gap:8px;padding:14px}
.nav-locations h3,.nav-editor h3,.nav-main__head h2{
  margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:650;
}
.loc-btn{
  display:grid;gap:2px;padding:10px 12px;border:1px solid var(--admin-border);border-radius:10px;
  background:transparent;text-align:left;cursor:pointer;color:inherit;
}
.loc-btn.active{border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.06)}
.loc-btn strong{font-size:var(--admin-font-sm)}
.loc-btn small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.nav-main{display:flex;flex-direction:column;padding:14px;gap:12px}
.nav-main__head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex:none}
.nav-main__head p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.45;max-width:420px}
.nav-main__actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
.nav-empty{
  margin:0;padding:16px;border:1px dashed var(--admin-border);border-radius:10px;
  color:var(--admin-muted);text-align:center;font-size:var(--admin-font-sm);line-height:1.5;
}
.reorder-hint{margin:0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.nav-editor{padding:14px;display:grid;align-content:start;gap:10px}
.editor-tip{margin:0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.45}
.editor-form{display:grid;gap:12px}
.personal-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.editor-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:4px}
.cat-dialog{padding-bottom:4px}
.cat-hint{margin:0 0 12px;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.5}
@media(max-width:1100px){
  .nav-page{grid-template-columns:1fr;height:auto}
  .nav-locations{grid-template-columns:repeat(2,minmax(0,1fr))}
}
</style>
