<script setup>
const props = defineProps({
  user: { type: Object, default: () => ({}) },
  avatar: { type: String, default: '' },
  name: { type: String, default: '' },
  size: { type: Number, default: 22 },
  showVip: { type: Boolean, default: true }
})

const displayName = computed(() => props.name || props.user?.name || props.user?.nickname || props.user?.username || '用户')
const avatarUrl = computed(() => props.avatar || props.user?.avatar_url || '')
const vipName = computed(() => props.user?.vip || props.user?.membership_name || '')
const vipIcon = computed(() => props.user?.vipIcon || props.user?.membership_icon_url || '')
const levelName = computed(() => props.user?.levelName || props.user?.level_name || '')
const verified = computed(() => Boolean(props.user?.is_verified || props.user?.verified || props.user?.is_platform))
const verificationLabel = computed(() => props.user?.verification_label || (props.user?.is_platform ? '平台官方认证' : '认证内容发布者'))
const verificationIcon = computed(() => props.user?.verification_icon_url || '')
const badgeSize = computed(() => Math.max(10, Math.round(props.size * .48)))
const profileId = computed(() => Number(props.user?.userId || props.user?.user_id || props.user?.id || 0))
</script>

<template>
  <VMenu open-on-hover :open-delay="160" :close-delay="120" location="top center" offset="9">
    <template #activator="{ props: menuProps }">
      <NuxtLink v-bind="menuProps" :to="profileId ? `/users/${profileId}` : undefined" class="user-avatar-badge" :style="{ width: `${size}px`, height: `${size}px` }" @click.stop>
        <img v-if="avatarUrl" class="avatar-image" :src="avatarUrl" :alt="displayName">
        <span v-else class="avatar-fallback">{{ displayName.slice(0, 1) }}</span>
        <span
          v-if="showVip && (vipIcon || vipName)"
          class="vip-corner"
          :style="{ width: `${badgeSize}px`, height: `${badgeSize}px` }"
        >
          <img v-if="vipIcon" :src="vipIcon" :alt="vipName || 'VIP'">
          <span v-else>V</span>
        </span>
      </NuxtLink>
    </template>
    <VCard class="identity-popover" rounded="lg" elevation="8">
      <div class="popover-head">
        <span class="popover-avatar" :style="{ width: `${Math.max(size, 34)}px`, height: `${Math.max(size, 34)}px` }">
          <img v-if="avatarUrl" :src="avatarUrl" :alt="displayName">
          <span v-else>{{ displayName.slice(0, 1) }}</span>
        </span>
        <div>
          <strong>{{ displayName }}</strong>
          <small>{{ levelName || '普通用户' }}</small>
        </div>
      </div>
      <div v-if="vipName" class="popover-vip">
        <img v-if="vipIcon" :src="vipIcon" :alt="vipName">
        <span>{{ vipName }}</span>
      </div>
      <div v-if="verified" class="popover-verified">
        <img v-if="verificationIcon" :src="verificationIcon" :alt="verificationLabel">
        <VIcon v-else icon="mdi-check-decagram" size="16" />
        <span>{{ verificationLabel }}</span>
      </div>
      <NuxtLink v-if="profileId" class="profile-link" :to="`/users/${profileId}`">查看个人主页<VIcon icon="mdi-chevron-right" size="14"/></NuxtLink>
    </VCard>
  </VMenu>
</template>

<style scoped>
.user-avatar-badge{position:relative;display:inline-flex;flex:none;border-radius:50%;background:rgba(var(--v-theme-on-surface),.07);cursor:pointer;vertical-align:middle}.avatar-image{display:block;width:100%;height:100%;border-radius:inherit;object-fit:cover;object-position:center}.avatar-fallback{display:flex;width:100%;height:100%;align-items:center;justify-content:center;border-radius:inherit;color:rgba(var(--v-theme-on-surface),.58);font-size:.55em;font-weight:700}.vip-corner{position:absolute;right:-3px;bottom:-2px;display:flex;align-items:center;justify-content:center;overflow:hidden;border:1.5px solid rgb(var(--v-theme-surface));border-radius:50%;background:rgb(var(--v-theme-surface));box-shadow:0 1px 4px rgba(15,23,42,.22);color:#f59e0b;font-size:7px;font-weight:900}.vip-corner img{display:block;width:100%;height:100%;object-fit:contain}.identity-popover{width:190px;padding:12px;border:1px solid rgba(var(--v-theme-on-surface),.09);background:rgb(var(--v-theme-surface))}.popover-head{display:flex;min-width:0;align-items:center;gap:9px}.popover-avatar{display:flex;flex:none;overflow:hidden;align-items:center;justify-content:center;border-radius:50%;background:rgba(var(--v-theme-on-surface),.07);color:rgba(var(--v-theme-on-surface),.58);font-size:13px;font-weight:700}.popover-avatar img{display:block;width:100%;height:100%;object-fit:cover}.popover-head>div{display:grid;min-width:0;gap:3px}.popover-head strong{overflow:hidden;color:rgb(var(--v-theme-on-surface));font-size:12px;text-overflow:ellipsis;white-space:nowrap}.popover-head small{color:rgba(var(--v-theme-on-surface),.54);font-size:9px}.popover-vip{display:flex;height:28px;margin-top:10px;padding:0 9px;align-items:center;gap:7px;border-radius:7px;background:linear-gradient(100deg,rgba(245,158,11,.14),rgba(249,115,22,.08));color:#d88608;font-size:10px;font-weight:700}.popover-vip img{width:auto;max-width:36px;height:18px;object-fit:contain}
.popover-verified{display:flex;height:28px;margin-top:8px;padding:0 9px;align-items:center;gap:7px;border-radius:7px;background:rgba(47,136,255,.1);color:#2f88ff;font-size:10px;font-weight:700}.popover-verified img{width:17px;height:17px;object-fit:contain}
.profile-link{display:flex;margin-top:9px;padding-top:9px;align-items:center;justify-content:space-between;border-top:1px solid rgba(var(--v-theme-on-surface),.08);color:rgb(var(--v-theme-primary));font-size:10px;text-decoration:none}
</style>
