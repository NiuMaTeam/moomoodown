<script setup>
import {
  PhCamera,
  PhCheck,
  PhEnvelope,
  PhGenderIntersex,
  PhUser
} from '@phosphor-icons/vue'

const props = defineProps({
  user: { type: Object, required: true },
  saving: { type: Boolean, default: false }
})
const emit = defineEmits(['save'])

const { uploadImage } = useUploadApi()

const avatarInput = ref(null)
const uploading = ref(false)
const uploadError = ref('')
const birthdayMenu = ref(false)

const NAME_MIN = 2
const NAME_MAX = 20
const NAME_PATTERN = /^[\u4e00-\u9fff\u3400-\u4dbfa-zA-Z0-9_]+$/
const EMOJI_PATTERN = /[\u{1F000}-\u{1FFFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}]/u

const form = reactive({
  name: props.user.name || '',
  email: props.user.email || '',
  bio: props.user.bio || '',
  gender: Number(props.user.gender ?? 0),
  birthday: props.user.birthday || '',
  avatar: props.user.avatar || '',
  avatarFileId: props.user.avatarFileId || props.user.avatar_file_id || null
})

const nameError = ref('')

const genderOptions = [
  { title: '保密', value: 0 },
  { title: '男', value: 1 },
  { title: '女', value: 2 }
]

const validateName = (raw) => {
  const name = String(raw || '').trim().replace(/\s+/g, '')
  if (!name) return '用户名不能为空'
  if (name.length < NAME_MIN || name.length > NAME_MAX) {
    return `用户名长度为 ${NAME_MIN}–${NAME_MAX} 个字符`
  }
  if (EMOJI_PATTERN.test(name)) return '用户名不能包含表情符号'
  if (!NAME_PATTERN.test(name)) return '用户名仅支持中文、字母、数字和下划线'
  if (name.startsWith('_') || name.endsWith('_')) return '用户名不能以下划线开头或结尾'
  return ''
}

const syncForm = (next = {}) => {
  form.name = next.name || next.nickname || ''
  form.email = next.email || ''
  form.bio = next.bio || ''
  form.gender = Number(next.gender ?? 0)
  form.birthday = next.birthday || ''
  form.avatar = next.avatar || next.avatar_url || ''
  form.avatarFileId = next.avatarFileId ?? next.avatar_file_id ?? null
}

watch(() => props.user, syncForm, { deep: true })

const pickAvatar = () => {
  if (props.saving || uploading.value) return
  avatarInput.value?.click()
}

const handleAvatar = async (event) => {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return

  if (!file.type.startsWith('image/')) {
    uploadError.value = '请选择图片文件'
    return
  }
  if (file.size > 5 * 1024 * 1024) {
    uploadError.value = '头像不能超过 5MB'
    return
  }

  uploading.value = true
  uploadError.value = ''
  try {
    const result = await uploadImage(file, 'avatar')
    form.avatar = result?.url || ''
    form.avatarFileId = result?.id || null
    if (!form.avatarFileId) {
      uploadError.value = '上传成功但未返回文件 ID'
    }
  } catch (error) {
    uploadError.value = error?.message || '头像上传失败'
  } finally {
    uploading.value = false
  }
}

const save = () => {
  const name = form.name.trim().replace(/\s+/g, '')
  form.name = name
  nameError.value = validateName(name)
  if (nameError.value) return

  emit('save', {
    name,
    bio: form.bio.trim(),
    gender: Number(form.gender || 0),
    birthday: form.birthday || null,
    avatarFileId: form.avatarFileId || null,
    avatar: form.avatar
  })
}

const setBirthday = (value) => {
  if (!value) { form.birthday = ''; birthdayMenu.value = false; return }
  const date = value instanceof Date ? value : new Date(value)
  if (!Number.isNaN(date.getTime())) form.birthday = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
  birthdayMenu.value = false
}
</script>

