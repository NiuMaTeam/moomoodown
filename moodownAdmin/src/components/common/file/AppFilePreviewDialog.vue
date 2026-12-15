<script setup>
import { FILE_STATUS_META, FILE_TYPE_LABEL, fileTypeIcon, isAudioFile, isImageFile, isVideoFile } from '@/utils/files'

const props = defineProps({
  modelValue: Boolean,
  file: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'copy', 'confirm'])

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const isImage = computed(() => isImageFile(props.file) && !!props.file?.url)
const isVideo = computed(() => isVideoFile(props.file) && !!props.file?.url)
const isAudio = computed(() => isAudioFile(props.file) && !!props.file?.url)
const status = computed(() => FILE_STATUS_META[props.file?.status] || null)
const displayName = computed(() => props.file?.original_name || props.file?.file_name || '文件详情')
const sizeLabel = computed(() => {
  if (props.file?.width && props.file?.height) return `${props.file.width} × ${props.file.height}`
  return '—'
})

const metaRows = computed(() => {
  const f = props.file
  if (!f) return []
  return [
    { label: '编号', value: f.file_no || '—', mono: true },
    { label: '类型', value: FILE_TYPE_LABEL[f.file_type] || f.file_type || '—' },
    { label: '扩展名', value: f.extension ? `.${f.extension}` : '—' },
    { label: '大小', value: f.file_size_text || '—' },
    { label: '尺寸', value: sizeLabel.value },
    { label: '存储', value: f.disk || '—' },
    { label: 'MIME', value: f.mime_type || '—' },
    { label: '上传时间', value: f.created_at || '—' },
    { label: '路径', value: f.path || '—', mono: true, wide: true },
    { label: '访问地址', value: f.url || '—', link: !!f.url, wide: true },
  ]
})
</script>

<template>
  <VDialog v-model="open" width="920" max-width="96vw" content-class="file-preview-dialog-root">
    <VCard v-if="file" class="preview-dialog">
      <header class="preview-dialog__head">
        <div class="preview-dialog__identity">
          <span class="preview-dialog__icon">
            <VIcon :icon="fileTypeIcon(file)" size="20" />
          </span>
          <div class="preview-dialog__title">
            <strong :title="displayName">{{ displayName }}</strong>
            <div class="preview-dialog__tags">
              <span class="tag">{{ FILE_TYPE_LABEL[file.file_type] || file.file_type }}</span>
              <span class="tag muted">{{ file.file_size_text || '—' }}</span>
              <span v-if="status" class="tag status" :data-color="status.color">{{ status.title }}</span>
            </div>
          </div>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="open = false" />
      </header>

      <div class="preview-dialog__layout">
        <section class="preview-stage" :class="{ media: isImage || isVideo, audio: isAudio }">
          <div class="preview-stage__frame">
            <img v-if="isImage" :src="file.url" :alt="displayName">
            <video v-else-if="isVideo" :src="file.url" controls playsinline />
            <div v-else-if="isAudio" class="preview-audio">
              <span class="preview-audio__disc">
                <VIcon icon="mdi-music-note" size="28" />
              </span>
              <strong>{{ displayName }}</strong>
              <audio :src="file.url" controls />
            </div>
            <div v-else class="preview-empty">
              <span class="preview-empty__glyph">
                <VIcon :icon="fileTypeIcon(file)" size="28" />
              </span>
              <strong>暂不支持内嵌预览</strong>
              <p>可复制链接或在新窗口打开原文件</p>
            </div>
          </div>
        </section>

        <aside class="preview-side">
          <h3>文件信息</h3>
          <dl class="preview-meta">
            <div v-for="row in metaRows" :key="row.label" :class="{ wide: row.wide }">
              <dt>{{ row.label }}</dt>
              <dd>
                <a v-if="row.link" :href="row.value" target="_blank" rel="noopener">{{ row.value }}</a>
                <code v-else-if="row.mono">{{ row.value }}</code>
                <span v-else>{{ row.value }}</span>
              </dd>
            </div>
          </dl>
        </aside>
      </div>

      <footer class="preview-dialog__foot">
        <VBtn variant="text" prepend-icon="mdi-content-copy" @click="$emit('copy', file)">复制链接</VBtn>
        <VSpacer />
        <VBtn
          v-if="file.url"
          variant="tonal"
          prepend-icon="mdi-open-in-new"
          :href="file.url"
          target="_blank"
          rel="noopener"
        >
          新窗口打开
        </VBtn>
        <VBtn color="primary" @click="$emit('confirm', file); open = false">确定</VBtn>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.preview-dialog{
  overflow:hidden;border:1px solid var(--admin-border);border-radius:14px;
  background:rgb(var(--v-theme-surface))
}
.preview-dialog__head{
  display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
  padding:16px 18px;border-bottom:1px solid var(--admin-border)
}
.preview-dialog__identity{display:flex;align-items:flex-start;gap:12px;min-width:0}
.preview-dialog__icon{
  display:grid;width:38px;height:38px;place-items:center;flex:none;border-radius:10px;
  background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))
}
.preview-dialog__title{display:grid;gap:6px;min-width:0}
.preview-dialog__title strong{
  overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650;
  text-overflow:ellipsis;white-space:nowrap;line-height:1.3
}
.preview-dialog__tags{display:flex;flex-wrap:wrap;gap:6px}
.tag{
  padding:2px 8px;border-radius:999px;background:rgba(var(--v-theme-primary),.1);
  color:rgb(var(--v-theme-primary));font-size:10px;font-weight:550
}
.tag.muted{background:rgba(120,130,157,.1);color:var(--admin-muted)}
.tag.status[data-color="success"]{background:rgba(var(--v-theme-success),.12);color:rgb(var(--v-theme-success))}
.tag.status[data-color="warning"]{background:rgba(var(--v-theme-warning),.14);color:rgb(var(--v-theme-warning))}
.tag.status[data-color="error"]{background:rgba(var(--v-theme-error),.12);color:rgb(var(--v-theme-error))}

