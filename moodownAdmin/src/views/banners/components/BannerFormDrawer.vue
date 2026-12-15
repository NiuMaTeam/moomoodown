<script setup>
import { createBanner, updateBanner } from '@/api/banners'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'
import AppFileField from '@/components/common/file/AppFileField.vue'
import { BANNER_POSITIONS, BANNER_TARGET_TYPES } from '../config/bannerOptions'

const props = defineProps({
  modelValue: Boolean,
  banner: { type: Object, default: null },
})
const emit = defineEmits(['update:modelValue', 'success'])

const notification = useNotificationStore()
const formRef = ref()
const saving = ref(false)
const defaults = () => ({
  id: null,
  title: '',
  subtitle: '',
  imageFile: null,
  mobileImageFile: null,
  position: 'home',
  position_value: '',
  target_type: 'none',
  target_resource_id: null,
  target_category_id: null,
  target_url: '',
  open_target: '_self',
  status: true,
  sort: 0,
  started_at: '',
  ended_at: '',
})
const form = reactive(defaults())

watch(() => props.modelValue, (open) => {
  if (!open) return
  const src = props.banner
  Object.assign(form, defaults(), src ? {
    id: src.id,
    title: src.title || '',
    subtitle: src.subtitle || '',
    imageFile: src.image || (src.image_file_id ? { id: src.image_file_id, url: src.image_url } : null),
    mobileImageFile: src.mobile_image || (src.mobile_image_file_id ? { id: src.mobile_image_file_id } : null),
    position: src.position || 'home',
    position_value: src.position_value || '',
    target_type: src.target_type || 'none',
    target_resource_id: src.target_resource_id,
    target_category_id: src.target_category_id,
    target_url: src.target_url || '',
    open_target: src.open_target || '_self',
    status: Number(src.status) === 1,
    sort: Number(src.sort || 0),
    started_at: src.started_at || '',
    ended_at: src.ended_at || '',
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
  const imageId = fileId(form.imageFile)
  if (!imageId) {
    notification.error('请选择 Banner 图片')
    return
  }

  const payload = {
    title: form.title.trim(),
    subtitle: form.subtitle.trim(),
    image_file_id: imageId,
    mobile_image_file_id: fileId(form.mobileImageFile),
    position: form.position,
    position_value: form.position_value.trim(),
    target_type: form.target_type,
    target_resource_id: ['resource', 'article'].includes(form.target_type) && form.target_resource_id
      ? Number(form.target_resource_id)
      : null,
    target_category_id: form.target_type === 'category' && form.target_category_id
      ? Number(form.target_category_id)
      : null,
    target_url: form.target_type === 'external_url' ? form.target_url.trim() : '',
    open_target: form.open_target,
    status: form.status ? 1 : 0,
    sort: Number(form.sort || 0),
    started_at: form.started_at || null,
    ended_at: form.ended_at || null,
  }

  saving.value = true
  try {
    if (form.id) {
      await updateBanner(form.id, payload)
      notification.success('Banner 已更新')
    } else {
      await createBanner(payload)
      notification.success('Banner 已创建')
    }
    emit('success')
    emit('update:modelValue', false)
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <VDialog
    :model-value="modelValue"
    content-class="user-detail-dialog"
    width="640"
    max-width="100%"
    location="right"
    transition="slide-x-reverse-transition"
    :z-index="3200"
    scrollable
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <VCard class="banner-form admin-form" rounded="0">
      <header>
        <div>
          <h2>{{ form.id ? '编辑 Banner' : '新建 Banner' }}</h2>
          <p>配置展示位置、图片与跳转目标</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VForm ref="formRef" class="form-body">
        <VTextField v-model="form.title" label="标题" variant="outlined" density="comfortable" :rules="[(v) => !!String(v||'').trim() || '必填']" />
        <VTextField v-model="form.subtitle" label="副标题" variant="outlined" density="comfortable" />
        <AppFileField v-model="form.imageFile" label="PC 图片" file-type="image" accept="image/*" subdir="banners" />
        <AppFileField v-model="form.mobileImageFile" label="移动端图片（可选）" file-type="image" accept="image/*" subdir="banners" />
        <div class="grid-2">
          <VSelect v-model="form.position" :items="BANNER_POSITIONS" label="展示位置" variant="outlined" density="comfortable" />
          <VTextField v-model="form.position_value" label="位置附加值" hint="如分类 slug" persistent-hint variant="outlined" density="comfortable" />
        </div>
        <VSelect v-model="form.target_type" :items="BANNER_TARGET_TYPES" label="跳转类型" variant="outlined" density="comfortable" />
        <VTextField
          v-if="form.target_type === 'resource' || form.target_type === 'article'"
          v-model.number="form.target_resource_id"
          type="number"
          label="目标资源 ID"
          variant="outlined"
          density="comfortable"
        />
        <VTextField
          v-if="form.target_type === 'category'"
          v-model.number="form.target_category_id"
          type="number"
          label="目标分类 ID"
          variant="outlined"
          density="comfortable"
        />
        <VTextField
          v-if="form.target_type === 'external_url'"
          v-model="form.target_url"
          label="跳转链接"
          variant="outlined"
          density="comfortable"
        />
        <div class="grid-2">
          <VSelect
            v-model="form.open_target"
            :items="[{ title: '当前窗口', value: '_self' }, { title: '新窗口', value: '_blank' }]"
            label="打开方式"
            variant="outlined"
            density="comfortable"
          />
          <VTextField v-model.number="form.sort" type="number" label="排序" variant="outlined" density="comfortable" />
        </div>
        <div class="grid-2">
          <VTextField v-model="form.started_at" label="开始时间" placeholder="YYYY-MM-DD HH:mm:ss" variant="outlined" density="comfortable" />
          <VTextField v-model="form.ended_at" label="结束时间" placeholder="YYYY-MM-DD HH:mm:ss" variant="outlined" density="comfortable" />
        </div>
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
.banner-form{display:flex;height:100dvh;flex-direction:column;background:rgb(var(--v-theme-surface))}
.banner-form>header{display:flex;padding:17px 20px;align-items:center;justify-content:space-between;flex:none}
.banner-form h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.banner-form header p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.form-body{display:grid;min-height:0;padding:18px 20px;gap:12px;overflow:auto;flex:1}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.switch-row{display:flex;align-items:center;justify-content:space-between}
.banner-form>footer{display:flex;padding:14px 20px;justify-content:flex-end;gap:8px;flex:none}
@media(max-width:560px){.grid-2{grid-template-columns:1fr}}
</style>