<template>
  <VCard class="profile-editor" rounded="xl" elevation="0">
    <div class="editor-body">
      <header class="editor-heading"><strong>编辑个人资料</strong><span>完善资料，让其他用户更容易认识你</span></header>
      <section class="avatar-section">
        <div class="avatar-wrap">
          <VAvatar size="104" color="primary">
            <VImg v-if="form.avatar" :src="form.avatar" cover />
            <span v-else>{{ (form.name || 'U').slice(0, 1).toUpperCase() }}</span>
          </VAvatar>
          <button
            type="button"
            class="avatar-btn"
            :disabled="saving || uploading"
            aria-label="上传头像"
            @click="pickAvatar"
          >
            <PhCamera />
          </button>
          <input
            ref="avatarInput"
            type="file"
            accept="image/jpeg,image/png,image/gif,image/webp"
            hidden
            @change="handleAvatar"
          >
        </div>
        <div>
          <strong>个人头像</strong>
          <p>支持 JPG / PNG / WEBP / GIF，建议正方形，大小不超过 5MB。</p>
          <small v-if="uploading" class="upload-tip">正在上传…</small>
          <small v-else-if="uploadError" class="upload-error">{{ uploadError }}</small>
          <small v-else-if="form.avatarFileId" class="upload-tip">头像已更新，保存资料后生效</small>
        </div>
      </section>

      <VDivider />

      <VForm class="profile-form" @submit.prevent="save">
        <div class="form-grid">
          <VTextField
            v-model="form.name"
            label="用户名"
            :maxlength="NAME_MAX"
            counter
            :disabled="saving || uploading"
            :error-messages="nameError"
            hint="2–20 个字符，支持中文、字母、数字和下划线，需唯一"
            persistent-hint
            @update:model-value="nameError = ''"
          >
            <template #prepend-inner><PhUser /></template>
          </VTextField>
          <VTextField v-model="form.email" label="邮箱地址" type="email" readonly disabled>
            <template #prepend-inner><PhEnvelope /></template>
          </VTextField>
          <VSelect
            v-model="form.gender"
            :items="genderOptions"
            item-title="title"
            item-value="value"
            label="性别"
            :disabled="saving || uploading"
          >
            <template #prepend-inner><PhGenderIntersex /></template>
          </VSelect>
          <VMenu v-model="birthdayMenu" :close-on-content-click="false" location="bottom start" :offset="6">
            <template #activator="{ props: menuProps }"><VTextField v-bind="menuProps" v-model="form.birthday" label="生日" readonly clearable prepend-inner-icon="mdi-calendar-month-outline" :disabled="saving || uploading" @click:clear="form.birthday = ''" /></template>
            <VDatePicker locale="zh-CN" :model-value="form.birthday ? new Date(`${form.birthday}T00:00:00`) : null" :max="new Date()" color="primary" title="选择生日" hide-header @update:model-value="setBirthday" />
          </VMenu>
        </div>

        <VTextarea
          v-model="form.bio"
          label="个人简介"
          rows="4"
          maxlength="200"
          counter
          auto-grow
          :disabled="saving || uploading"
        />

        <div class="privacy-note">
          <strong>资料展示说明</strong>
          <span>用户名、头像、性别、生日和个人简介会展示在个人中心；邮箱仅用于账号验证，不可直接修改。</span>
        </div>

        <div class="form-actions">
          <VBtn to="/user" variant="text" :disabled="saving || uploading">取消</VBtn>
          <VBtn type="submit" color="primary" :loading="saving" :disabled="uploading">
            <PhCheck />保存资料
          </VBtn>
        </div>
      </VForm>
    </div>
  </VCard>
</template>

<style scoped lang="scss">
.profile-editor{overflow:hidden;border:1px solid #e1e7ee;background:rgba(255,255,255,.96)}.editor-cover{display:grid;min-height:150px;padding:30px 36px;align-content:center;background:linear-gradient(120deg,rgba(26,91,184,.95),rgba(59,130,246,.91),rgba(33,174,183,.88)),url("/images/site-background.png") center/cover;color:#fff}.editor-cover span{font-size:9px;font-weight:750;letter-spacing:.16em;opacity:.7}.editor-cover strong{margin-top:8px;font-size:25px}.editor-cover small{margin-top:7px;color:rgba(255,255,255,.78)}.editor-body{padding:28px 36px}.avatar-section{display:flex;padding-bottom:26px;align-items:center;gap:20px}.avatar-wrap{position:relative;flex:none}.avatar-wrap :deep(.v-avatar){font-size:32px;font-weight:800}.avatar-btn{position:absolute;right:0;bottom:2px;display:grid;width:34px;height:34px;place-items:center;border:3px solid #fff;border-radius:50%;background:#3b82f6;color:#fff;cursor:pointer}.avatar-btn:disabled{opacity:.6;cursor:wait}.avatar-section>div:last-child{display:grid;gap:6px}.avatar-section p{margin:0;color:#8d96a2;font-size:11px}.upload-tip{color:#3b82f6;font-size:11px}.upload-error{color:#e2556d;font-size:11px}.profile-form{padding-top:28px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px 16px}.profile-form :deep(.v-field__prepend-inner svg){width:18px;color:#798593}.privacy-note{display:grid;margin-top:5px;padding:14px;border-radius:10px;background:#f5f8fc;gap:4px}.privacy-note strong{font-size:11px}.privacy-note span{color:#8993a0;font-size:10px}.form-actions{display:flex;margin-top:24px;justify-content:flex-end;gap:8px}.form-actions :deep(.v-btn__content){gap:5px}@media(max-width:600px){.editor-cover{min-height:125px;padding:24px}.editor-body{padding:22px 18px}.avatar-section{align-items:flex-start}.form-grid{grid-template-columns:1fr}}
.profile-editor{border-color:rgba(var(--v-theme-on-surface),.1);background:rgb(var(--v-theme-surface))}.editor-heading{display:grid;padding-bottom:20px;margin-bottom:24px;border-bottom:1px solid rgba(var(--v-theme-on-surface),.08);gap:5px}.editor-heading strong{font-size:18px}.editor-heading span{color:rgba(var(--v-theme-on-surface),.55);font-size:11px}
.privacy-note strong,.privacy-note span{font-size:12px;line-height:1.6}
</style>
