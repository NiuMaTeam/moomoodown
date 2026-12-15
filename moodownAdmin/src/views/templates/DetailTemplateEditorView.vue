<script setup>
import { getCategoryPageConfig, getCategoryTree, saveCategoryPageConfig } from '@/api/categories'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'
import {
  defaultLayoutForTemplate,
  defaultTemplate,
  resolveDetailLayout,
  toFrontendDetailConfig,
  toPersistedDetailLayout,
  widgetGroups,
  widgetMap,
} from './config/widgetRegistry'
import TemplateCanvas from './components/TemplateCanvas.vue'
import WidgetLibrary from './components/WidgetLibrary.vue'
import WidgetPropertyPanel from './components/WidgetPropertyPanel.vue'
import { normalizeDetailTemplate } from '../categories/config/categoryTemplates'

const notification = useNotificationStore()

const configMode = ref('global')
const category = ref(null)
const selectedId = ref('')
const loadingCategories = ref(false)
const loadingLayout = ref(false)
const saving = ref(false)
const categoryOptions = ref([])
const activePageConfig = ref(null)
const activeDetailTemplate = ref('marketplace')

const regions = reactive(structuredClone(defaultTemplate))

const selectedWidget = computed(() =>
  [...regions.main, ...regions.sidebar].find(item => item.id === selectedId.value) || null
)

const categorySelectItems = computed(() =>
  categoryOptions.value.map(item => ({
    title: `${'　'.repeat(item.depth)}${item.name}`,
    value: item.id,
    raw: item,
  }))
)

const selectedCategoryMeta = computed(() =>
  categoryOptions.value.find(item => Number(item.id) === Number(category.value)) || null
)

function flattenCategories(nodes, depth = 0, out = []) {
  for (const node of nodes || []) {
    out.push({
      id: Number(node.id),
      name: node.name,
      slug: node.slug,
      depth,
      detail_template: normalizeDetailTemplate(node.detail_template || node.content_type || 'marketplace'),
      content_type: node.content_type,
      status: node.status,
    })
    if (Array.isArray(node.children) && node.children.length) {
      flattenCategories(node.children, depth + 1, out)
    }
  }
  return out
}

function applyRegions(next) {
  const layout = next || structuredClone(defaultTemplate)
  regions.main.splice(0, regions.main.length, ...(layout.main || []))
  regions.sidebar.splice(0, regions.sidebar.length, ...(layout.sidebar || []))
  selectedId.value = ''
}

function layoutMatchesTemplate(template, layout) {
  const allowed = {
    article: new Set(['resource-info', 'comments', 'toc']),
  }[template]
  if (!allowed) return true
  return [...(layout.main || []), ...(layout.sidebar || [])].every(widget => allowed.has(widget.type))
}

function createWidget(type) {
  return {
    id: `${type}-${Date.now()}-${Math.random().toString(16).slice(2)}`,
    type,
    title: widgetMap[type].title,
    visible: true,
    limit: 6,
    titleStyle: 'default',
  }
}

function addWidget(payload) {
  let source = payload.type
    ? widgetMap[payload.type]
    : widgetGroups.flatMap(group => group.items).find(item =>
      ![...regions.main, ...regions.sidebar].some(widget => widget.type === item.type)
    ) || widgetGroups[0].items[0]
  const region = payload.region || source.region
  const widget = createWidget(source.type)
  regions[region].splice(payload.index ?? regions[region].length, 0, widget)
  selectedId.value = widget.id
}

function moveWidget({ id, region, index, targetRegion, targetIndex }) {
  const source = regions[region]
  const sourceIndex = source.findIndex(item => item.id === id)
  if (sourceIndex < 0) return
  const [widget] = source.splice(sourceIndex, 1)
  const insertIndex = region === targetRegion && sourceIndex < targetIndex ? targetIndex - 1 : targetIndex
  regions[targetRegion].splice(Math.max(0, insertIndex), 0, widget)
  selectedId.value = id
}

function updateWidget(next) {
  for (const region of ['main', 'sidebar']) {
    const index = regions[region].findIndex(item => item.id === next.id)
    if (index >= 0) regions[region][index] = next
  }
}

function removeWidget(id) {
  for (const region of ['main', 'sidebar']) {
    const index = regions[region].findIndex(item => item.id === id)
    if (index >= 0) regions[region].splice(index, 1)
  }
  if (selectedId.value === id) selectedId.value = ''
}

function toggleWidgetVisible({ id, visible }) {
  for (const region of ['main', 'sidebar']) {
    const target = regions[region].find(item => item.id === id)
    if (!target) continue
    target.visible = Boolean(visible)
    selectedId.value = id
    return
  }
}

