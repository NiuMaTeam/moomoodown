<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getSettingsByGroup, saveSettings } from '@/api/settings'
import { getApiError } from '@/api/http'

const notification = useNotificationStore()
const loading = ref(false)
const saving = ref(false)
const loaded = ref(false)

const sensitiveActions = [
  { title: '进入待审', value: 'pending' },
  { title: '标为违规', value: 'reject' },
  { title: '禁止提交', value: 'block' },
]

const defaults = () => ({
  'comment.enabled': true,
  'comment.require_review': true,
  'comment.sensitive_words': '',
  'comment.sensitive_action': 'pending',
  'comment.block_links': false,
  'comment.min_interval_seconds': 30,
  'comment.max_length': 1000,
  'comment.min_length': 2,
})

const form = reactive(defaults())
const snapshot = ref('')
const dirty = computed(() => loaded.value && JSON.stringify(form) !== snapshot.value)

function takeSnapshot() {
  snapshot.value = JSON.stringify(form)
}

async function load() {
  loading.value = true
  try {
    const result = await getSettingsByGroup('comment')
    const items = result?.items || []
    Object.assign(form, defaults())
    for (const item of items) {
      if (Object.prototype.hasOwnProperty.call(form, item.key)) {
        form[item.key] = item.value
      }
    }
    takeSnapshot()
    loaded.value = true
  } catch (error) {
    notification.error(getApiError(error, '评论设置加载失败'))
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    await saveSettings('comment', { ...form })
    takeSnapshot()
    notification.success('评论设置已保存')
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

function reset() {
  if (!snapshot.value) return
  Object.assign(form, JSON.parse(snapshot.value))
}

/* ---------------- 敏感词库（含 txt 导入） ---------------- */
const fileInput = ref(null)
const importInfo = ref('')

function splitWords(raw) {
  return String(raw || '')
    .split(/[\r\n,，;；]+/)
    .map((word) => word.trim())
    .filter(Boolean)
}

const wordCount = computed(() => new Set(splitWords(form['comment.sensitive_words'])).size)

function dedupeWords() {
  const seen = new Set()
  const list = []
  for (const word of splitWords(form['comment.sensitive_words'])) {
    if (seen.has(word)) continue
    seen.add(word)
    list.push(word)
  }
  form['comment.sensitive_words'] = list.join('\n')
}

function pickFile() {
  fileInput.value?.click()
}

async function onFileChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  try {
    const text = await file.text()
    const existed = splitWords(form['comment.sensitive_words'])
    const seen = new Set(existed)
    let added = 0
    for (const word of splitWords(text)) {
      if (seen.has(word)) continue
      seen.add(word)
      existed.push(word)
      added += 1
    }
    form['comment.sensitive_words'] = existed.join('\n')
    importInfo.value = `已从 ${file.name} 导入 ${added} 个新词，当前共 ${seen.size} 个（保存后生效）`
    if (added) notification.success(`已导入 ${added} 个敏感词`)
    else notification.warning('文件中的词都已存在，未新增')
  } catch (error) {
    notification.error(getApiError(error, '读取文件失败'))
  } finally {
    event.target.value = ''
  }
}

function clearWords() {
  form['comment.sensitive_words'] = ''
  importInfo.value = ''
}

onMounted(load)
</script>

<template>
  <div class="comment-settings-page">
    <div class="page-toolbar">
      <div>
        <h2>评论审核与风控</h2>
        <p>控制评论开关、是否需审核，以及敏感词与发表频率限制。</p>
      </div>
      <div class="toolbar-actions">
        <VChip v-if="dirty" size="small" color="warning" variant="tonal">未保存</VChip>
        <VBtn variant="text" :disabled="loading || saving || !dirty" @click="reset">还原</VBtn>
        <VBtn variant="tonal" :loading="loading && !saving" prepend-icon="mdi-refresh" @click="load">刷新</VBtn>
        <VBtn color="primary" :loading="saving" :disabled="!dirty" prepend-icon="mdi-content-save-outline" @click="save">
          保存设置
        </VBtn>
      </div>
    </div>

    <div v-if="loading && !loaded" class="loading-wrap">
      <VProgressCircular indeterminate color="primary" size="36" />
    </div>

    <div v-else class="page-layout admin-form">
      <div class="form-column">
        <VCard border class="section-card">
          <div class="section-head">
            <VIcon icon="mdi-toggle-switch-outline" size="20" />
            <div>
              <h3>基础开关</h3>
              <p>前台评论能力与审核策略</p>
            </div>
          </div>
          <div class="switch-row">
            <div>
              <strong>开放评论</strong>
              <small>关闭后前台不可发表评论</small>
            </div>
            <VSwitch v-model="form['comment.enabled']" color="primary" density="compact" hide-details />
          </div>
          <div class="switch-row nested">
            <div>
              <strong>评论需审核</strong>
              <small>开启后新评论进入待审；关闭则直接展示（仍受敏感词影响）</small>
            </div>
            <VSwitch
              v-model="form['comment.require_review']"
              color="primary"
              density="compact"
              hide-details
              :disabled="!form['comment.enabled']"
            />
          </div>
        </VCard>

        <VCard border class="section-card" :class="{ dimmed: !form['comment.enabled'] }">
          <div class="section-head">
            <VIcon icon="mdi-shield-alert-outline" size="20" />
            <div>
              <h3>敏感词风控</h3>
              <p>命中后自动替换为 ***，并按下述策略处理</p>
            </div>
          </div>
          <div class="word-toolbar">
            <VChip size="small" variant="tonal" color="primary">共 {{ wordCount }} 个词</VChip>
            <VSpacer />
            <input ref="fileInput" type="file" accept=".txt,text/plain" class="hidden-input" @change="onFileChange">
            <VBtn size="small" variant="tonal" prepend-icon="mdi-file-upload-outline" @click="pickFile">导入 txt</VBtn>
            <VBtn size="small" variant="text" prepend-icon="mdi-format-list-checks" @click="dedupeWords">去重整理</VBtn>
            <VBtn size="small" variant="text" color="error" prepend-icon="mdi-delete-outline" @click="clearWords">清空</VBtn>
          </div>
          <VTextarea
            v-model="form['comment.sensitive_words']"
            label="敏感词列表"
            placeholder="每行一个词，也可用逗号分隔"
            variant="outlined"
            density="comfortable"
            rows="8"
            auto-grow
            hint="导入 txt 时一行一个词；命中内容在评论区显示为 ***"
            persistent-hint
          />
          <p v-if="importInfo" class="import-info">{{ importInfo }}</p>
          <div class="switch-row">
            <div>
              <strong>替换为 ***</strong>
              <small>已默认开启：命中词在评论正文里打码显示，原词不落库</small>
            </div>
            <VChip size="small" color="success" variant="tonal">始终生效</VChip>
          </div>
          <VSelect
            v-model="form['comment.sensitive_action']"
            :items="sensitiveActions"
            label="命中后处理"
            variant="outlined"
            density="comfortable"
            class="mt-3"
          />
          <div class="switch-row nested">
            <div>
              <strong>禁止外链</strong>
              <small>开启后评论中不允许包含 http/https 链接</small>
            </div>
            <VSwitch v-model="form['comment.block_links']" color="primary" density="compact" hide-details />
          </div>
        </VCard>

        <VCard border class="section-card" :class="{ dimmed: !form['comment.enabled'] }">
          <div class="section-head">
            <VIcon icon="mdi-timer-outline" size="20" />
            <div>
              <h3>频率与字数</h3>
              <p>限制刷评与过长内容</p>
            </div>
          </div>
          <div class="field-grid">
            <VTextField
              v-model.number="form['comment.min_interval_seconds']"
              type="number"
              min="0"
              label="发表间隔"
              hint="同一用户两次评论最小间隔，0 不限制"
              persistent-hint
              variant="outlined"
              density="comfortable"
              suffix="秒"
            />
            <VTextField
              v-model.number="form['comment.min_length']"
              type="number"
              min="1"
              label="最少字数"
              variant="outlined"
              density="comfortable"
            />
            <VTextField
              v-model.number="form['comment.max_length']"
              type="number"
              min="1"
              label="最大字数"
              variant="outlined"
              density="comfortable"
            />
          </div>
        </VCard>
      </div>

      <aside class="preview-column">
        <VCard border class="preview-card">
          <h3>生效预览</h3>
          <ul>
            <li>评论功能：{{ form['comment.enabled'] ? '开启' : '关闭' }}</li>
            <li>默认状态：{{ form['comment.require_review'] ? '待审核' : '直接通过' }}</li>
            <li>敏感词处理：命中替换为 ***（{{ wordCount }} 个词）→ {{ sensitiveActions.find((i) => i.value === form['comment.sensitive_action'])?.title }}</li>
            <li>外链：{{ form['comment.block_links'] ? '禁止' : '允许' }}</li>
            <li>字数：{{ form['comment.min_length'] }} – {{ form['comment.max_length'] }}</li>
            <li>间隔：{{ form['comment.min_interval_seconds'] }} 秒</li>
          </ul>
          <p class="tip">前台发评时会调用统一风控服务；后台可在评论列表手动改状态。</p>
        </VCard>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.comment-settings-page{display:flex;height:100%;min-height:0;padding:0;gap:14px;flex-direction:column;overflow:hidden}
.page-toolbar{display:flex;min-height:72px;padding:16px 18px;align-items:center;justify-content:space-between;gap:16px;border:1px solid var(--admin-border);border-radius:10px;background:rgb(var(--v-theme-surface));flex:none}
.page-toolbar h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650}
.page-toolbar p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.toolbar-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.loading-wrap{display:grid;min-height:240px;place-items:center}
.page-layout{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(260px,.7fr);gap:16px;align-items:start;min-height:0;flex:1;padding-bottom:24px;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin}
.form-column{display:grid;gap:14px}
.section-card{padding:18px}
.section-card.dimmed{opacity:.55;pointer-events:none}
.section-head{display:flex;margin-bottom:14px;align-items:flex-start;gap:10px}
.section-head h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.section-head p{margin:3px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.switch-row{display:flex;padding:10px 0;align-items:center;justify-content:space-between;gap:16px}
.word-toolbar{display:flex;margin-bottom:10px;align-items:center;gap:6px;flex-wrap:wrap}
.hidden-input{display:none}
.import-info{margin:6px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.switch-row.nested{margin-top:4px;padding-top:14px;border-top:1px solid var(--admin-border)}
.switch-row strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-sm)}
.switch-row small{display:block;margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.field-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.preview-card{padding:18px}
.preview-card h3{margin:0 0 12px;color:var(--admin-heading);font-size:var(--admin-font-md)}
.preview-card ul{margin:0;padding-left:18px;color:var(--admin-heading);font-size:var(--admin-font-sm);line-height:1.8}
.preview-card .tip{margin:14px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.5}
@media(max-width:960px){.page-layout,.field-grid{grid-template-columns:1fr}.page-toolbar{align-items:flex-start;flex-direction:column}}
</style>
