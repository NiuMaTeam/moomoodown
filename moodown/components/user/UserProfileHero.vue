<script setup>
import { PhBell, PhCalendarBlank, PhCamera, PhCrown, PhEnvelope, PhSpinnerGap } from '@phosphor-icons/vue'
import { formatJoinedAt } from '~/utils/userCenter'

const props = defineProps({
  user: { type: Object, required: true },
  unreadCount: { type: Number, default: 0 }
})

const avatarInput = ref(null)
const bannerInput = ref(null)
const uploadingAvatar = ref(false)
const uploadingBanner = ref(false)
const { uploadImage } = useUploadApi()
const { updateProfile: saveProfile } = useUserApi()
const { updateProfile } = useAuthState()
const { toastSuccess, toastError } = useAppToast()

function pickAvatar() {
  if (!uploadingAvatar.value) avatarInput.value?.click()
}

function pickBanner() {
  if (!uploadingBanner.value) bannerInput.value?.click()
}

async function handleBanner(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  if (!file.type.startsWith('image/')) return toastError('请选择图片文件')
  if (file.size > 10 * 1024 * 1024) return toastError('个人横幅不能超过 10MB')
  uploadingBanner.value = true
  try {
    const uploaded = await uploadImage(file, 'profile-banner')
    const fileId = Number(uploaded?.id || 0)
    if (!fileId) throw new Error('上传成功但未返回文件 ID')
    const result = await saveProfile({ profile_banner_file_id: fileId })
    updateProfile(result?.user || { profile_banner_file_id: fileId, profile_banner_url: uploaded?.url || '' })
    toastSuccess('个人横幅已更新')
  } catch (error) {
    toastError(error?.message || '个人横幅上传失败，请稍后重试')
  } finally {
    uploadingBanner.value = false
  }
}

async function handleAvatar(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  if (!file.type.startsWith('image/')) return toastError('请选择图片文件')
  if (file.size > 5 * 1024 * 1024) return toastError('头像不能超过 5MB')

  uploadingAvatar.value = true
  try {
    const uploaded = await uploadImage(file, 'avatar')
    const fileId = Number(uploaded?.id || 0)
    if (!fileId) throw new Error('上传成功但未返回文件 ID')
    const result = await saveProfile({ avatar_file_id: fileId })
    updateProfile(result?.user || {
      avatar_file_id: fileId,
      avatar_url: uploaded?.url || props.user.avatar
    })
    toastSuccess('头像已更新')
  } catch (error) {
    toastError(error?.message || '头像上传失败，请稍后重试')
  } finally {
    uploadingAvatar.value = false
  }
}
</script>