.preview-dialog__layout{
  display:grid;grid-template-columns:minmax(0,1.35fr) minmax(260px,.9fr);min-height:420px
}
.preview-stage{
  display:grid;place-items:center;padding:18px;background:
    linear-gradient(180deg, rgba(120,130,157,.05), transparent 40%),
    rgb(var(--v-theme-background))
}
.preview-stage__frame{
  display:grid;place-items:center;width:100%;height:100%;min-height:320px;padding:12px;
  border:1px solid var(--admin-border);border-radius:12px;
  background:
    linear-gradient(45deg, rgba(120,130,157,.05) 25%, transparent 25%),
    linear-gradient(-45deg, rgba(120,130,157,.05) 25%, transparent 25%),
    linear-gradient(45deg, transparent 75%, rgba(120,130,157,.05) 75%),
    linear-gradient(-45deg, transparent 75%, rgba(120,130,157,.05) 75%);
  background-size:18px 18px;
  background-position:0 0,0 9px,9px -9px,-9px 0;
  background-color:rgb(var(--v-theme-surface))
}
.preview-stage__frame img,
.preview-stage__frame video{
  max-width:100%;max-height:min(56vh,520px);border-radius:8px;object-fit:contain;
  box-shadow:0 10px 28px rgba(25,33,61,.08)
}
.preview-audio{display:grid;justify-items:center;gap:12px;padding:24px;text-align:center}
.preview-audio__disc{
  display:grid;width:72px;height:72px;place-items:center;border-radius:50%;
  background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))
}
.preview-audio strong{max-width:280px;overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.preview-audio audio{width:min(100%,320px)}
.preview-empty{display:grid;justify-items:center;gap:8px;padding:28px;text-align:center;color:var(--admin-muted)}
.preview-empty__glyph{
  display:grid;width:56px;height:56px;place-items:center;margin-bottom:4px;border-radius:14px;
  background:rgba(120,130,157,.08);color:var(--admin-muted)
}
.preview-empty strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.preview-empty p{margin:0;font-size:var(--admin-font-xs);line-height:var(--admin-line-normal)}

.preview-side{
  display:flex;flex-direction:column;gap:12px;padding:18px;border-left:1px solid var(--admin-border);
  background:rgb(var(--v-theme-surface))
}
.preview-side h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:650}
.preview-meta{display:grid;gap:10px;margin:0}
.preview-meta>div{display:grid;gap:4px;padding:8px 10px;border-radius:8px;background:rgb(var(--v-theme-background))}
.preview-meta dt{color:var(--admin-muted);font-size:10px;font-weight:550}
.preview-meta dd{margin:0;color:var(--admin-heading);font-size:var(--admin-font-sm);word-break:break-all;line-height:1.45}
.preview-meta code{
  display:inline-block;padding:0;border:0;background:transparent;color:inherit;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px
}
.preview-meta a{color:rgb(var(--v-theme-primary));text-decoration:none}
.preview-meta a:hover{text-decoration:underline}

.preview-dialog__foot{
  display:flex;align-items:center;gap:8px;padding:12px 18px;border-top:1px solid var(--admin-border)
}

@media(max-width:860px){
  .preview-dialog__layout{grid-template-columns:1fr;min-height:0}
  .preview-side{border-left:0;border-top:1px solid var(--admin-border)}
  .preview-stage__frame{min-height:240px}
}
</style>
