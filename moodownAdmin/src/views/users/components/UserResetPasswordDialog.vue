<script setup>
import { resetUserPassword } from '@/api/users'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const props = defineProps({
  modelValue: Boolean,
  user: { type: Object, default: null },
})
const emit = defineEmits(['update:modelValue', 'success'])

const notification = useNotificationStore()
const formRef = ref()
const saving = ref(false)
const form = reactive({
  password: '',
  password_confirmation: '',
})

const displayName = computed(() => props.user?.nickname || props.user?.username || '—')

watch(() => props.modelValue, (open) => {
  if (!open) return
  form.password = ''
  form.password_confirmation = ''
})

async function submit() {
  const result = await formRef.value?.validate()
  if (!result?.valid || !props.user?.id) return
  saving.value = true
  try {
    await resetUserPassword(props.user.id, form.password, form.password_confirmation)
    notification.success('密码已重置，用户需重新登录')
    emit('success')
    emit('update:modelValue', false)
  } catch (error) {
    notification.error(getApiError(error, '重置密码失败'))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <VDialog :model-value="modelValue" width="440" @update:model-value="$emit('update:modelValue', $event)">
    <VCard class="reset-dialog admin-form">
      <header>
        <div>
          <h3>重置密码</h3>
          <p>为「{{ displayName }}」设置新密码，重置后其现有登录会话将失效。</p>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="$emit('update:modelValue', false)" />
      </header>
      <VDivider />
      <VForm ref="formRef" class="body">
        <VTextField
          v-model="form.password"
          type="password"
          label="新密码"
          autocomplete="new-password"
          :rules="[
            (v) => !!String(v || '').trim() || '请输入新密码',
            (v) => String(v || '').length >= 6 || '至少 6 位',
          ]"
        />
        <VTextField
          v-model="form.password_confirmation"
          type="password"
          label="确认密码"
          autocomplete="new-password"
          :rules="[
            (v) => !!String(v || '').trim() || '请再次输入密码',
            (v) => v === form.password || '两次输入不一致',
          ]"
        />
      </VForm>
      <VDivider />
      <footer>
        <VBtn variant="text" @click="$emit('update:modelValue', false)">取消</VBtn>
        <VBtn color="primary" :loading="saving" prepend-icon="mdi-key-outline" @click="submit">确认重置</VBtn>
      </footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.reset-dialog header{display:flex;padding:18px 20px;align-items:flex-start;justify-content:space-between;gap:12px}
.reset-dialog header h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.reset-dialog header p{margin:6px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.body{display:grid;padding:18px 20px;gap:4px}
footer{display:flex;padding:12px 20px;justify-content:flex-end;gap:8px}
</style>