async function loadCategories() {
  loadingCategories.value = true
  try {
    const result = await getCategoryTree({ status: 1 })
    const items = result?.items || result || []
    categoryOptions.value = flattenCategories(items)
  } catch (error) {
    categoryOptions.value = []
    notification.error(getApiError(error, '分类列表加载失败'))
  } finally {
    loadingCategories.value = false
  }
}

async function loadCategoryLayout(categoryId) {
  if (!categoryId) return
  loadingLayout.value = true
  try {
    const pageConfig = await getCategoryPageConfig(categoryId)
    activePageConfig.value = pageConfig || {}
    const detailTemplate = pageConfig?.detail_template
      || selectedCategoryMeta.value?.detail_template
      || 'marketplace'
    activeDetailTemplate.value = normalizeDetailTemplate(detailTemplate || 'marketplace')

    const layout = resolveDetailLayout({
      ...pageConfig,
      detail_template: activeDetailTemplate.value,
    })
    applyRegions(layoutMatchesTemplate(activeDetailTemplate.value, layout)
      ? layout
      : defaultLayoutForTemplate(activeDetailTemplate.value))
  } catch (error) {
    activePageConfig.value = null
    activeDetailTemplate.value = normalizeDetailTemplate(selectedCategoryMeta.value?.detail_template || 'marketplace')
    applyRegions(defaultLayoutForTemplate(activeDetailTemplate.value))
    notification.error(getApiError(error, '分类详情布局加载失败'))
  } finally {
    loadingLayout.value = false
  }
}

function loadGlobalLayout() {
  activePageConfig.value = null
  activeDetailTemplate.value = 'marketplace'
  try {
    const raw = localStorage.getItem('moodown-detail-template-draft')
    if (raw) {
      const draft = JSON.parse(raw)
      if (draft?.scope === 'global' && draft?.detailConfig) {
        applyRegions(resolveDetailLayout({
          detail_template: 'marketplace',
          detail_config: {
            mainWidgets: draft.detailConfig.mainWidgets,
            sidebarWidgets: draft.detailConfig.sidebarWidgets,
          },
        }))
        return
      }
    }
  } catch {
    // ignore broken draft
  }
  applyRegions(structuredClone(defaultTemplate))
}

function resetTemplate() {
  if (configMode.value === 'category') {
    applyRegions(defaultLayoutForTemplate(activeDetailTemplate.value || 'marketplace'))
    notification.success(`已恢复「${activeDetailTemplate.value}」模板默认布局`)
    return
  }
  applyRegions(structuredClone(defaultTemplate))
  notification.success('已恢复全局默认布局')
}

function buildPayload() {
  return {
    scope: configMode.value,
    categoryId: configMode.value === 'category' ? category.value : null,
    detailTemplate: activeDetailTemplate.value,
    detailConfig: toFrontendDetailConfig(regions),
  }
}

