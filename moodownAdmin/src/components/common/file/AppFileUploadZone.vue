<script setup>
import { useNotificationStore } from '@/stores/notification'
import { uploadFile } from '@/api/files'
import { getApiError } from '@/api/http'
import { createObjectUrl, filesFromClipboard, isImageFile, isVideoFile, matchAccept, toAcceptAttr } from '@/utils/files'

const props = defineProps({
  /** image/*,video/* 或 ['image','video'] */
  accept: { type: [String, Array], default: '' },
  multiple: { type: Boolean, default: true },
  max: { type: Number, default: 20 },
  subdir: { type: String, default: '' },
  /** qiniu | baidu_pan | auto | '' */
  disk: { type: String, default: '' },
  /** 选完本地文件后立即上传；false 时仅暂存，由外部确认 */
  autoUpload: { type: Boolean, default: true },
  hint: { type: String, default: '支持拖拽、多选；图片/视频可 Ctrl+V 从剪贴板粘贴' },
})

const emit = defineEmits(['uploaded', 'queued', 'change'])

const notification = useNotificationStore()
const zoneRef = ref(null)
const inputRef = ref(null)
const dragOver = ref(false)
const uploading = ref(false)
const pasteHint = ref(false)
/** @type {import('vue').Ref<Array<{ id:string, file:File, preview:string, progress:number, status:string, result?:object, error?:string }>>} */
const queue = ref([])

const acceptAttr = computed(() => toAcceptAttr(props.accept) || undefined)

function revokePreview(item) {
  if (item?.preview?.startsWith('blob:')) URL.revokeObjectURL(item.preview)
}

function clearQueue() {
  queue.value.forEach(revokePreview)
  queue.value = []
  emit('change', [])
}

function addFiles(fileList) {
  const incoming = Array.from(fileList || []).filter((f) => matchAccept(f, props.accept || null))
  if (!incoming.length) {
    notification.error('没有符合类型的文件')
    return
  }

  const room = Math.max(0, props.max - queue.value.length)
  const take = props.multiple ? incoming.slice(0, room || incoming.length) : incoming.slice(0, 1)
  if (!props.multiple) clearQueue()
  if (props.multiple && room > 0 && incoming.length > room) {
    notification.error(`最多一次上传 ${props.max} 个文件`)
  }

  const added = take.map((file) => ({
    id: `${Date.now()}_${Math.random().toString(36).slice(2, 8)}`,
    file,
    preview: (isImageFile(file) || isVideoFile(file)) ? createObjectUrl(file) : '',
    progress: 0,
    status: 'pending',
  }))
  queue.value.push(...added)
  emit('queued', added.map((i) => i.file))
  emit('change', queue.value.map((i) => i.file))

  if (props.autoUpload) uploadQueue()
}

function openPicker() {
  inputRef.value?.click()
}

function onInputChange(e) {
  addFiles(e.target?.files)
  e.target.value = ''
}

function onDrop(e) {
  dragOver.value = false
  addFiles(e.dataTransfer?.files)
}

async function onPaste(e) {
  const accept = props.accept || 'image/*,video/*'
  const files = await filesFromClipboard(e, accept)
  if (files.length) {
    e.preventDefault()
    addFiles(files)
    notification.success(files.length > 1 ? `已从剪贴板加入 ${files.length} 个文件` : '已从剪贴板加入文件')
  }
}

async function pasteFromClipboard() {
  const accept = props.accept || 'image/*,video/*'
  const files = await filesFromClipboard(null, accept)
  if (!files.length) {
    notification.error('剪贴板中没有可用的图片或视频（需浏览器授权）')
    return
  }
  addFiles(files)
  notification.success(files.length > 1 ? `已从剪贴板加入 ${files.length} 个文件` : '已从剪贴板加入文件')
}

function removeItem(id) {
  const idx = queue.value.findIndex((i) => i.id === id)
  if (idx < 0) return
  revokePreview(queue.value[idx])
  queue.value.splice(idx, 1)
  emit('change', queue.value.map((i) => i.file))
}

async function uploadQueue() {
  const pending = queue.value.filter((i) => i.status === 'pending' || i.status === 'error')
  if (!pending.length || uploading.value) return

  uploading.value = true
  const uploaded = []
  try {
    for (const item of pending) {
      item.status = 'uploading'
      item.progress = 30
      item.error = ''
      try {
        const result = await uploadFile(item.file, props.subdir, props.disk)
        item.progress = 100
        item.status = 'done'
        item.result = result
        uploaded.push(result)
      } catch (error) {
        item.status = 'error'
        item.progress = 0
        item.error = getApiError(error, '上传失败')
        throw error
      }
    }
    if (uploaded.length) {
      notification.success(uploaded.length > 1 ? `已上传 ${uploaded.length} 个文件` : '上传成功')
      emit('uploaded', props.multiple ? uploaded : uploaded[0])
    }
  } catch (error) {
    notification.error(getApiError(error, '上传失败'))
  } finally {
    uploading.value = false
  }
}

