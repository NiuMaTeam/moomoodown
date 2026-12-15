<script setup>
import { grantUserMembership } from '@/api/users'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const props = defineProps({
  modelValue: Boolean,
  user: { type: Object, default: null },
  levels: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue', 'success'])

const notification = useNotificationStore()
const formRef = ref()
const saving = ref(false)
const form = reactive({
  membership_level_id: null,
  days: null,
  useCustomDays: false,
})

const levelItems = computed(() => props.levels.map((item) => ({
  title: `${item.name}（¥${item.price} / ${item.duration_days === 0 ? '永久' : `${item.duration_days} 天`}）`,
  value: item.id,
})))

const selectedLevel = computed(() => props.levels.find((item) => item.id === form.membership_level_id) || null)
const displayName = computed(() => props.user?.nickname || props.user?.username || '—')

watch(() => props.modelValue, (open) => {
  if (!open) return
  const currentLevelId = props.user?.membership?.membership_level_id
  form.membership_level_id = currentLevelId || props.levels[0]?.id || null
  form.days = null
  form.useCustomDays = false
})

async function submit() {
  const result = await formRef.value?.validate()
  if (!result?.valid || !props.user?.id) return
  saving.value = true
  try {
    const payload = { membership_level_id: form.membership_level_id }
    if (form.useCustomDays && form.days !== null && form.days !== '') {
      payload.days = Number(form.days)
    }
    const updated = await grantUserMembership(props.user.id, payload)
    notification.success('会员已开通')
    emit('success', updated)
    emit('update:modelValue', false)
  } catch (error) {
    notification.error(getApiError(error, '开通会员失败'))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <VDialog :model-value="modelValue" width="480" @update:model-value="$emit('update:modelValue', $event)">
    <VCard class="membership-dialog">
      <header>
        <div>
          <h3>开通 / 续期会员</h3>
          <p>为「{{ displayName }}」开通会员。已生效会员将从当前到期日续期。</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VForm ref="formRef" class="dialog-body">
        <VSelect
          v-model="form.membership_level_id"
          :items="levelItems"
          label="会员档位"
          :rules="[(v) => !!v || '请选择会员档位']"
        />
        <div v-if="selectedLevel" class="level-hint">
          默认有效期：{{ selectedLevel.duration_days === 0 ? '永久' : `${selectedLevel.duration_days} 天` }}
          · 售价 ¥{{ selectedLevel.price }}
        </div>
        <VSwitch
          v-model="form.useCustomDays"
          label="自定义有效天数（0 = 永久）"
          color="primary"
          density="compact"
          hide-details
          class="mb-2"
        />
        <VTextField
          v-if="form.useCustomDays"
          v-model.number="form.days"
          type="number"
          label="有效天数"
          min="0"
          max="3650"
          :rules="[(v) => (v !== null && v !== '' && Number(v) >= 0) || '请输入有效天数']"
        />
      </VForm>
      <VDivider />
      <footer>
        <VBtn variant="text" @click="$emit('update:modelValue', false)">取消</VBtn>
        <VBtn color="primary" :loading="saving" prepend-icon="mdi-crown-outline" @click="submit">确认开通</VBtn>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.membership-dialog header{display:flex;padding:18px 20px;align-items:flex-start;justify-content:space-between;gap:12px}
.membership-dialog header h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.membership-dialog header p{margin:6px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.dialog-body{display:grid;padding:18px 20px;gap:8px}
.level-hint{margin:-2px 0 8px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.membership-dialog footer{display:flex;padding:12px 20px;justify-content:flex-end;gap:8px}
</style>