async function saveTemplate() {
  if (saving.value) return

  if (configMode.value === 'global') {
    localStorage.setItem('moodown-detail-template-draft', JSON.stringify(buildPayload()))
    notification.success('全局详情模板已保存到本地（站点级全局配置接口待接入）')
    return
  }

  if (!category.value) {
    notification.warning('请先选择需要单独配置的分类')
    return
  }

  saving.value = true
  try {
    const current = activePageConfig.value || await getCategoryPageConfig(category.value)
    const layout = toPersistedDetailLayout(regions)
    const saved = await saveCategoryPageConfig(category.value, {
      list_template: current.list_template || undefined,
      detail_template: current.detail_template || activeDetailTemplate.value || undefined,
      reader_mode: current.reader_mode || undefined,
      content_mode: current.content_mode || undefined,
      load_mode: current.load_mode || 'pagination',
      page_size: current.page_size || 20,
      show_count: current.show_count ?? 1,
      allow_submit: current.allow_submit ?? 0,
      main_widgets: layout.main_widgets,
      sidebar_widgets: layout.sidebar_widgets,
    })
    activePageConfig.value = saved
    notification.success(`「${selectedCategoryMeta.value?.name || '分类'}」详情模板已保存`)
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

function previewTemplate() {
  if (!import.meta.env.DEV) {
    return notification.warning('生产环境预览需要后端签发一次性预览令牌')
  }
  const preview = encodeURIComponent(JSON.stringify(buildPayload()))
  const slug = selectedCategoryMeta.value?.slug || 'games'
  window.open(
    `http://localhost:3000/resource/${slug}/market-1?templatePreview=${preview}`,
    '_blank',
    'noopener,noreferrer'
  )
}

watch(configMode, (mode) => {
  if (mode === 'global') {
    category.value = null
    loadGlobalLayout()
    return
  }
  if (!category.value && categoryOptions.value.length) {
    category.value = categoryOptions.value[0].id
  } else if (category.value) {
    loadCategoryLayout(category.value)
  }
})

watch(category, (id) => {
  if (configMode.value !== 'category' || !id) return
  loadCategoryLayout(id)
})

onMounted(async () => {
  await loadCategories()
  loadGlobalLayout()
})
</script>

<template>
  <div class="template-editor-page">
    <VCard border class="editor-toolbar">
      <div class="toolbar-copy">
        <span>DETAIL TEMPLATE</span>
        <div>
          <h1>详情模板编辑器</h1>
          <small>
            <template v-if="configMode === 'category' && selectedCategoryMeta">
              当前：{{ selectedCategoryMeta.name }}
              · 详情模板 {{ activeDetailTemplate }}
              <template v-if="loadingLayout"> · 加载中…</template>
            </template>
            <template v-else>拖拽配置前台详情页的主内容与右侧小工具</template>
          </small>
        </div>
      </div>

      <div class="scope-settings">
        <VBtnToggle v-model="configMode" mandatory color="primary" density="compact" variant="outlined">
          <VBtn value="global">全局默认</VBtn>
          <VBtn value="category">分类配置</VBtn>
        </VBtnToggle>
        <VSelect
          v-if="configMode === 'category'"
          v-model="category"
          :items="categorySelectItems"
          :loading="loadingCategories || loadingLayout"
          label="选择分类"
          variant="outlined"
          density="compact"
          hide-details
          class="category-select"
          :disabled="!categorySelectItems.length"
          no-data-text="暂无启用中的分类"
        />
      </div>

      <div class="toolbar-actions">
        <VBtn variant="text" prepend-icon="mdi-restore" :disabled="loadingLayout" @click="resetTemplate">
          恢复默认
        </VBtn>
        <VBtn variant="outlined" prepend-icon="mdi-eye-outline" @click="previewTemplate">前台预览</VBtn>
        <VBtn
          color="primary"
          prepend-icon="mdi-content-save-outline"
          :loading="saving"
          :disabled="loadingLayout"
          @click="saveTemplate"
        >
          保存配置
        </VBtn>
      </div>
    </VCard>

    <div class="editor-workspace" :class="{ 'is-loading': loadingLayout }">
      <WidgetLibrary :detail-template="activeDetailTemplate" @add="addWidget" />
      <TemplateCanvas
        :regions="regions"
        :detail-template="activeDetailTemplate"
        :selected-id="selectedId"
        @add="addWidget"
        @select="selectedId = $event"
        @move="moveWidget"
        @remove="removeWidget"
        @visible="toggleWidgetVisible"
      />
      <WidgetPropertyPanel :widget="selectedWidget" @update="updateWidget" @remove="removeWidget" />
    </div>
  </div>
</template>

<style scoped>
.template-editor-page{display:flex;height:100%;min-height:0;padding:12px 0;gap:12px;overflow:hidden;flex-direction:column}.editor-toolbar{display:grid;min-height:72px;padding:9px 13px;grid-template-columns:minmax(230px,1fr) auto auto;align-items:center;gap:14px;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);flex:none}.toolbar-copy{display:flex;min-width:0;align-items:center;gap:11px}.toolbar-copy>span{padding:5px 7px;border-radius:5px;background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary));font-size:9px;font-weight:700;letter-spacing:.06em}.toolbar-copy>div{display:grid;min-width:0}.toolbar-copy h1{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}.toolbar-copy small{margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.scope-settings,.toolbar-actions{display:flex;align-items:center;gap:7px}.scope-settings :deep(.v-btn),.toolbar-actions :deep(.v-btn){font-size:var(--admin-font-sm);letter-spacing:0}.category-select{width:220px}.editor-workspace{display:grid;min-height:0;grid-template-columns:220px minmax(480px,1fr) 225px;gap:12px;flex:1}.editor-workspace.is-loading{opacity:.55;pointer-events:none}@media(max-width:1280px){.editor-toolbar{grid-template-columns:1fr auto}.scope-settings{grid-row:2}.toolbar-actions{grid-column:2;grid-row:1/3}.editor-workspace{grid-template-columns:200px minmax(450px,1fr) 210px}}@media(max-width:980px){.editor-toolbar{grid-template-columns:1fr}.scope-settings,.toolbar-actions{grid-column:auto;grid-row:auto}.editor-workspace{display:flex;overflow-y:auto;overscroll-behavior:contain;flex-direction:column;gap:10px}.editor-workspace>:nth-child(1){flex:none;height:148px;min-height:0;overflow:auto}.editor-workspace>:nth-child(2){flex:none;height:calc(100dvh - 320px);min-height:340px}.editor-workspace>:nth-child(3){flex:none;height:180px;min-height:0;overflow:auto}}
</style>
