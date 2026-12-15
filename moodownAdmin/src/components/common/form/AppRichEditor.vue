<script setup>
import { Editor, Toolbar } from '@wangeditor/editor-for-vue'
import { i18nChangeLanguage } from '@wangeditor/editor'
import '@wangeditor/editor/dist/css/style.css'
import { uploadFile } from '@/api/files'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

i18nChangeLanguage('zh-CN')

const props = defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: '请输入详细内容…' },
  height: { type: [Number, String], default: 380 },
  mode: { type: String, default: 'default' },
  subdir: { type: String, default: 'resource' },
  disabled: Boolean,
})

const emit = defineEmits(['update:modelValue'])
const notification = useNotificationStore()
const editorRef = shallowRef(null)

const editorHtml = computed({
  get: () => props.modelValue || '',
  set: (v) => emit('update:modelValue', v ?? ''),
})

const toolbarConfig = {}

const editorConfig = computed(() => ({
  placeholder: props.placeholder,
  readOnly: props.disabled,
  MENU_CONF: {
    uploadImage: {
      customUpload: async (file, insertFn) => {
        try {
          const result = await uploadFile(file, props.subdir)
          insertFn(result.url, result.original_name || file.name || '', result.url)
        } catch (error) {
          notification.error(getApiError(error, '图片上传失败'))
        }
      },
    },
    uploadVideo: {
      customUpload: async (file, insertFn) => {
        try {
          const result = await uploadFile(file, props.subdir)
          insertFn(result.url)
        } catch (error) {
          notification.error(getApiError(error, '视频上传失败'))
        }
      },
    },
  },
}))

const editorStyle = computed(() => ({
  height: typeof props.height === 'number' ? `${props.height}px` : String(props.height),
  overflowY: 'hidden',
}))

function handleCreated(editor) {
  editorRef.value = editor
}

onBeforeUnmount(() => {
  const editor = editorRef.value
  if (!editor) return
  editor.destroy()
  editorRef.value = null
})
</script>

<template>
  <div class="app-rich-editor" :class="{ disabled }">
    <Toolbar
      class="app-rich-editor__toolbar"
      :editor="editorRef"
      :default-config="toolbarConfig"
      :mode="mode"
    />
    <Editor
      v-model="editorHtml"
      class="app-rich-editor__body"
      :style="editorStyle"
      :default-config="editorConfig"
      :mode="mode"
      @on-created="handleCreated"
    />
  </div>
</template>

<style scoped>
.app-rich-editor{
  overflow:hidden;
  border:1px solid var(--admin-border);
  border-radius:10px;
  background:rgb(var(--v-theme-surface));
}
.app-rich-editor.disabled{opacity:.72;pointer-events:none}
.app-rich-editor__toolbar{
  border-bottom:1px solid var(--admin-border);
}
.app-rich-editor__body{
  background:rgb(var(--v-theme-surface));
}
.app-rich-editor :deep(.w-e-toolbar){
  background:rgb(var(--v-theme-background));
  border:0 !important;
}
.app-rich-editor :deep(.w-e-text-container){
  background:rgb(var(--v-theme-surface));
  border:0 !important;
}
.app-rich-editor :deep(.w-e-text-placeholder){
  color:var(--admin-muted);
  font-style:normal;
}
.app-rich-editor :deep(.w-e-scroll){
  min-height:inherit;
}
</style>
