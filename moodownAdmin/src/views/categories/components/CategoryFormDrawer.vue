<script setup>
import {
  CONTENT_TYPE_DEFAULTS,
  contentModes,
  defaultContentMode,
  defaultReaderMode,
  defaultsForContentType,
  detailTemplateTitle,
  detailTemplates,
  listTemplates,
  loadModes,
  normalizeDetailTemplate,
  normalizeListTemplate,
  recommendDetailForList,
  recommendedDetailsForList,
  readerTemplates,
} from '../config/categoryTemplates'
import TemplateOptionGrid from './TemplateOptionGrid.vue'

const props = defineProps({
  modelValue: Boolean,
  category: { type: Object, default: null },
  parentOptions: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue', 'save'])
const formRef = ref()
const tab = ref('basic')
const saving = ref(false)
/** 打开抽屉灌数据时跳过联动，避免覆盖已有配置 */
const hydrating = ref(false)

const contentTypes = [
  { title: '商城资源', value: 'marketplace' },
  { title: '图片画廊', value: 'gallery' },
  { title: '连载内容', value: 'serial' },
  { title: '文章内容', value: 'article' },
  { title: '社区帖子', value: 'forum' },
]
const searchFieldOptions = [
  { title: '标题', value: 'title' },
  { title: '副标题', value: 'subtitle' },
  { title: '摘要', value: 'summary' },
  { title: '作者', value: 'author' },
  { title: '标签', value: 'tags' },
]
const searchSortOptions = [
  { title: '最新发布', value: 'latest' },
  { title: '最早发布', value: 'oldest' },
  { title: '推荐优先', value: 'featured' },
  { title: '价格从低到高', value: 'price_asc' },
  { title: '价格从高到低', value: 'price_desc' },
]
const defaults = () => ({
  id: null,
  name: '',
  slug: '',
  parentId: null,
  contentType: 'marketplace',
  description: '',
  status: true,
  sort: 0,
  listTemplate: 'marketplace',
  detailTemplate: 'marketplace',
  readerMode: '',
  contentMode: '',
  loadMode: 'pagination',
  pageSize: 20,
  showCount: true,
  allowSubmit: false,
  searchEnabled: true,
  searchPlaceholder: '',
  searchFields: ['title', 'summary'],
  searchSorts: ['latest', 'featured'],
  searchDefaultSort: 'latest',
  searchIncludeChildren: false,
  seoTitle: '',
  seoKeywords: '',
  seoDescription: '',
  isNavigation: true,
  isFeatured: false,
})
const form = reactive(defaults())
const rules = {
  required: value => Boolean(String(value || '').trim()) || '此项不能为空',
  slug: value => !value || /^[a-z0-9-]+$/.test(value) || '只能使用小写字母、数字和连字符',
}

const needSerialReader = computed(() => form.detailTemplate === 'serial' || form.contentType === 'serial')
const recommendedDetails = computed(() => recommendedDetailsForList(form.listTemplate))
const recommendedDetailHint = computed(() => {
  const preferred = recommendDetailForList(form.listTemplate)
  const title = detailTemplateTitle(preferred)
  return `已按列表模板推荐「${title}」，也可手动改选`
})

function applySerialDefaults() {
  if (form.detailTemplate === 'serial') {
    if (!form.readerMode) form.readerMode = defaultReaderMode('serial', form.contentType) || 'novel'
    form.contentMode = form.contentMode || defaultContentMode(form.readerMode)
  } else {
    form.readerMode = ''
    form.contentMode = ''
  }
}

function applyContentTypeDefaults(contentType) {
  const preset = defaultsForContentType(contentType)
  form.listTemplate = preset.listTemplate
  form.detailTemplate = preset.detailTemplate
  form.readerMode = preset.readerMode
  form.contentMode = preset.contentMode
  form.loadMode = preset.loadMode
  form.pageSize = preset.pageSize
  applySerialDefaults()
}

function applyListTemplateDefaults(listTemplate) {
  form.detailTemplate = recommendDetailForList(listTemplate)
  applySerialDefaults()
  const listKey = normalizeListTemplate(listTemplate)
  const preset = Object.values(CONTENT_TYPE_DEFAULTS).find((item) => item.listTemplate === listKey)
  if (preset?.pageSize && !form.id) {
    form.loadMode = preset.loadMode
    form.pageSize = preset.pageSize
  }
}

watch(() => props.modelValue, (value) => {
  if (!value) return
  hydrating.value = true
  const next = { ...defaults(), ...(props.category || {}) }
  next.listTemplate = normalizeListTemplate(next.listTemplate)
  next.detailTemplate = normalizeDetailTemplate(next.detailTemplate || next.contentType)
  if (next.detailTemplate === 'serial') {
    next.readerMode = next.readerMode || defaultReaderMode(next.detailTemplate, next.contentType)
    next.contentMode = next.contentMode || defaultContentMode(next.readerMode)
  } else {
    next.readerMode = ''
    next.contentMode = ''
  }
  Object.assign(form, next)
  tab.value = 'basic'
  nextTick(() => { hydrating.value = false })
}, { immediate: true })

watch(() => form.name, (value) => {
  if (!form.id && !form.slug) {
    form.slug = String(value || '').trim().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')
  }
})

watch(() => form.contentType, (value) => {
  if (hydrating.value) return
  applyContentTypeDefaults(value)
})

watch(() => form.listTemplate, (value) => {
  if (hydrating.value) return
  applyListTemplateDefaults(value)
})

watch(() => form.detailTemplate, (value) => {
  if (hydrating.value) return
  if (value === 'serial') {
    if (!form.readerMode) form.readerMode = 'novel'
    if (!form.contentMode) form.contentMode = defaultContentMode(form.readerMode)
  } else {
    form.readerMode = ''
    form.contentMode = ''
  }
})

watch(() => form.readerMode, (value) => {
  if (hydrating.value) return
  if (form.detailTemplate !== 'serial') return
  if (value === 'video') form.contentMode = 'episodes'
  else if (form.contentMode === 'episodes' && value !== 'video') form.contentMode = 'chapters'
})

async function submit() {
  const result = await formRef.value?.validate()
  if (!result?.valid) {
    tab.value = 'basic'
    return
  }
  if (needSerialReader.value && !form.readerMode) {
    tab.value = 'template'
    return
  }
  saving.value = true
  await new Promise(resolve => setTimeout(resolve, 200))
  emit('save', { ...form })
  saving.value = false
  emit('update:modelValue', false)
}
</script>

<template>
  <VDialog
    :model-value="modelValue"
    content-class="category-form-dialog"
    width="720"
    max-width="100%"
    location="right"
    transition="slide-x-reverse-transition"
    :z-index="3200"
    scrollable
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <VCard class="category-form admin-form" rounded="0">
      <header class="form-header">
        <div>
          <h2>{{ category ? '编辑分类' : '新建分类' }}</h2>
          <p>选内容类型或列表模板时，会自动匹配推荐的详情 / 阅读器。</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VTabs v-model="tab" color="primary" density="compact" class="form-tabs">
        <VTab value="basic">基础信息</VTab>
        <VTab value="template">模板配置</VTab>
        <VTab value="loading">加载与权限</VTab>
        <VTab value="search">分类搜索</VTab>
        <VTab value="seo">SEO 设置</VTab>
      </VTabs>
      <VDivider />
      <VForm ref="formRef" class="form-scroll">
        <VWindow v-model="tab">
          <VWindowItem value="basic">
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-folder-cog-outline" />
                <div><h3>分类信息</h3><p>分类名称、访问路径和层级关系。</p></div>
              </div>
              <div class="form-grid">
                <VTextField v-model="form.name" class="identity-field" label="分类名称" placeholder="例如：游戏资源" variant="outlined" density="comfortable" persistent-hint hint=" " :rules="[rules.required]" />
                <VTextField v-model="form.slug" class="identity-field slug-field" label="分类标识" placeholder="例如：games" variant="outlined" density="comfortable" persistent-hint hint=" " :rules="[rules.slug]">
                  <template #prepend-inner><span class="slug-prefix">/category/</span></template>
                </VTextField>
                <VSelect v-model="form.contentType" :items="contentTypes" label="内容类型" variant="outlined" density="comfortable" hint="切换后会自动套用推荐模板组合" persistent-hint />
                <VSelect v-model="form.parentId" :items="parentOptions" item-title="name" item-value="id" label="父级分类" clearable variant="outlined" density="comfortable" />
                <VTextarea v-model="form.description" label="分类说明" placeholder="用于后台备注和前台分类介绍" variant="outlined" rows="3" auto-grow class="span-2" />
              </div>
            </section>
            <VDivider />
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-tune-variant" />
                <div><h3>发布设置</h3><p>控制分类状态和前台排序。</p></div>
              </div>
              <div class="inline-settings">
                <div>
                  <VSwitch v-model="form.status" label="启用分类" color="primary" density="compact" hide-details />
                  <VSwitch v-model="form.isNavigation" label="允许加入导航" color="primary" density="compact" hide-details />
                  <p class="field-note">前台导航图标请到「菜单管理」统一设置，分类不再单独配置图标。</p>
                </div>
                <VTextField v-model.number="form.sort" type="number" label="排序值" min="0" variant="outlined" density="compact" hide-details />
              </div>
            </section>
          </VWindowItem>

          <VWindowItem value="template">
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-view-grid-outline" />
                <div><h3>列表页模板</h3><p>决定该分类下资源的列表呈现方式。</p></div>
              </div>
              <TemplateOptionGrid v-model="form.listTemplate" :items="listTemplates" />
            </section>
            <VDivider />
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-file-document-outline" />
                <div>
                  <h3>详情页模板</h3>
                  <p>{{ recommendedDetailHint }}</p>
                </div>
              </div>
              <TemplateOptionGrid
                v-model="form.detailTemplate"
                :items="detailTemplates"
                :recommended="recommendedDetails"
              />
            </section>
            <template v-if="needSerialReader">
              <VDivider />
              <section class="form-section">
                <div class="section-heading">
                  <VIcon icon="mdi-book-open-variant" />
                  <div><h3>阅读器模板</h3><p>小说选文字、漫画选漫画、动漫选视频；会同步目录展示方式。</p></div>
                </div>
                <TemplateOptionGrid
                  v-model="form.readerMode"
                  :items="readerTemplates"
                  :recommended="[form.readerMode || 'novel']"
                />
                <VSelect
                  v-model="form.contentMode"
                  :items="contentModes"
                  label="目录展示"
                  variant="outlined"
                  density="comfortable"
                  hide-details="auto"
                />
              </section>
            </template>
          </VWindowItem>

          <VWindowItem value="loading">
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-loading" />
                <div><h3>列表加载</h3><p>设置资源加载方式和单次获取数量。</p></div>
              </div>
              <div class="form-grid">
                <VSelect v-model="form.loadMode" :items="loadModes" label="加载方式" variant="outlined" density="comfortable" />
                <VTextField v-model.number="form.pageSize" type="number" label="每页数量" min="5" max="100" suffix="项" variant="outlined" density="comfortable" />
              </div>
            </section>
            <VDivider />
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-shield-account-outline" />
                <div><h3>内容权限</h3><p>控制前台统计信息和用户投稿入口。</p></div>
              </div>
              <div class="switch-list">
                <VSwitch v-model="form.showCount" label="显示分类资源数量" color="primary" density="compact" hide-details />
                <VSwitch v-model="form.allowSubmit" label="允许用户向此分类投稿" color="primary" density="compact" hide-details />
              </div>
            </section>
          </VWindowItem>

          <VWindowItem value="search">
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-magnify" />
                <div><h3>分类内搜索</h3><p>只检索当前分类；可选择是否包含下级分类。</p></div>
              </div>
              <div class="switch-list">
                <VSwitch v-model="form.searchEnabled" label="启用该分类搜索" color="primary" density="compact" hide-details />
                <VSwitch v-model="form.searchIncludeChildren" label="同时搜索子分类" color="primary" density="compact" hide-details :disabled="!form.searchEnabled" />
              </div>
              <VTextField v-model="form.searchPlaceholder" label="搜索框提示文字" :placeholder="`例如：搜索${form.name || '当前分类'}的标题、作者或标签`" variant="outlined" density="comfortable" :disabled="!form.searchEnabled" />
            </section>
            <VDivider />
            <section class="form-section">
              <div class="section-heading"><VIcon icon="mdi-text-search" /><div><h3>检索范围</h3><p>付费隐藏正文不会参与搜索，防止内容泄露。</p></div></div>
              <VSelect v-model="form.searchFields" :items="searchFieldOptions" label="搜索字段" multiple chips closable-chips variant="outlined" density="comfortable" :disabled="!form.searchEnabled" />
            </section>
            <VDivider />
            <section class="form-section">
              <div class="section-heading"><VIcon icon="mdi-sort" /><div><h3>结果排序</h3><p>配置前台允许切换的排序方式及默认项。</p></div></div>
              <VSelect v-model="form.searchSorts" :items="searchSortOptions" label="可用排序" multiple chips closable-chips variant="outlined" density="comfortable" :disabled="!form.searchEnabled" />
              <VSelect v-model="form.searchDefaultSort" :items="searchSortOptions.filter(item => form.searchSorts.includes(item.value))" label="默认排序" variant="outlined" density="comfortable" :disabled="!form.searchEnabled" />
            </section>
          </VWindowItem>

          <VWindowItem value="seo">
            <section class="form-section">
              <div class="section-heading">
                <VIcon icon="mdi-search-web" />
                <div><h3>搜索引擎信息</h3><p>留空时自动使用分类名称和说明。</p></div>
              </div>
              <div class="form-grid">
                <VTextField v-model="form.seoTitle" label="SEO 标题" counter="60" maxlength="60" variant="outlined" class="span-2" />
                <VTextField v-model="form.seoKeywords" label="关键词" placeholder="使用英文逗号分隔" variant="outlined" class="span-2" />
                <VTextarea v-model="form.seoDescription" label="页面描述" counter="160" maxlength="160" rows="4" variant="outlined" class="span-2" />
              </div>
            </section>
          </VWindowItem>
        </VWindow>
      </VForm>
      <VDivider />
      <footer class="form-footer">
        <span>保存后配置将应用到该分类的前台列表和详情页。</span>
        <div>
          <VBtn variant="text" @click="$emit('update:modelValue', false)">取消</VBtn>
          <VBtn color="primary" :loading="saving" prepend-icon="mdi-content-save-outline" @click="submit">保存分类</VBtn>
        </div>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.category-form{display:flex;height:100dvh;background:rgb(var(--v-theme-surface));flex-direction:column}
.form-header{display:flex;min-height:92px;padding:17px 20px;align-items:center;justify-content:space-between;flex:none}
.form-header h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.form-header p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.form-tabs{height:44px;padding-inline:12px;flex:none}
.form-tabs :deep(.v-tab){font-size:var(--admin-font-sm);font-weight:500;letter-spacing:0}
.form-scroll{min-height:0;flex:1;overflow-y:auto;scrollbar-width:thin;scrollbar-color:transparent transparent}
.form-scroll:hover{scrollbar-color:rgba(var(--v-theme-on-surface),.22) transparent}
.form-section{display:grid;padding:20px;gap:16px}
.section-heading{display:flex;align-items:flex-start;gap:10px}
.section-heading>.v-icon{margin-top:1px;color:rgb(var(--v-theme-primary))}
.section-heading h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.section-heading p{margin:3px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 14px}
.span-2{grid-column:1/-1}
.inline-settings{display:grid;grid-template-columns:1fr 160px;align-items:start;gap:16px}
.field-note{margin:2px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.45}
.switch-list{display:grid;gap:6px}
.form-section :deep(.v-label),.form-section :deep(.v-field__input){font-size:var(--admin-font-sm)}
.form-grid>.v-input{min-width:0;align-self:start}
.identity-field{margin-bottom:8px}
.identity-field :deep(.v-messages){min-height:18px;padding-top:3px;font-size:var(--admin-font-xs)}
.slug-field :deep(.v-field__prepend-inner){padding-top:0;align-items:center}
.slug-prefix{display:inline-flex;height:100%;align-items:center;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1;white-space:nowrap}
.slug-field :deep(input){min-width:0;padding-left:5px}
.form-footer{display:flex;min-height:70px;padding:12px 20px;align-items:center;justify-content:space-between;gap:15px;background:rgb(var(--v-theme-surface));flex:none}
.form-footer>span{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.form-footer>div{display:flex;gap:8px}
.form-footer :deep(.v-btn){font-size:var(--admin-font-sm);font-weight:500;letter-spacing:0}
@media(max-width:640px){.form-grid{grid-template-columns:1fr}.span-2{grid-column:auto}.inline-settings{grid-template-columns:1fr}.form-footer>span{display:none}.form-footer>div{width:100%}.form-footer .v-btn{flex:1}}
</style>
