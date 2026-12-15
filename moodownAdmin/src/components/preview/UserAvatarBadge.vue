<script setup>
/**
 * 前台 UserAvatarBadge 的画布版本：外观一致，去掉 hover 用户卡气泡。
 * 气泡是 VMenu 浮层，在缩放画布里定位会错位，也不属于页面内容本体。
 */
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
const badgeSize = computed(() => Math.max(10, Math.round(props.size * 0.48)))
const profileId = computed(() => Number(props.user?.userId || props.user?.user_id || props.user?.id || 0))
</script>

<template>
  <NuxtLink
    :to="profileId ? `/users/${profileId}` : undefined"
    class="user-avatar-badge"
    :style="{ width: `${size}px`, height: `${size}px` }"
  >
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

<style scoped>
.user-avatar-badge{position:relative;display:inline-flex;flex:none;border-radius:50%;background:rgba(var(--v-theme-on-surface),.07);cursor:pointer;vertical-align:middle}.avatar-image{display:block;width:100%;height:100%;border-radius:inherit;object-fit:cover;object-position:center}.avatar-fallback{display:flex;width:100%;height:100%;align-items:center;justify-content:center;border-radius:inherit;color:rgba(var(--v-theme-on-surface),.58);font-size:.55em;font-weight:700}.vip-corner{position:absolute;right:-3px;bottom:-2px;display:flex;align-items:center;justify-content:center;overflow:hidden;border:1.5px solid rgb(var(--v-theme-surface));border-radius:50%;background:rgb(var(--v-theme-surface));box-shadow:0 1px 4px rgba(15,23,42,.22);color:#f59e0b;font-size:7px;font-weight:900}.vip-corner img{display:block;width:100%;height:100%;object-fit:contain}
</style>
