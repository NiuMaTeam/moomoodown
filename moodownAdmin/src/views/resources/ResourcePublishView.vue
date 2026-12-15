<script setup>
import { useRoute, useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import { getCategoryTree } from '@/api/categories'
import { createResource, getResource, updateResource } from '@/api/resources'
import { getApiError } from '@/api/http'
import PublishCategoryPicker from './components/PublishCategoryPicker.vue'
import PublishFormFields from './components/PublishFormFields.vue'
import {
  ACCESS_TYPES,
  applyCategoryToForm,
  createEmptyResourceForm,
  groupCategoriesForPicker,
  hydrateResourceForm,
  resolvePublishProfile,
  slugify,
  toResourcePayload,
  validateResourceForm,
} from './config/resourceOptions'

const route = useRoute()
const router = useRouter()
const notification = useNotificationStore()

const form = reactive(createEmptyResourceForm())
const categoryTree = ref([])
const categoryFlat = ref([])
const selectedCategory = ref(null)
const profile = ref(null)
const showMore = ref(false)
const saving = ref(false)
const loadingCategories = ref(false)
const loadingDetail = ref(false)
const slugManual = ref(false)
const editSnapshot = ref(null)

const editId = computed(() => {
  const id = Number(route.params.id)
  return Number.isFinite(id) && id > 0 ? id : null
})
const isEdit = computed(() => Boolean(editId.value))
const pickerGroups = computed(() => groupCategoriesForPicker(categoryTree.value))
const needPrice = computed(() => form.accessType === 'paid' || form.downloadPricingEnabled)
const needPassword = computed(() => form.accessType === 'password')
const pageReady = computed(() => !loadingCategories.value && !loadingDetail.value)

watch(() => form.title, (value) => {
  if (!slugManual.value) form.slug = slugify(value)
})

function findCategory(id) {
  return categoryFlat.value.find((item) => Number(item.id) === Number(id)) || null
}

function flattenCategories(nodes, depth = 0, out = []) {
  for (const node of nodes || []) {
    out.push({
      id: node.id,
      name: node.name,
      slug: node.slug,
      depth,
      content_type: node.content_type,
      list_template: node.list_template,
      detail_template: node.detail_template,
      reader_mode: node.reader_mode,
      content_mode: node.content_mode,
      status: node.status,
      children: node.children,
    })
    if (Array.isArray(node.children) && node.children.length) {
      flattenCategories(node.children, depth + 1, out)
    }
  }
  return out
}

function selectCategory(category, { syncQuery = true } = {}) {
  const raw = findCategory(category.id) || category
  const nextProfile = resolvePublishProfile(raw)
  selectedCategory.value = raw
  profile.value = nextProfile
  applyCategoryToForm(form, raw, nextProfile)
  if (syncQuery && !isEdit.value) {
    router.replace({ query: { ...route.query, category: String(raw.id) } })
  }
}

function clearCategory() {
  if (isEdit.value) {
    router.push({ name: 'resources' })
    return
  }
  selectedCategory.value = null
  profile.value = null
  Object.assign(form, createEmptyResourceForm())
  slugManual.value = false
  showMore.value = false
  const query = { ...route.query }
  delete query.category
  router.replace({ query })
}

function applyHydratedCategory(categoryHint) {
  if (!categoryHint?.id) return
  const found = findCategory(categoryHint.id)
  const raw = found || categoryHint
  const nextProfile = resolvePublishProfile(raw)
  selectedCategory.value = raw
  profile.value = nextProfile
  applyCategoryToForm(form, raw, nextProfile)
}

async function loadCategories() {
  loadingCategories.value = true
  try {
    const result = await getCategoryTree({ status: 1 })
    categoryTree.value = Array.isArray(result) ? result : (result?.items || [])
    categoryFlat.value = flattenCategories(categoryTree.value)
  } catch (error) {
    notification.error(getApiError(error, '分类加载失败'))
  } finally {
    loadingCategories.value = false
  }
}

async function loadDetail() {
  if (!editId.value) {
    editSnapshot.value = null
    return
  }
  loadingDetail.value = true
  try {
    const detail = await getResource(editId.value)
    editSnapshot.value = detail
    const { categoryHint } = hydrateResourceForm(form, detail)
    slugManual.value = Boolean(form.slug)
    showMore.value = Boolean(form.seoTitle || form.seoKeywords || form.slug)
    applyHydratedCategory(categoryHint)
  } catch (error) {
    notification.error(getApiError(error, '资源加载失败'))
    await router.replace({ name: 'resources' })
  } finally {
    loadingDetail.value = false
  }
}

async function bootstrap() {
  await loadCategories()
  if (isEdit.value) {
    await loadDetail()
    return
  }
  const qid = route.query.category
  if (qid) {
    const found = findCategory(qid)
    if (found) selectCategory(found)
  }
}

onMounted(bootstrap)

watch(editId, async (id, prev) => {
  if (id === prev) return
  Object.assign(form, createEmptyResourceForm())
  selectedCategory.value = null
  profile.value = null
  slugManual.value = false
  showMore.value = false
  if (id) {
    if (!categoryFlat.value.length) await loadCategories()
    await loadDetail()
    return
  }
  editSnapshot.value = null
  const qid = route.query.category
  if (qid) {
    const found = findCategory(qid)
    if (found) selectCategory(found)
  }
})

watch(() => route.query.category, (id) => {
  if (isEdit.value) return
  if (!id) {
    if (selectedCategory.value) clearCategory()
    return
  }
  if (Number(selectedCategory.value?.id) === Number(id)) return
  const found = findCategory(id)
  if (found) selectCategory(found)
})

async function save(status) {
  if (!profile.value) {
    notification.error('请先选择分类')
    return
  }
  const message = validateResourceForm(form, profile.value)
  if (message) {
    notification.error(message)
    return
  }
  form.publishAction = status
  saving.value = true
  try {
    const payload = toResourcePayload(form, profile.value)
    const result = isEdit.value
      ? await updateResource(editId.value, payload)
      : await createResource(payload)
    const tip = status === 2 ? (isEdit.value ? '已更新并发布' : '发布成功') : '草稿已保存'
    notification.success(`${tip}（${result?.resource_no || `#${result?.id || editId.value}`}）`)

    if (!isEdit.value && profile.value.detailTemplate === 'serial' && result?.id) {
      await router.push({ name: 'resource-serial-chapters', params: { id: result.id } })
      return
    }
    if (isEdit.value) {
      await router.push({ name: 'resources' })
      return
    }
    clearCategory()
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

function resetForm() {
  if (isEdit.value && editSnapshot.value) {
    const { categoryHint } = hydrateResourceForm(form, editSnapshot.value)
    slugManual.value = Boolean(form.slug)
    applyHydratedCategory(categoryHint)
    return
  }
  const category = selectedCategory.value
  Object.assign(form, createEmptyResourceForm())
  slugManual.value = false
  showMore.value = false
  if (category && profile.value) {
    applyCategoryToForm(form, category, profile.value)
  }
}
</script>

<template>
  <div class="publish-page">
    <div v-if="!pageReady" class="publish-loading">
      <VProgressCircular indeterminate color="primary" size="32" />
      <span>{{ isEdit ? '加载资源…' : '加载分类…' }}</span>
    </div>

    <PublishCategoryPicker
      v-else-if="!selectedCategory"
      :groups="pickerGroups"
      :loading="loadingCategories"
      @select="selectCategory"
    />

    <div v-else class="publish-layout">
      <section class="publish-main">
        <header class="publish-head">
          <div>
            <button type="button" class="back-btn" @click="clearCategory">
              <VIcon icon="mdi-arrow-left" size="16" />
              {{ isEdit ? '返回列表' : '重选分类' }}
            </button>
            <h2>{{ isEdit ? '编辑' : '发布' }} · {{ selectedCategory.name }}</h2>
            <p>
              {{ profile.label }}
              <template v-if="profile.readerMode"> · 阅读器 {{ profile.readerMode }}</template>
              <template v-if="isEdit"> · #{{ editId }}</template>
            </p>
          </div>
        </header>

        <div class="publish-stack">
          <PublishFormFields
            v-model="form"
            :profile="profile"
            :show-more="showMore"
            @update:show-more="showMore = $event"
          />
        </div>
      </section>

      <aside class="publish-side">
        <VCard border class="side-card" elevation="0">
          <h3>发布设置</h3>

          <VSelect
            v-model="form.accessType"
            :items="ACCESS_TYPES"
            label="访问方式"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
          <VTextField
            v-if="needPrice"
            v-model.number="form.price"
            type="number"
            min="0"
            step="0.01"
            :label="form.downloadPricingEnabled ? '游客现金下载价（元）' : '价格（元）'"
            prefix="¥"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
          <div v-if="form.allowDownload" class="download-pricing">
            <div class="download-pricing__head">
              <div><strong>下载收费</strong><span>按用户身份提供现金或积分入口</span></div>
              <VSwitch v-model="form.downloadPricingEnabled" color="primary" density="compact" hide-details />
            </div>
            <template v-if="form.downloadPricingEnabled">
              <VAlert type="info" variant="tonal" density="compact">
                游客展示现金下载价；登录用户可使用积分兑换。两种方式成功后都会生成永久下载授权。
              </VAlert>
              <VSwitch v-model="form.vipPointsEnabled" color="primary" density="compact" hide-details label="登录用户可用积分下载" />
              <VSwitch v-model="form.vipCashAllowed" color="primary" density="compact" hide-details label="登录用户同时允许现金购买" />
            </template>
          </div>
          <VTextField
            v-if="needPassword"
            v-model="form.accessPassword"
            label="访问密码"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
            autocomplete="off"
          />
          <VTextField
            v-if="!form.downloadPricingEnabled || form.vipPointsEnabled"
            v-model.number="form.pointsPrice"
            type="number"
            min="0"
            step="1"
            :label="form.downloadPricingEnabled ? '登录用户积分下载价' : '积分价'"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />

          <div class="switch-list">
            <VSwitch v-model="form.allowDownload" color="primary" density="compact" hide-details label="允许下载" />
            <VSwitch v-model="form.allowPreview" color="primary" density="compact" hide-details label="允许预览" />
            <VSwitch v-model="form.allowComment" color="primary" density="compact" hide-details label="允许评论" />
            <VSwitch v-model="form.isOriginal" color="primary" density="compact" hide-details label="原创" />
            <VSwitch v-model="form.isFeatured" color="primary" density="compact" hide-details label="推荐" />
            <VSwitch v-model="form.isTop" color="primary" density="compact" hide-details label="置顶" />
          </div>

          <div class="side-actions">
            <VBtn variant="outlined" block :disabled="saving" @click="resetForm">
              {{ isEdit ? '还原' : '清空' }}
            </VBtn>
            <VBtn variant="tonal" block :loading="saving" @click="save(0)">存草稿</VBtn>
            <VBtn color="primary" block :loading="saving" prepend-icon="mdi-send-outline" @click="save(2)">
              {{ isEdit ? '保存发布' : '发布' }}
            </VBtn>
            <VBtn
              v-if="isEdit && profile.detailTemplate === 'serial'"
              variant="text"
              block
              prepend-icon="mdi-book-open-page-variant-outline"
              @click="router.push({ name: 'resource-serial-chapters', params: { id: editId } })"
            >
              章节管理
            </VBtn>
          </div>
        </VCard>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.publish-page{
  height:100%;
  min-height:0;
  padding:12px 0 0;
  overflow:auto;
}
.publish-loading{
  display:flex;align-items:center;justify-content:center;gap:10px;min-height:240px;
  color:var(--admin-muted);font-size:var(--admin-font-sm);
}
.publish-layout{
  display:grid;
  grid-template-columns:minmax(0,1fr) 280px;
  gap:14px;
  height:100%;
  min-height:0;
}
.download-pricing{display:grid;gap:10px;padding:12px;border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));border-radius:10px}
.download-pricing__head{display:flex;align-items:center;justify-content:space-between;gap:10px}
.download-pricing__head>div{display:grid;gap:2px}.download-pricing__head strong{font-size:13px}.download-pricing__head span{color:var(--admin-muted);font-size:11px}
.publish-main{
  display:flex;
  flex-direction:column;
  min-width:0;
  min-height:0;
  overflow:hidden;
  border:1px solid var(--admin-border);
  border-radius:12px;
  background:rgb(var(--v-theme-surface));
}
.publish-head{
  flex:none;
  padding:14px 16px 0;
}
.back-btn{
  display:inline-flex;align-items:center;gap:4px;margin-bottom:8px;padding:0;border:0;background:transparent;
  color:rgb(var(--v-theme-primary));font-size:var(--admin-font-xs);cursor:pointer;
}
.publish-head h2{
  margin:0;
  color:var(--admin-heading);
  font-size:var(--admin-font-lg);
  font-weight:650;
}
.publish-head p{
  margin:4px 0 0;
  color:var(--admin-muted);
  font-size:var(--admin-font-xs);
}
.publish-stack{
  display:grid;
  gap:14px;
  flex:1;
  min-height:0;
  padding:14px 16px 18px;
  overflow-y:auto;
  overscroll-behavior:contain;
}
.publish-side{min-width:0;min-height:0;overflow:hidden}
.side-card{
  display:grid;gap:12px;height:100%;min-height:0;padding:16px;align-content:start;
  border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));overflow-y:auto;
}
.side-card h3{margin:0 0 2px;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:650}
.switch-list{display:grid;gap:2px}
.side-actions{display:grid;gap:8px;margin-top:8px}
@media(max-width:960px){
  .publish-page{height:auto;overflow:visible}
  .publish-layout{grid-template-columns:1fr;height:auto}
  .publish-main,.publish-stack,.side-card{overflow:visible}
}
</style>
