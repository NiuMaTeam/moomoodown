<script setup>
import { createUserLevel, updateUserLevel } from '@/api/membership'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'
import AppFileField from '@/components/common/file/AppFileField.vue'

const props = defineProps({
  modelValue: Boolean,
  level: { type: Object, default: null },
})
const emit = defineEmits(['update:modelValue', 'success'])

const notification = useNotificationStore()
const formRef = ref()
const saving = ref(false)
const defaults = () => ({
  id: null,
  level: 1,
  name: '',
  icon_file_id: null,
  icon_file: null,
  color: '#94a3b8',
  min_experience: 0,
  max_experience: null,
  benefits: [],
  description: '',
  status: true,
  sort: 0,
})
const form = reactive(defaults())

function normalizeBenefits(raw) {
  if (Array.isArray(raw)) {
    return raw.map((item, index) => ({
      id: `${Date.now()}-${index}`,
      text: typeof item === 'string' ? item : String(item?.text || '')
    })).filter(item => item.text.trim())
  }
  if (!raw || typeof raw !== 'object') return []
  return Object.entries(raw).flatMap(([key, value], index) => {
    if (value === false || value == null || value === '') return []
    return [{ id: `${Date.now()}-${index}`, text: value === true ? key : `${key}：${value}` }]
  })
}