<template>
  <VCard class="profile-hero" rounded="xl" elevation="0">
    <div class="profile-cover" :style="user.profileBanner ? { backgroundImage: `url(${user.profileBanner})` } : undefined">
      <span class="cover-shade" />
      <button class="cover-uploader" type="button" :disabled="uploadingBanner" @click="pickBanner">
        <PhSpinnerGap v-if="uploadingBanner" class="avatar-spinner" />
        <PhCamera v-else />
        <span>{{ uploadingBanner ? '上传中' : '更换背景' }}</span>
      </button>
      <input ref="bannerInput" class="avatar-input" type="file" accept="image/png,image/jpeg,image/webp,image/gif" @change="handleBanner">
      <div class="member-floats">
        <div class="member-float" :style="{ '--member-color': user.vipColor || '#94a3b8' }">
          <img v-if="user.vipIcon" class="float-icon" :src="user.vipIcon" :alt="user.vip || 'VIP'">
          <PhCrown v-else weight="fill" />
          <div>
            <strong>{{ user.vip || '普通用户' }}</strong>
            <span>{{ user.vip ? '当前会员权益生效中' : '开通会员解锁更多下载与阅读权益' }}</span>
          </div>
        </div>
        <div class="member-float" :style="{ '--member-color': user.levelColor || '#94a3b8' }">
          <img v-if="user.levelIcon" class="float-icon" :src="user.levelIcon" :alt="user.levelName || '等级'">
          <PhCrown v-else weight="duotone" />
          <div>
            <strong>LV.{{ user.level }} {{ user.levelName }}</strong>
            <span>{{ user.membershipExpiresAt ? `会员至 ${user.membershipExpiresAt}` : '签到与消费可提升等级' }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="profile-bar">
      <button class="avatar-uploader" type="button" :disabled="uploadingAvatar" aria-label="更换头像" @click="pickAvatar">
        <VAvatar size="104" color="primary" class="profile-avatar">
          <img v-if="user.avatar" class="profile-avatar-image" :src="user.avatar" alt="">
          <span v-else>{{ (user.name || 'U').slice(0, 1).toUpperCase() }}</span>
        </VAvatar>
        <span class="avatar-mask">
          <PhSpinnerGap v-if="uploadingAvatar" class="avatar-spinner" />
          <PhCamera v-else />
          <small>{{ uploadingAvatar ? '上传中' : '更换头像' }}</small>
        </span>
      </button>
      <input ref="avatarInput" class="avatar-input" type="file" accept="image/png,image/jpeg,image/webp,image/gif" @change="handleAvatar">

      <div class="profile-copy">
        <div class="profile-name">
          <UserIdentityLine :user="user" :name="user.name" :link="false" name-tag="h1" size="lg" />
        </div>
        <div class="profile-meta">
          <span v-if="user.email"><PhEnvelope />{{ user.email }}</span>
          <span v-if="Number(user.gender) === 1">男</span>
          <span v-else-if="Number(user.gender) === 2">女</span>
          <span v-if="user.birthday">生日 {{ user.birthday }}</span>
          <span v-if="user.joinedAt"><PhCalendarBlank />加入于 {{ formatJoinedAt(user.joinedAt) }}</span>
        </div>
        <p class="profile-bio">{{ user.bio || '这家伙很懒，什么都没有写…' }}</p>
      </div>

      <div class="profile-actions">
        <VBtn to="/user/messages" icon variant="tonal" aria-label="站内信" class="bell-btn">
          <PhBell />
          <small v-if="unreadCount">{{ unreadCount > 99 ? '99+' : unreadCount }}</small>
        </VBtn>
      </div>
    </div>
  </VCard>
</template>

<style scoped lang="scss">
.member-float{background:linear-gradient(135deg,color-mix(in srgb,var(--member-color) 22%,rgba(255,255,255,.94)),color-mix(in srgb,var(--member-color) 52%,rgba(255,255,255,.84)));color:color-mix(in srgb,var(--member-color) 68%,#202733)}
.profile-avatar-image{display:block;width:100%;height:100%;object-fit:cover}
.profile-hero{overflow:hidden;border:1px solid #e1e7ee;background:#fff!important;box-shadow:0 15px 38px rgba(39,53,75,.09)!important}.profile-cover{position:relative;height:270px;background:url("/images/site-background.png") center 38%/cover no-repeat}.cover-shade{position:absolute;inset:0;background:linear-gradient(90deg,rgba(20,40,68,.08),rgba(20,40,68,.02) 58%,rgba(22,37,59,.16))}.member-floats{position:absolute;top:18px;right:20px;display:grid;width:224px;gap:10px}.member-float{display:grid;min-height:90px;padding:14px;grid-template-columns:34px 1fr;align-items:start;gap:9px;border:1px solid rgba(255,255,255,.36);border-radius:12px;color:#66430e;box-shadow:0 12px 25px rgba(29,43,65,.13);backdrop-filter:blur(7px)}.member-float>svg{width:29px;height:29px}
.cover-uploader{position:absolute;z-index:2;right:18px;bottom:17px;display:flex;height:34px;padding:0 12px;align-items:center;gap:6px;border:1px solid rgba(255,255,255,.4);border-radius:9px;background:rgba(16,24,38,.45);color:#fff;cursor:pointer;font-size:10px;backdrop-filter:blur(8px);transition:background .2s,transform .2s}.cover-uploader:hover{background:rgba(16,24,38,.65);transform:translateY(-1px)}.cover-uploader svg{width:16px;height:16px}.cover-uploader:disabled{cursor:wait;opacity:.75}
.float-icon{width:29px;height:29px;object-fit:contain;border-radius:6px}.member-float>div{display:grid;gap:5px}.member-float strong{font-size:14px}.member-float span{font-size:11px;line-height:1.55}.member-float.gold{background:linear-gradient(135deg,rgba(255,225,165,.94),rgba(255,189,93,.88))}.member-float.diamond{background:linear-gradient(135deg,rgba(130,117,232,.92),rgba(83,64,194,.91));color:#fff}.profile-bar{position:relative;display:flex;min-height:102px;padding:17px 24px 17px 155px;align-items:center}.profile-avatar{position:absolute;bottom:20px;left:32px;border:5px solid #fff;box-shadow:0 12px 28px rgba(25,42,66,.2)}.profile-avatar span{font-size:35px;font-weight:850}.profile-copy{min-width:0}.profile-name{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.profile-name h1{margin:0;font-size:22px}.profile-meta{display:flex;margin-top:10px;flex-wrap:wrap;gap:12px;color:#8993a0;font-size:12px}.profile-meta span{display:flex;align-items:center;gap:4px}.profile-bio{margin:8px 0 0;color:#7d8794;font-size:12px;line-height:1.5}.profile-actions{display:flex;margin-left:auto;align-items:center;gap:8px}.profile-actions :deep(.v-btn__content){gap:5px}.bell-btn{position:relative}.bell-btn small{position:absolute;top:-4px;right:-4px;display:grid;min-width:16px;height:16px;padding:0 3px;place-items:center;border-radius:999px;background:#ff6d71;color:#fff;font-size:9px;line-height:1}@media(max-width:700px){.profile-hero{margin:0 -10px;border-width:0 0 1px;border-radius:0!important;box-shadow:none!important}.profile-cover{height:178px}.member-floats{display:none}.profile-bar{min-height:158px;padding:68px 20px 17px;align-items:flex-start}.profile-avatar{bottom:auto;top:-51px;left:20px;width:94px!important;height:94px!important}.profile-name{flex-wrap:wrap}.profile-name h1{font-size:20px}.profile-meta{display:flex;margin-top:9px;gap:6px;font-size:11px}.profile-meta span{padding:4px 6px;border-radius:5px;background:#f3f5f7}.profile-actions{position:absolute;top:12px;right:12px}.profile-actions .v-btn:last-child{min-width:40px;padding:0 10px}.profile-actions .v-btn:last-child :deep(.v-btn__content){font-size:0}.profile-actions .v-btn:last-child :deep(svg){width:18px;height:18px}}
.profile-actions :deep(.v-btn){height:36px}.profile-actions :deep(.v-btn__content){font-size:12px}.profile-actions :deep(svg){width:18px;height:18px}.bell-btn{width:36px!important;min-width:36px!important}.edit-profile-btn{height:36px!important}
.avatar-uploader{position:absolute;z-index:2;bottom:20px;left:32px;width:104px;height:104px;padding:0;border:0;border-radius:50%;background:transparent;cursor:pointer}.avatar-uploader .profile-avatar{position:static}.avatar-mask{position:absolute;inset:5px;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:4px;border-radius:50%;background:rgba(13,20,31,.62);color:#fff;opacity:0;transition:opacity .2s ease,transform .2s ease;transform:scale(.94)}.avatar-mask svg{width:24px;height:24px}.avatar-mask small{font-size:10px}.avatar-uploader:hover .avatar-mask,.avatar-uploader:focus-visible .avatar-mask,.avatar-uploader:disabled .avatar-mask{opacity:1;transform:scale(1)}.avatar-uploader:focus-visible{outline:3px solid rgba(var(--v-theme-primary),.28);outline-offset:3px}.avatar-uploader:disabled{cursor:wait}.avatar-input{display:none}.avatar-spinner{animation:avatar-spin .8s linear infinite}@keyframes avatar-spin{to{transform:rotate(360deg)}}
@media(max-width:700px){.avatar-uploader{top:-51px;bottom:auto;left:20px;width:94px;height:94px}.avatar-uploader .profile-avatar{width:94px!important;height:94px!important}.avatar-mask{inset:5px}}
.member-float{background:linear-gradient(135deg,color-mix(in srgb,var(--member-color) 22%,rgba(255,255,255,.94)),color-mix(in srgb,var(--member-color) 52%,rgba(255,255,255,.84)));color:color-mix(in srgb,var(--member-color) 68%,#202733)}
</style>
