<script setup>
import { PhCrown, PhSealCheck } from '@phosphor-icons/vue'

const props = defineProps({
  user: { type: Object, default: () => ({}) },
  name: { type: String, default: '' },
  size: { type: String, default: 'md' },
  nameTag: { type: String, default: 'strong' },
  showLevel: { type: Boolean, default: true },
  showVip: { type: Boolean, default: true },
  link: { type: Boolean, default: true }
})

const displayName = computed(() => props.name || props.user?.name || props.user?.nickname || props.user?.username || '用户')
const verified = computed(() => Boolean(props.user?.is_verified || props.user?.verified || props.user?.is_platform))
const verificationLabel = computed(() => props.user?.verification_label || (props.user?.is_platform ? '平台官方认证' : '认证内容发布者'))
const verificationIcon = computed(() => props.user?.verification_icon_url || '')
const level = computed(() => Number(props.user?.level || 1))
const levelName = computed(() => props.user?.levelName || props.user?.level_name || '')
const levelIcon = computed(() => props.user?.levelIcon || props.user?.level_icon_url || '')
const levelColor = computed(() => props.user?.levelColor || props.user?.level_color || '#94a3b8')
const vipName = computed(() => props.user?.vip || props.user?.membership_name || '')
const vipIcon = computed(() => props.user?.vipIcon || props.user?.membership_icon_url || '')
const vipColor = computed(() => props.user?.vipColor || props.user?.membership_color || '#f59e0b')
const profileId = computed(() => Number(props.user?.userId || props.user?.user_id || props.user?.id || 0))
</script>

<template>
  <span class="identity-line" :class="`size-${size}`">
    <NuxtLink v-if="link && profileId" class="identity-name" :to="`/users/${profileId}`" @click.stop><slot>{{ displayName }}</slot></NuxtLink>
    <component :is="nameTag" v-else class="identity-name"><slot>{{ displayName }}</slot></component>
    <VTooltip v-if="verified" :text="verificationLabel" location="top">
      <template #activator="{ props: tooltipProps }"><span v-bind="tooltipProps" class="identity-verified" aria-label="认证账号"><img v-if="verificationIcon" :src="verificationIcon" :alt="verificationLabel"><PhSealCheck v-else weight="fill" /></span></template>
    </VTooltip>
    <span v-if="showLevel" class="identity-level" :style="{ '--identity-color': levelColor }" :title="levelName || `LV.${level}`">
      <img v-if="levelIcon" :src="levelIcon" :alt="levelName || `LV.${level}`">
      <span v-else>LV.{{ level }}</span>
    </span>
    <span v-if="showVip && (vipName || vipIcon)" class="identity-vip" :style="{ '--identity-color': vipColor }" :title="vipName || 'VIP 会员'">
      <img v-if="vipIcon" :src="vipIcon" :alt="vipName || 'VIP 会员'">
      <template v-else><PhCrown weight="fill" /><span>{{ vipName }}</span></template>
    </span>
  </span>
</template>

<style scoped>
.identity-line{display:inline-flex;min-width:0;align-items:center;gap:5px;vertical-align:middle}.identity-name{min-width:0;margin:0;overflow:hidden;color:inherit;font:inherit;font-weight:700;text-overflow:ellipsis;white-space:nowrap}.identity-verified{display:inline-flex;width:17px;height:17px;flex:none;align-items:center;justify-content:center;color:#2f88ff;filter:drop-shadow(0 1px 2px rgba(47,136,255,.2));cursor:help}.identity-verified svg{width:100%;height:100%}.identity-level,.identity-vip{display:inline-flex;height:18px;flex:none;align-items:center;justify-content:center;border-radius:5px;line-height:1}.identity-level img,.identity-vip img{display:block;width:auto;max-width:42px;height:18px;object-fit:contain}.identity-level>span{padding:0 5px;background:var(--identity-color);border-radius:5px;color:#fff;font-size:9px;font-weight:800}.identity-vip{padding:0 5px;gap:3px;background:color-mix(in srgb,var(--identity-color) 16%,transparent);color:var(--identity-color);font-size:9px;font-weight:750}.identity-vip:has(img){padding:0;background:transparent}.identity-vip svg{width:11px;height:11px}.size-sm{gap:4px}.size-sm .identity-verified{width:15px;height:15px}.size-sm .identity-level,.size-sm .identity-vip{height:16px}.size-sm .identity-level img,.size-sm .identity-vip img{max-width:36px;height:16px}.size-sm .identity-level>span,.size-sm .identity-vip{font-size:8px}.size-lg{gap:7px}.size-lg .identity-verified{width:20px;height:20px}.size-lg .identity-level,.size-lg .identity-vip{height:22px}.size-lg .identity-level img,.size-lg .identity-vip img{max-width:52px;height:22px}.size-lg .identity-level>span,.size-lg .identity-vip{font-size:10px}
.identity-verified img{display:block;width:100%;height:100%;object-fit:contain}.identity-name{text-decoration:none}.identity-name:hover{color:rgb(var(--v-theme-primary))}
</style>
