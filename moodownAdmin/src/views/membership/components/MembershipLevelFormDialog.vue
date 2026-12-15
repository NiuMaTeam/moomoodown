<script setup>
import { createMembershipLevel, updateMembershipLevel } from '@/api/membership'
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
  code: '',
  name: '',
  icon_file_id: null,
  icon_file: null,
  color: '#f59e0b',
  price: 0,
  original_price: 0,
  duration_days: 30,
  discount_rate: 100,
  daily_points: 0,
  daily_download_limit: 0,
  benefits: [],
  description: '',
  status: true,
  sort: 0,
})
const form = reactive(defaults())

const benefitLabels = {
  member_badge: '会员专属标识',
  priority_support: '优先技术支持',
  resource_discount: value => `资源购买享${value}`,
  free_resource_level: value => `${String(value).toUpperCase()} 专属资源免费`,
}

function normalizeBenefits(raw) {
  if (Array.isArray(raw)) {
    return raw
      .map(item => typeof item === 'string' ? item.trim() : '')
      .filter(Boolean)
      .map((text, index) => ({ id: `${Date.now()}-${index}`, text }))
  }
  if (!raw || typeof raw !== 'object') return []
  return Object.entries(raw).flatMap(([key, value], index) => {
    if (value === false || value == null || value === '') return []
    const formatter = benefitLabels[key]
    const text = typeof formatter === 'function'
      ? formatter(value)
      : (formatter || (value === true ? key : `${key}：${value}`))
    return [{ id: `${Date.now()}-${index}`, text }]
  })
}

