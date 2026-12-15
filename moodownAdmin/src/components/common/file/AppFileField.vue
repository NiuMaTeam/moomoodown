<script setup>
import { getFile } from '@/api/files'
import { fileTypeIcon, isImageFile, isVideoFile } from '@/utils/files'
import AppFilePickerDialog from './AppFilePickerDialog.vue'
import AppFilePreviewDialog from './AppFilePreviewDialog.vue'

const props = defineProps({
  /** 单选：file 对象 / id；多选：数组 */
  modelValue: { type: [Object, Number, String, Array], default: null },
  label: { type: String, default: '选择文件' },
  multiple: { type: Boolean, default: false },
  max: { type: Number, default: 9 },
  fileType: { type: String, default: '' },
  accept: { type: [String, Array], default: '' },
  subdir: { type: String, default: 'admin' },
  /** qiniu | baidu_pan | auto | '' */
  disk: { type: String, default: '' },
  /** library | upload | both */
  mode: { type: String, default: 'both' },
  placeholder: { type: String, default: '选择文件' },
  /** card：方块预览；inline：一行紧凑 */
  variant: { type: String, default: 'card' },
})

const emit = defineEmits(['update:modelValue', 'change', 'uploaded'])

const pickerOpen = ref(false)
const previewOpen = ref(false)
const previewFile = ref(null)
const resolved = ref([])

const displayList = computed(() => {
  if (resolved.value.length) return resolved.value
  const raw = props.modelValue
  if (!raw) return []
  if (Array.isArray(raw)) return raw.filter((i) => i && typeof i === 'object')
  if (typeof raw === 'object') return [raw]
  return []
})

watch(() => props.modelValue, syncFromModel, { immediate: true, deep: true })

async function syncFromModel() {
  const raw = props.modelValue
  if (!raw) {
    resolved.value = []
    return
  }
  if (Array.isArray(raw)) {
    const list = []
    for (const item of raw) {
      if (item && typeof item === 'object') list.push(item)
      else if (item) {
        try { list.push(await getFile(item)) } catch { /* ignore */ }
      }
    }
    resolved.value = list
    return
  }
  if (typeof raw === 'object') {
    resolved.value = [raw]
    return
  }
  try {
    resolved.value = [await getFile(raw)]
  } catch {
    resolved.value = []
  }
}

function openPicker() {
  pickerOpen.value = true
}

function onConfirm(value) {
  const list = Array.isArray(value) ? value : (value ? [value] : [])
  resolved.value = list
  const out = props.multiple ? list : (list[0] || null)
  emit('update:modelValue', out)
  emit('change', out)
}

function clearAll() {
  resolved.value = []
  emit('update:modelValue', props.multiple ? [] : null)
  emit('change', props.multiple ? [] : null)
}

function removeAt(index) {
  const list = [...displayList.value]
  list.splice(index, 1)
  resolved.value = list
  const out = props.multiple ? list : (list[0] || null)
  emit('update:modelValue', out)
  emit('change', out)
}

function openPreview(file) {
  previewFile.value = file
  previewOpen.value = true
}
</script>

