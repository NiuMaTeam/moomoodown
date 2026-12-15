<script setup>
import { createHomeSection, updateHomeSection } from '@/api/homeSections'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'
import AppFileField from '@/components/common/file/AppFileField.vue'
import { getCategories } from '@/api/categories'
import { DATA_SOURCES, DISPLAY_STYLES, SECTION_TYPES } from '../config/sectionOptions'

const props = defineProps({
  modelValue: Boolean,
  section: { type: Object, default: null },
  homeDesign: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue', 'success'])

const notification = useNotificationStore()
const formRef = ref()
const saving = ref(false)
const categoryOptions = ref([])
const defaults = () => ({
  id: null,
  code: '',
  title: '',
  subtitle: '',
  section_type: 'resources',
  data_source: 'latest',
  category_id: null,
  item_limit: 12,
  more_link: '',
  color: '#4d7ff0',
  imageFile: null,
  status: true,
  sort: 0,
  display_style: props.homeDesign ? 'resource_grid' : 'feature_card',
  show_date: true,
})
const form = reactive(defaults())

watch(() => props.modelValue, (open) => {
  if (!open) return
  const src = props.section
  Object.assign(form, defaults(), src ? {
    id: src.id,
    code: src.code || '',
    title: src.title || '',
    subtitle: src.subtitle || '',
    section_type: src.section_type || 'resources',
    data_source: src.data_source || 'latest',
    category_id: src.category_id,
    item_limit: Number(src.item_limit || 12),
    more_link: src.more_link || '',
    color: src.color || src.config?.color || '#4d7ff0',
    imageFile: src.image || (src.image_file_id ? { id: src.image_file_id, url: src.image_url } : null),
    status: Number(src.status) === 1,
    sort: Number(src.sort || 0),
    display_style: src.config?.layout || (src.section_type === 'banner' ? 'carousel' : 'resource_grid'),
    show_date: src.config?.show_date !== false,
  } : {})
})

function fileId(value) {
  if (!value) return null
  if (typeof value === 'object') return Number(value.id) || null
  return Number(value) || null
}

async function submit() {
  const result = await formRef.value?.validate()
  if (!result?.valid) return
  const payload = {
    code: form.code.trim(),
    title: form.title.trim(),
    subtitle: form.subtitle.trim(),
    section_type: form.section_type,
    data_source: form.data_source,
    category_id: form.category_id ? Number(form.category_id) : null,
    item_limit: Number(form.item_limit || 12),
    more_link: form.more_link.trim(),
    color: form.color,
    image_file_id: fileId(form.imageFile),
    status: form.status ? 1 : 0,
    sort: Number(form.sort || 0),
    config: { layout: form.display_style, show_date: form.show_date },
  }
  saving.value = true
  try {
    if (form.id) {
      await updateHomeSection(form.id, payload)
      notification.success('板块已更新')
    } else {
      await createHomeSection(payload)
      notification.success('板块已创建')
    }
    emit('success')
    emit('update:modelValue', false)
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  try {
    const result = await getCategories({ page: 1, page_size: 100, status: 1 })
    const rows = Array.isArray(result) ? result : (result?.items || [])
    categoryOptions.value = rows.map(item => ({ title: item.name, value: Number(item.id) }))
  } catch { categoryOptions.value = [] }
})
</script>

<template>
  <VDialog
    :model-value="modelValue"
    content-class="user-detail-dialog"
    width="560"
    max-width="100%"
    location="right"
    transition="slide-x-reverse-transition"
    :z-index="3200"
    scrollable
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <VCard class="section-form admin-form" rounded="0">
      <header>
        <div>
          <h2>{{ form.id ? '编辑板块' : '新建板块' }}</h2>
          <p>配置首页板块、右下角装饰图与数据来源</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VForm ref="formRef" class="form-body">
        <VTextField
          v-model="form.code"
          label="板块代码"
          hint="小写字母开头，如 home_list_games"
          persistent-hint
          variant="outlined"
          density="comfortable"
          :disabled="!!form.id"
          :rules="[(v) => !!String(v||'').trim() || '必填']"
        />
        <VTextField v-model="form.title" label="标题" variant="outlined" density="comfortable" :rules="[(v) => !!String(v||'').trim() || '必填']" />
        <VTextField v-model="form.subtitle" label="副标题" variant="outlined" density="comfortable" />
        <AppFileField
          v-model="form.imageFile"
          label="右下角装饰图"
          file-type="image"
          accept="image/*"
          subdir="home-sections"
        />
        <VTextField
          v-model="form.color"
          type="color"
          label="卡片底色"
          variant="outlined"
          density="comfortable"
          hide-details
          class="color-field"
        />
        <div class="grid-2">
          <VSelect v-model="form.section_type" :items="SECTION_TYPES" label="板块类型" variant="outlined" density="comfortable" />
          <VSelect v-model="form.data_source" :items="DATA_SOURCES" label="数据来源" variant="outlined" density="comfortable" />
        </div>
        <VSelect v-model="form.display_style" :items="DISPLAY_STYLES" label="展示样式" variant="outlined" density="comfortable" />
        <VSelect
          v-if="form.data_source === 'category'"
          v-model="form.category_id"
          :items="categoryOptions"
          label="分类 ID"
          variant="outlined"
          density="comfortable"
          clearable
        />
        <div class="grid-2">
          <VTextField v-model.number="form.item_limit" type="number" min="1" label="展示数量" variant="outlined" density="comfortable" />
          <VTextField v-model.number="form.sort" type="number" label="排序" variant="outlined" density="comfortable" />
        </div>
        <VTextField v-model="form.more_link" label="查看更多链接" variant="outlined" density="comfortable" />
        <div class="switch-row">
          <span>启用</span>
          <VSwitch v-model="form.status" color="primary" density="compact" hide-details />
        </div>
      </VForm>
      <VDivider />
      <footer>
        <VBtn variant="text" :disabled="saving" @click="$emit('update:modelValue', false)">取消</VBtn>
        <VBtn color="primary" :loading="saving" @click="submit">保存</VBtn>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.section-form{display:flex;height:100dvh;flex-direction:column;background:rgb(var(--v-theme-surface))}
.section-form>header{display:flex;padding:17px 20px;align-items:center;justify-content:space-between;flex:none}
.section-form h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.section-form header p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.form-body{display:grid;min-height:0;padding:18px 20px;gap:12px;overflow:auto;flex:1}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.switch-row{display:flex;align-items:center;justify-content:space-between}
.color-field :deep(input[type=color]){width:100%;min-height:28px;padding:0;border:0;cursor:pointer}
.section-form>footer{display:flex;padding:14px 20px;justify-content:flex-end;gap:8px;flex:none}
@media(max-width:560px){.grid-2{grid-template-columns:1fr}}
</style>