function addBenefit() {
  form.benefits.push({ id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`, text: '' })
  nextTick(() => document.querySelector('.user-benefit-row:last-child input')?.focus())
}

function removeBenefit(index) {
  form.benefits.splice(index, 1)
}

function moveBenefit(index, offset) {
  const target = index + offset
  if (target < 0 || target >= form.benefits.length) return
  const [item] = form.benefits.splice(index, 1)
  form.benefits.splice(target, 0, item)
}

watch(() => props.modelValue, (open) => {
  if (!open) return
  const src = props.level
  Object.assign(form, defaults(), src ? {
    id: src.id,
    level: Number(src.level || 1),
    name: src.name,
    icon_file_id: src.icon_file_id || null,
    icon_file: src.icon_file_id
      ? { id: src.icon_file_id, url: src.icon_url || '', original_name: src.name || 'icon' }
      : null,
    color: src.color || '#94a3b8',
    min_experience: Number(src.min_experience || 0),
    max_experience: src.max_experience == null ? null : Number(src.max_experience),
    benefits: normalizeBenefits(src.benefits),
    description: src.description || '',
    status: Number(src.status) === 1,
    sort: Number(src.sort || 0),
  } : {})
})

function onIconChange(file) {
  form.icon_file = file
  form.icon_file_id = file?.id || null
}

async function submit() {
  const result = await formRef.value?.validate()
  if (!result?.valid) return

  const benefits = form.benefits.map(item => item.text.trim()).filter(Boolean)

  const payload = {
    level: Number(form.level),
    name: form.name.trim(),
    icon_file_id: form.icon_file_id || null,
    color: form.color,
    min_experience: Number(form.min_experience),
    max_experience: form.max_experience === null || form.max_experience === '' ? null : Number(form.max_experience),
    benefits,
    description: form.description,
    status: form.status ? 1 : 0,
    sort: Number(form.sort || 0),
  }

  saving.value = true
  try {
    if (form.id) {
      await updateUserLevel(form.id, payload)
      notification.success('等级已更新')
    } else {
      await createUserLevel(payload)
      notification.success('等级已创建')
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
    width="560"
    max-width="100%"
    location="right"
    transition="slide-x-reverse-transition"
    :z-index="3200"
    scrollable
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <VCard class="level-form admin-form" rounded="0">
      <header>
        <div>
          <h2>{{ level ? '编辑用户等级' : '新建用户等级' }}</h2>
          <p>配置等级徽章、经验区间与权益说明。</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VForm ref="formRef" class="form-scroll">
        <div class="grid">
          <VTextField
            v-model.number="form.level"
            type="number"
            label="等级数值"
            min="1"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
            :rules="[(v) => Number(v) >= 1 || '必填']"
          />
          <VTextField
            v-model="form.name"
            label="等级名称"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
            :rules="[(v) => !!String(v||'').trim() || '必填']"
          />

          <AppFileField
            class="span-2"
            :model-value="form.icon_file"
            label="等级徽章 / 图标"
            file-type="image"
            accept="image/*"
            subdir="user-level-icons"
            variant="inline"
            placeholder="上传或从文件库选择"
            @update:model-value="onIconChange"
          />

          <VTextField
            v-model="form.color"
            type="color"
            label="主题色"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
          <VTextField
            v-model.number="form.sort"
            type="number"
            label="排序"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
          <VTextField
            v-model.number="form.min_experience"
            type="number"
            label="最低经验"
            min="0"
            hint=" "
            persistent-hint
            variant="outlined"
            density="comfortable"
          />
          <VTextField
            v-model.number="form.max_experience"
            type="number"
            label="最高经验"
            min="0"
            hint="最高级可留空"
            persistent-hint
            clearable
            variant="outlined"
            density="comfortable"
          />
          <VTextarea
            v-model="form.description"
            label="说明"
            rows="2"
            auto-grow
            class="span-2"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
          />
          <div class="user-benefit-editor span-2">
            <div class="user-benefit-heading">
              <div><strong>等级权益</strong><span>逐条填写前台展示的等级权益说明</span></div>
              <VBtn size="small" variant="tonal" color="primary" prepend-icon="mdi-plus" @click="addBenefit">添加权益</VBtn>
            </div>
            <div v-if="form.benefits.length" class="user-benefit-list">
              <div v-for="(benefit, index) in form.benefits" :key="benefit.id" class="user-benefit-row">
                <span>{{ String(index + 1).padStart(2, '0') }}</span>
                <VTextField v-model="benefit.text" placeholder="例如：每日签到额外获得经验" variant="outlined" density="compact" hide-details />
                <div>
                  <VBtn icon="mdi-arrow-up" variant="text" size="x-small" :disabled="index === 0" title="上移" @click="moveBenefit(index, -1)" />
                  <VBtn icon="mdi-arrow-down" variant="text" size="x-small" :disabled="index === form.benefits.length - 1" title="下移" @click="moveBenefit(index, 1)" />
                  <VBtn icon="mdi-delete-outline" variant="text" size="x-small" color="error" title="删除" @click="removeBenefit(index)" />
                </div>
              </div>
            </div>
            <button v-else class="user-benefit-empty" type="button" @click="addBenefit"><VIcon icon="mdi-text-box-plus-outline" />暂无权益，点击添加</button>
          </div>
          <VSwitch
            v-model="form.status"
            label="启用等级"
            color="primary"
            density="compact"
            hide-details
            class="span-2"
          />
        </div>
      </VForm>
      <VDivider />
      <footer>
        <VBtn variant="text" @click="$emit('update:modelValue', false)">取消</VBtn>
        <VBtn color="primary" :loading="saving" prepend-icon="mdi-content-save-outline" @click="submit">保存</VBtn>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.level-form{display:flex;height:100dvh;flex-direction:column;background:rgb(var(--v-theme-surface))}
header{display:flex;min-height:92px;padding:17px 20px;align-items:center;justify-content:space-between;flex:none}
header h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
header p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.form-scroll{min-height:0;flex:1;overflow-y:auto;padding:18px 20px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 14px;align-items:start}
.span-2{grid-column:1/-1}
.user-benefit-editor{display:grid;padding:14px;border:1px solid rgba(var(--v-theme-on-surface),.14);border-radius:8px;gap:12px}.user-benefit-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}.user-benefit-heading>div{display:grid;gap:3px}.user-benefit-heading strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}.user-benefit-heading span{color:var(--admin-muted);font-size:var(--admin-font-xs)}.user-benefit-list{display:grid;gap:8px}.user-benefit-row{display:grid;grid-template-columns:25px minmax(0,1fr) 92px;align-items:center;gap:7px}.user-benefit-row>span{color:var(--admin-muted);font-size:var(--admin-font-xs);text-align:center}.user-benefit-row>div:last-child{display:flex;justify-content:flex-end}.user-benefit-empty{display:grid;min-height:72px;place-items:center;align-content:center;gap:5px;border:1px dashed rgba(var(--v-theme-on-surface),.18);border-radius:7px;background:transparent;color:var(--admin-muted);cursor:pointer;font-size:var(--admin-font-sm)}
footer{display:flex;min-height:70px;padding:12px 20px;justify-content:flex-end;gap:8px;flex:none}
@media(max-width:640px){.grid{grid-template-columns:1fr}.span-2{grid-column:auto}}
</style>