function focusZone() {
  zoneRef.value?.focus?.()
  pasteHint.value = true
}

defineExpose({
  openPicker,
  pasteFromClipboard,
  uploadQueue,
  clearQueue,
  focusZone,
  getQueue: () => queue.value,
  uploading,
})

onBeforeUnmount(clearQueue)
</script>

<template>
  <div class="upload-zone-wrap">
    <div
      ref="zoneRef"
      class="upload-zone"
      :class="{ 'drag-over': dragOver, uploading }"
      tabindex="0"
      @click="openPicker"
      @dragenter.prevent="dragOver = true"
      @dragover.prevent="dragOver = true"
      @dragleave.prevent="dragOver = false"
      @drop.prevent="onDrop"
      @paste="onPaste"
      @focus="pasteHint = true"
      @blur="pasteHint = false"
    >
      <input
        ref="inputRef"
        class="hidden-input"
        type="file"
        :accept="acceptAttr"
        :multiple="multiple"
        @change="onInputChange"
        @click.stop
      >
      <VIcon icon="mdi-cloud-upload-outline" size="36" />
      <strong>点击选择或拖拽文件到此处</strong>
      <p>{{ hint }}</p>
      <div class="upload-zone__actions" @click.stop>
        <VBtn size="small" variant="tonal" prepend-icon="mdi-folder-open-outline" @click="openPicker">选择文件</VBtn>
        <VBtn size="small" variant="outlined" prepend-icon="mdi-content-paste" @click="pasteFromClipboard">粘贴剪贴板</VBtn>
      </div>
      <small v-if="pasteHint" class="paste-tip">已聚焦，可直接 Ctrl+V 粘贴图片/视频</small>
    </div>

    <div v-if="queue.length" class="upload-queue">
      <div v-for="item in queue" :key="item.id" class="queue-item">
        <div class="queue-thumb">
          <img v-if="item.preview && isImageFile(item.file)" :src="item.preview" alt="">
          <video v-else-if="item.preview && isVideoFile(item.file)" :src="item.preview" muted />
          <VIcon v-else icon="mdi-file-outline" size="22" />
        </div>
        <div class="queue-info">
          <strong :title="item.file.name">{{ item.file.name }}</strong>
          <small>{{ (item.file.size / 1024).toFixed(1) }} KB · {{ item.status === 'done' ? '完成' : item.status === 'uploading' ? '上传中' : item.status === 'error' ? '失败' : '待上传' }}</small>
          <VProgressLinear v-if="item.status === 'uploading'" :model-value="item.progress" height="3" color="primary" rounded />
          <small v-if="item.error" class="err">{{ item.error }}</small>
        </div>
        <VBtn icon="mdi-close" variant="text" size="x-small" :disabled="item.status === 'uploading'" @click="removeItem(item.id)" />
      </div>

      <div v-if="!autoUpload" class="queue-footer">
        <VBtn variant="text" :disabled="uploading" @click="clearQueue">清空</VBtn>
        <VBtn color="primary" :loading="uploading" @click="uploadQueue">开始上传</VBtn>
      </div>
    </div>
  </div>
</template>

<style scoped>
.upload-zone-wrap{display:grid;gap:12px}
.upload-zone{
  display:grid;place-items:center;gap:6px;padding:28px 20px;border:1.5px dashed var(--admin-border);border-radius:12px;
  background:rgb(var(--v-theme-background));color:var(--admin-muted);text-align:center;cursor:pointer;outline:none;
  transition:border-color .16s ease,background .16s ease,color .16s ease
}
.upload-zone:hover,.upload-zone:focus-visible,.upload-zone.drag-over{
  border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.04);color:rgb(var(--v-theme-primary))
}
.upload-zone.uploading{pointer-events:none;opacity:.75}
.upload-zone strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.upload-zone p{max-width:420px;margin:0;font-size:var(--admin-font-xs);line-height:var(--admin-line-normal)}
.upload-zone__actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;justify-content:center}
.paste-tip{margin-top:4px;color:rgb(var(--v-theme-primary));font-size:10px}
.hidden-input{display:none}
.upload-queue{display:grid;gap:8px}
.queue-item{display:grid;grid-template-columns:48px minmax(0,1fr) auto;gap:10px;align-items:center;padding:8px;border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-surface))}
.queue-thumb{display:grid;width:48px;height:48px;place-items:center;overflow:hidden;border-radius:6px;background:rgb(var(--v-theme-background));color:var(--admin-muted)}
.queue-thumb img,.queue-thumb video{width:100%;height:100%;object-fit:cover}
.queue-info{display:grid;gap:2px;min-width:0}
.queue-info strong{overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.queue-info small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.queue-info .err{color:rgb(var(--v-theme-error))}
.queue-footer{display:flex;justify-content:flex-end;gap:8px}
</style>