<template>
  <div class="file-field" :class="`is-${variant}`">
    <div v-if="label" class="file-field__label">{{ label }}</div>

    <!-- 紧凑行：适合发布表单 -->
    <div v-if="variant === 'inline'" class="file-field__inline">
      <template v-if="displayList.length">
        <div
          v-for="(file, index) in displayList"
          :key="file.id || index"
          class="inline-chip"
        >
          <button type="button" class="inline-chip__preview" @click="openPreview(file)">
            <img v-if="isImageFile(file) && file.url" :src="file.url" :alt="file.original_name">
            <VIcon v-else :icon="fileTypeIcon(file)" size="18" />
          </button>
          <span class="inline-chip__name" :title="file.original_name">{{ file.original_name || file.file_name }}</span>
          <VBtn icon="mdi-close" size="x-small" variant="text" @click="removeAt(index)" />
        </div>
      </template>
      <VBtn
        v-if="multiple || !displayList.length"
        size="small"
        variant="tonal"
        prepend-icon="mdi-folder-open-outline"
        @click="openPicker"
      >
        {{ displayList.length ? '继续添加' : placeholder }}
      </VBtn>
      <VBtn
        v-else
        size="small"
        variant="text"
        @click="openPicker"
      >
        更换
      </VBtn>
    </div>

    <!-- 默认卡片网格 -->
    <template v-else>
      <div class="file-field__list">
        <button
          v-for="(file, index) in displayList"
          :key="file.id || index"
          type="button"
          class="file-field__item"
          @click="openPreview(file)"
        >
          <img v-if="isImageFile(file) && file.url" :src="file.url" :alt="file.original_name">
          <video v-else-if="isVideoFile(file) && file.url" :src="file.url" muted />
          <span v-else class="file-field__icon"><VIcon :icon="fileTypeIcon(file)" size="22" /></span>
          <span class="file-field__name" :title="file.original_name">{{ file.original_name || file.file_name }}</span>
          <VBtn
            class="file-field__remove"
            icon="mdi-close"
            size="x-small"
            variant="flat"
            @click.stop="removeAt(index)"
          />
        </button>

        <button
          v-if="multiple || !displayList.length"
          type="button"
          class="file-field__add"
          @click="openPicker"
        >
          <VIcon icon="mdi-plus" size="22" />
          <span>{{ displayList.length ? '继续添加' : placeholder }}</span>
        </button>
      </div>

      <div v-if="displayList.length" class="file-field__actions">
        <VBtn size="small" variant="text" @click="openPicker">{{ multiple ? '管理选择' : '重新选择' }}</VBtn>
        <VBtn size="small" variant="text" color="error" @click="clearAll">清空</VBtn>
      </div>
    </template>

    <AppFilePickerDialog
      v-model="pickerOpen"
      :multiple="multiple"
      :max="max"
      :file-type="fileType"
      :accept="accept"
      :subdir="subdir"
      :disk="disk"
      :mode="mode"
      @uploaded="emit('uploaded', $event)"
      @confirm="onConfirm"
    />
    <AppFilePreviewDialog v-model="previewOpen" :file="previewFile" />
  </div>
</template>

<style scoped>
.file-field{display:grid;gap:6px}
.file-field__label{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.file-field__list{display:flex;flex-wrap:wrap;gap:10px}
.file-field__item,.file-field__add{
  position:relative;display:grid;width:104px;min-height:104px;place-items:center;overflow:hidden;
  border:1px dashed var(--admin-border);border-radius:10px;background:rgb(var(--v-theme-background));
  color:var(--admin-muted);cursor:pointer;transition:border-color .16s ease,color .16s ease
}
.file-field__item{border-style:solid;padding:0;align-content:stretch}
.file-field__item:hover,.file-field__add:hover{border-color:rgb(var(--v-theme-primary));color:rgb(var(--v-theme-primary))}
.file-field__item img,.file-field__item video{width:100%;height:78px;object-fit:cover}
.file-field__icon{display:grid;height:78px;place-items:center}
.file-field__name{display:block;width:100%;padding:4px 6px;overflow:hidden;color:var(--admin-heading);font-size:10px;text-align:center;text-overflow:ellipsis;white-space:nowrap}
.file-field__remove{position:absolute!important;top:4px;right:4px;width:22px!important;height:22px!important;min-width:22px!important;background:rgba(0,0,0,.45)!important;color:#fff!important}
.file-field__add{gap:4px;padding:10px;font-size:var(--admin-font-xs);text-align:center}
.file-field__actions{display:flex;gap:4px}

.file-field__inline{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.inline-chip{
  display:flex;align-items:center;gap:8px;max-width:100%;min-width:0;padding:4px 6px 4px 4px;
  border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-background))
}
.inline-chip__preview{
  display:grid;width:36px;height:36px;place-items:center;overflow:hidden;flex:none;
  border:0;border-radius:6px;background:rgb(var(--v-theme-surface));color:var(--admin-muted);padding:0;cursor:zoom-in
}
.inline-chip__preview img{width:100%;height:100%;object-fit:cover}
.inline-chip__name{
  min-width:0;max-width:180px;overflow:hidden;color:var(--admin-heading);
  font-size:var(--admin-font-sm);text-overflow:ellipsis;white-space:nowrap
}
</style>