function addBenefit() {
  form.benefits.push({ id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`, text: '' })
  nextTick(() => document.querySelector('.benefit-row:last-child input')?.focus())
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
    code: src.code,
    name: src.name,
    icon_file_id: src.icon_file_id || null,
    icon_file: src.icon_file_id
      ? { id: src.icon_file_id, url: src.icon_url || '', original_name: src.name || 'icon' }
      : null,
    color: src.color || '#f59e0b',
    price: Number(src.price || 0),
    original_price: Number(src.original_price || 0),
    duration_days: Number(src.duration_days || 0),
    discount_rate: Number(src.discount_rate || 100),
    daily_points: Number(src.daily_points || 0),
    daily_download_limit: Number(src.daily_download_limit || 0),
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
    code: form.code.trim(),
    name: form.name.trim(),
    icon_file_id: form.icon_file_id || null,
    color: form.color,
    price: Number(form.price),
    original_price: Number(form.original_price),
    duration_days: Number(form.duration_days),
    discount_rate: Number(form.discount_rate),
    daily_points: Number(form.daily_points),
    daily_download_limit: Number(form.daily_download_limit),
    benefits,
    description: form.description,
    status: form.status ? 1 : 0,
    sort: Number(form.sort || 0),
  }

  saving.value = true
  try {
    if (form.id) {
      await updateMembershipLevel(form.id, payload)
      notification.success('档位已更新')
    } else {
      await createMembershipLevel(payload)
      notification.success('档位已创建')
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
    <VCard class="level-form admin-form" rounded="0">
      <header>
        <div>
          <h2>{{ level ? '编辑 VIP 档位' : '新建 VIP 档位' }}</h2>
          <p>配置徽章、售价、有效期、资源折扣与签到额外积分。</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VForm ref="formRef" class="form-scroll">
        <section>
          <div class="grid">
            <VTextField
              v-model="form.name"
              label="档位名称"
              variant="outlined"
              density="comfortable"
              hide-details="auto"
              :rules="[(v) => !!String(v||'').trim() || '必填']"
            />
            <VTextField
              v-model="form.code"
              label="代码"
              placeholder="vip"
              variant="outlined"
              density="comfortable"
              hide-details="auto"
              :disabled="!!level"
              :rules="[(v) => /^[a-z][a-z0-9_]*$/.test(String(v||'')) || '小写字母开头']"
            />

            <AppFileField
              class="span-2"
              :model-value="form.icon_file"
              label="会员徽章 / 图标"
              file-type="image"
              accept="image/*"
              subdir="membership-icons"
              variant="inline"
              placeholder="上传或从文件库选择"
              @update:model-value="onIconChange"
            />

            <VTextField
              v-model="form.color"
              label="主题色"
              type="color"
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
              v-model.number="form.price"
              class="price-field"
              type="number"
              label="售价（元）"
              min="0"
              step="0.01"
              variant="outlined"
              density="comfortable"
              hide-details="auto"
            />
            <VTextField
              v-model.number="form.original_price"
              class="price-field"
              type="number"
              label="原价（元）"
              min="0"
              step="0.01"
              variant="outlined"
              density="comfortable"
              hide-details="auto"
            />

            <VTextField
              v-model.number="form.duration_days"
              type="number"
              label="有效天数"
              min="0"
              hint="0 = 永久"
              persistent-hint
              variant="outlined"
              density="comfortable"
            />
            <VTextField
              v-model.number="form.discount_rate"
              type="number"
              label="资源折扣(%)"
              min="0"
              max="100"
              hint=" "
              persistent-hint
              variant="outlined"
              density="comfortable"
            />
            <VTextField
              v-model.number="form.daily_points"
              type="number"
              label="每日签到额外积分"
              min="0"
              hint=" "
              persistent-hint
              variant="outlined"
              density="comfortable"
            />
            <VTextField
              v-model.number="form.daily_download_limit"
              type="number"
              label="每日下载限额"
              min="0"
              hint="0 = 不限制"
              persistent-hint
              variant="outlined"
              density="comfortable"
            />
            <VTextarea
              v-model="form.description"
              label="介绍"
              rows="2"
              auto-grow
              class="span-2"
              variant="outlined"
              density="comfortable"
              hide-details="auto"
            />
            <div class="benefit-editor span-2">
              <div class="benefit-heading">
                <div>
                  <strong>会员权益</strong>
                  <span>用于前台会员弹窗展示，可拖动顺序按钮调整排列</span>
                </div>
                <VBtn size="small" variant="tonal" color="primary" prepend-icon="mdi-plus" @click="addBenefit">添加权益</VBtn>
              </div>
              <div v-if="form.benefits.length" class="benefit-list">
                <div v-for="(benefit, index) in form.benefits" :key="benefit.id" class="benefit-row">
                  <span>{{ String(index + 1).padStart(2, '0') }}</span>
                  <VTextField
                    v-model="benefit.text"
                    :placeholder="index === 0 ? '例如：全站资源免费下载' : '请输入权益说明'"
                    variant="outlined"
                    density="compact"
                    hide-details
                  />
                  <div class="benefit-actions">
                    <VBtn icon="mdi-arrow-up" variant="text" size="x-small" :disabled="index === 0" title="上移" @click="moveBenefit(index, -1)" />
                    <VBtn icon="mdi-arrow-down" variant="text" size="x-small" :disabled="index === form.benefits.length - 1" title="下移" @click="moveBenefit(index, 1)" />
                    <VBtn icon="mdi-delete-outline" variant="text" size="x-small" color="error" title="删除" @click="removeBenefit(index)" />
                  </div>
                </div>
              </div>
              <button v-else class="benefit-empty" type="button" @click="addBenefit">
                <VIcon icon="mdi-text-box-plus-outline" size="22" />
                <span>暂未配置权益，点击添加</span>
              </button>
            </div>
            <VSwitch
              v-model="form.status"
              label="启用档位"
              color="primary"
              density="compact"
              hide-details
              class="span-2"
            />
          </div>
        </section>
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
.price-field{min-width:0}
.benefit-editor{display:grid;padding:14px;border:1px solid rgba(var(--v-theme-on-surface),.14);border-radius:8px;background:rgba(var(--v-theme-on-surface),.018);gap:11px}
.benefit-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}
.benefit-heading>div{display:grid;gap:3px}
.benefit-heading strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.benefit-heading span{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.benefit-list{display:grid;gap:7px}
.benefit-row{display:grid;width:100%;grid-template-columns:22px minmax(0,1fr) 104px;align-items:center;gap:8px;overflow:hidden}
.benefit-row>span{color:var(--admin-muted);font-size:var(--admin-font-xs);font-variant-numeric:tabular-nums;text-align:center}
.benefit-actions{display:flex;width:104px;min-width:104px;justify-content:flex-end;gap:2px}
.benefit-row :deep(.v-input){width:100%;min-width:0;max-width:100%}
.benefit-row :deep(.v-field){min-height:42px}
.benefit-row :deep(.v-field__input){min-height:42px;padding-inline:12px;font-size:var(--admin-font-sm)}
.benefit-empty{display:grid;min-height:72px;place-items:center;align-content:center;gap:5px;border:1px dashed rgba(var(--v-theme-on-surface),.18);border-radius:7px;background:transparent;color:var(--admin-muted);cursor:pointer;font-size:var(--admin-font-sm)}
.benefit-empty:hover{border-color:rgba(var(--v-theme-primary),.4);background:rgba(var(--v-theme-primary),.035);color:rgb(var(--v-theme-primary))}
footer{display:flex;min-height:70px;padding:12px 20px;justify-content:flex-end;gap:8px;flex:none}
@media(max-width:640px){
  .grid{grid-template-columns:1fr}
  .span-2{grid-column:auto}
  .benefit-heading{align-items:flex-start;flex-direction:column}
  .benefit-row{grid-template-columns:20px minmax(0,1fr)}
  .benefit-actions{grid-column:2}
}
</style>
