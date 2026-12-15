<script setup>
import { useRoute, useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import {
  createResourceChapter,
  deleteResourceChapter,
  getResourceChapters,
  importResourceChapters,
  updateResourceChapterAccess,
} from '@/api/resources'
import { getApiError } from '@/api/http'
import { serialTypeLabel } from './config/resourceOptions'

const route = useRoute()
const router = useRouter()
const notification = useNotificationStore()

const resourceId = computed(() => Number(route.params.id))
const loading = ref(false)
const importing = ref(false)
const overview = ref(null)
const manualOpen = ref(false)
const savingManual = ref(false)
const deleteTarget = ref(null)
const deleting = ref(false)
const accessOpen = ref(false)
const savingAccess = ref(false)
const accessForm = reactive({ free_count: 1, access_type: 'paid', price: 0, points_price: 0 })
const manualForm = reactive({
  title: '',
  chapter_no: null,
  access_type: 'free',
})

const chapters = computed(() => overview.value?.chapters || [])
const candidates = computed(() => overview.value?.candidates || [])
const serial = computed(() => overview.value?.serial || null)
const resource = computed(() => overview.value?.resource || null)
const hasPackage = computed(() => Boolean(
  overview.value?.package?.has_source
  || overview.value?.package?.has_directories,
))
const importHint = computed(() => overview.value?.import_hint || '')
const unitLabel = computed(() => (serial.value?.serial_type === 'anime' ? '剧集' : '章节'))

async function load(showFeedback = false) {
  loading.value = true
  try {
    overview.value = await getResourceChapters(resourceId.value)
    if (showFeedback) notification.success('已刷新')
  } catch (error) {
    notification.error(getApiError(error, '章节信息加载失败'))
  } finally {
    loading.value = false
  }
}

async function runImport() {
  importing.value = true
  try {
    const result = await importResourceChapters(resourceId.value)
    overview.value = {
      ...(overview.value || {}),
      chapters: result.chapters || [],
      serial: result.serial || overview.value?.serial,
    }
    notification.success(
      result.imported > 0
        ? `已导入 ${result.imported} ${unitLabel.value}${result.skipped ? `，跳过 ${result.skipped}` : ''}`
        : (result.skipped ? '没有新内容可导入' : '未导入'),
    )
    await load()
  } catch (error) {
    notification.error(getApiError(error, '导入失败'))
  } finally {
    importing.value = false
  }
}

function openManual() {
  manualForm.title = ''
  manualForm.chapter_no = null
  manualForm.access_type = 'free'
  manualOpen.value = true
}

async function saveManual() {
  if (!manualForm.title.trim()) {
    notification.error('请填写标题')
    return
  }
  savingManual.value = true
  try {
    await createResourceChapter(resourceId.value, {
      title: manualForm.title.trim(),
      chapter_no: manualForm.chapter_no || undefined,
      access_type: manualForm.access_type,
      status: 2,
    })
    manualOpen.value = false
    notification.success('已补录')
    await load()
  } catch (error) {
    notification.error(getApiError(error, '添加失败'))
  } finally {
    savingManual.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  deleting.value = true
  try {
    await deleteResourceChapter(resourceId.value, deleteTarget.value.id)
    deleteTarget.value = null
    notification.success('已删除')
    await load()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  } finally {
    deleting.value = false
  }
}

async function saveAccessRule() {
  savingAccess.value = true
  try {
    const result = await updateResourceChapterAccess(resourceId.value, accessForm)
    overview.value = { ...(overview.value || {}), chapters: result.chapters || chapters.value }
    accessOpen.value = false
    notification.success(`已更新 ${result.updated || 0} 章，前 ${result.free_count || 0} 章免费`)
  } catch (error) {
    notification.error(getApiError(error, '收费规则保存失败'))
  } finally {
    savingAccess.value = false
  }
}

function openAccessSettings() {
  let freeCount = 0
  for (const chapter of chapters.value) {
    if (chapter.access_type !== 'free' && Number(chapter.is_preview) !== 1) break
    freeCount += 1
  }
  const restricted = chapters.value.find(chapter => chapter.access_type === 'paid' || chapter.access_type === 'member')
  accessForm.free_count = freeCount
  accessForm.access_type = restricted?.access_type || 'paid'
  accessForm.price = Number(restricted?.price || 0)
  accessForm.points_price = Number(restricted?.points_price || 0)
  accessOpen.value = true
}

onMounted(load)
</script>

<template>
  <div class="chapters-page">
    <header class="chapters-head">
      <div>
        <VBtn
          variant="text"
          size="small"
          prepend-icon="mdi-arrow-left"
          class="back-btn"
          @click="router.push({ name: 'resources' })"
        >
          返回列表
        </VBtn>
        <h2>{{ resource?.title || `作品 #${resourceId}` }} · {{ unitLabel }}管理</h2>
        <p>
          <template v-if="importHint">{{ importHint }}</template>
          <template v-else>
            从压缩包内常用文件识别{{ unitLabel }}；手动补录仅用于个别缺失项。
          </template>
          <template v-if="serial"> · {{ serialTypeLabel(serial.serial_type) }}</template>
        </p>
      </div>
      <div class="head-actions">
        <VBtn variant="outlined" prepend-icon="mdi-cash-multiple" :disabled="!chapters.length" @click="openAccessSettings">批量设置章节收费</VBtn>
        <VBtn variant="tonal" :loading="loading" @click="load(true)">刷新</VBtn>
        <VBtn
          color="primary"
          variant="flat"
          :loading="importing"
          :disabled="!hasPackage || !candidates.length"
          prepend-icon="mdi-folder-arrow-left-outline"
          @click="runImport"
        >
          从目录导入（{{ candidates.length }}）
        </VBtn>
        <VBtn variant="outlined" prepend-icon="mdi-plus" @click="openManual">手动补一条</VBtn>
      </div>
    </header>

    <VAlert
      v-if="!loading && !hasPackage"
      type="info"
      variant="tonal"
      density="comfortable"
      class="chapter-notice mb-4"
    >
      尚未解析到可导入文件。请先在「编辑作品」中上传整本 .txt（或含 txt 的 zip / 漫画 pdf 包），保存后再回来导入。
      <VBtn
        class="ml-2"
        size="small"
        variant="text"
        @click="router.push({ name: 'resource-edit', params: { id: resourceId } })"
      >
        去上传
      </VBtn>
    </VAlert>

    <div v-if="loading && !overview" class="loading-box">
      <VProgressCircular indeterminate color="primary" size="28" />
      <span>加载中…</span>
    </div>

    <template v-else>
      <section v-if="candidates.length" class="panel">
        <div class="panel-head">
          <strong>可导入候选</strong>
          <small>共 {{ candidates.length }} 项（已导入过的会自动跳过）</small>
        </div>
        <ul class="candidate-list">
          <li v-for="item in candidates.slice(0, 40)" :key="item.relative_path">
            <VIcon :icon="item.node_type === 'directory' ? 'mdi-folder-outline' : 'mdi-file-outline'" size="16" />
            <span>{{ item.title }}</span>
            <small>{{ item.relative_path }}</small>
          </li>
        </ul>
        <p v-if="candidates.length > 40" class="more-hint">其余 {{ candidates.length - 40 }} 项导入时一并处理</p>
      </section>

      <section class="panel">
        <div class="panel-head">
          <strong>已入库 {{ unitLabel }}</strong>
          <small>{{ chapters.length }} 条</small>
        </div>
        <VTable v-if="chapters.length" density="comfortable" class="chapter-table">
          <thead>
            <tr>
              <th style="width:72px">序号</th>
              <th>标题</th>
              <th>来源</th>
              <th style="width:88px">状态</th>
              <th style="width:120px">收费</th>
              <th style="width:72px" />
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in chapters" :key="row.id">
              <td>{{ row.chapter_no }}</td>
              <td>
                <strong>{{ row.title }}</strong>
              </td>
              <td>
                <small v-if="row.is_manual">手动补录</small>
                <small v-else-if="row.source_path">{{ row.source_path }}</small>
                <small v-else>—</small>
              </td>
              <td>
                <VChip size="x-small" variant="tonal" :color="row.status === 2 ? 'success' : 'default'">
                  {{ row.status === 2 ? '已发布' : '草稿' }}
                </VChip>
              </td>
              <td>
                <VChip size="x-small" variant="tonal" :color="row.access_type === 'free' ? 'success' : 'warning'">
                  {{ row.access_type === 'free' ? '免费' : (row.access_type === 'member' ? '会员' : `付费 ${row.price || 0}`) }}
                </VChip>
              </td>
              <td class="text-end">
                <VBtn
                  icon="mdi-delete-outline"
                  size="x-small"
                  variant="text"
                  color="error"
                  @click="deleteTarget = row"
                />
              </td>
            </tr>
          </tbody>
        </VTable>
        <VEmptyState
          v-else
          class="admin-empty-state"
          icon="mdi-book-open-page-variant-outline"
          :title="`还没有${unitLabel}`"
          :text="hasPackage ? '点击上方「从目录导入」生成目录' : '请先上传章节压缩包'"
        />
      </section>
    </template>

    <VDialog v-model="manualOpen" width="440" max-width="calc(100vw - 28px)">
      <VCard>
        <VCardTitle>手动补一条{{ unitLabel }}</VCardTitle>
        <VCardText class="manual-form">
          <VTextField v-model="manualForm.title" label="标题" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField
            v-model.number="manualForm.chapter_no"
            type="number"
            label="序号（可空，默认顺延）"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
          <VSelect
            v-model="manualForm.access_type"
            :items="[
              { title: '免费', value: 'free' },
              { title: '付费', value: 'paid' },
              { title: '会员', value: 'member' },
            ]"
            label="访问方式"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn variant="text" @click="manualOpen = false">取消</VBtn>
          <VBtn color="primary" :loading="savingManual" @click="saveManual">添加</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog v-model="accessOpen" width="480" max-width="calc(100vw - 28px)">
      <VCard>
        <VCardTitle class="access-dialog-title">批量设置章节收费</VCardTitle>
        <VCardText class="manual-form">
          <VAlert type="info" variant="tonal" density="compact">按章节顺序设置：前 N 章免费，后续章节统一收费。新章节导入后可再次应用。</VAlert>
          <VTextField v-model.number="accessForm.free_count" type="number" min="0" label="前多少章免费" variant="outlined" density="comfortable" hide-details="auto" />
          <VSelect v-model="accessForm.access_type" :items="[{ title: '付费购买', value: 'paid' }, { title: '会员可读', value: 'member' }]" label="后续章节访问方式" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-if="accessForm.access_type === 'paid'" v-model.number="accessForm.price" type="number" min="0" step="0.01" label="每章现金价格" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-if="accessForm.access_type === 'paid'" v-model.number="accessForm.points_price" type="number" min="0" label="每章积分价格" variant="outlined" density="comfortable" hide-details="auto" />
        </VCardText>
        <VCardActions><VSpacer /><VBtn variant="text" @click="accessOpen = false">取消</VBtn><VBtn color="primary" :loading="savingAccess" @click="saveAccessRule">应用规则</VBtn></VCardActions>
      </VCard>
    </VDialog>

    <VDialog :model-value="Boolean(deleteTarget)" width="400" @update:model-value="(v) => !v && (deleteTarget = null)">
      <VCard>
        <VCardTitle>删除{{ unitLabel }}</VCardTitle>
        <VCardText>确认删除「{{ deleteTarget?.title }}」？</VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn variant="text" @click="deleteTarget = null">取消</VBtn>
          <VBtn color="error" :loading="deleting" @click="confirmDelete">删除</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.chapters-page{display:grid;gap:16px;padding:8px 0 28px}
.chapters-head{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:14px}
.chapters-head h2{margin:4px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650}
.chapters-head p{margin:6px 0 0;max-width:640px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.back-btn{margin-left:-8px}
.head-actions{display:flex;flex-wrap:wrap;gap:8px}
.loading-box{display:flex;align-items:center;gap:10px;padding:40px;color:var(--admin-muted)}
.panel{
  display:grid;gap:10px;padding:14px 16px;border:1px solid var(--admin-border);
  border-radius:12px;background:rgb(var(--v-theme-surface));
}
.panel-head{display:flex;align-items:baseline;gap:10px}
.panel-head strong{color:var(--admin-heading);font-size:var(--admin-font-md)}
.panel-head small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.candidate-list{margin:0;padding:0;list-style:none;display:grid;gap:6px;max-height:220px;overflow:auto}
.candidate-list li{
  display:grid;grid-template-columns:18px minmax(0,1fr) auto;align-items:center;gap:8px;
  padding:6px 8px;border-radius:8px;background:rgba(var(--v-theme-on-surface),.03);
  font-size:var(--admin-font-sm);
}
.candidate-list small{color:var(--admin-muted);font-size:var(--admin-font-xs);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:280px}
.more-hint{margin:0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.chapter-table strong{font-weight:600}
.chapter-table small{color:var(--admin-muted)}
.manual-form{display:grid;gap:12px;font-size:var(--admin-font-sm)}
.manual-form :deep(.v-alert){font-size:var(--admin-font-xs);line-height:1.55}
.manual-form :deep(.v-field),.manual-form :deep(.v-label){font-size:var(--admin-font-sm)}
.access-dialog-title{padding:18px 24px 10px;font-size:var(--admin-font-md);font-weight:650;line-height:1.4}
.chapter-notice{font-size:var(--admin-font-xs);line-height:1.6}
.chapter-notice :deep(.v-alert__content){font-size:inherit;line-height:inherit}
.chapter-notice :deep(.v-alert__prepend){margin-inline-end:8px}
.chapter-notice :deep(.v-alert__prepend .v-icon){font-size:16px}
.chapter-notice :deep(.v-btn__content){font-size:var(--admin-font-xs)}
</style>
