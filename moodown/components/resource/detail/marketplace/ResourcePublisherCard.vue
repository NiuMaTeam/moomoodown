<script setup>
import { PhEye, PhPackage, PhUserCircle } from '@phosphor-icons/vue'
const props = defineProps({ publisher: { type: Object, default: () => ({}) } })
const name = computed(() => props.publisher?.name || '平台发布')
const recent = computed(() => Array.isArray(props.publisher?.recent_resources) ? props.publisher.recent_resources : [])
</script>

<template>
  <VCard class="publisher-card" rounded="xl" elevation="0">
    <div class="publisher-cover" :style="publisher.profile_banner_url ? { backgroundImage: `url(${publisher.profile_banner_url})` } : undefined" />
    <div class="publisher-main">
      <UserAvatarBadge :user="publisher" :avatar="publisher.avatar_url" :name="name" :size="58" />
      <UserIdentityLine :user="publisher" :name="name" />
    </div>
    <p>{{ publisher.bio || '持续分享值得关注的数字内容与资源。' }}</p>
    <div class="publisher-stats"><PhPackage /><span>已发布资源</span><strong>{{ Number(publisher.resource_count || 0) }}</strong></div>
    <div v-if="recent.length" class="publisher-resources">
      <NuxtLink v-for="resource in recent" :key="resource.id" :to="`/resource/${resource.category?.slug || 'r'}/${resource.id}`">
        <i /><span>{{ resource.title }}</span><small><PhEye />{{ resource.view_count || 0 }}</small>
      </NuxtLink>
    </div>
  </VCard>
</template>

<style scoped>
.publisher-card{overflow:hidden;border:1px solid rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.publisher-cover{height:104px;background:url('/images/site-background.png') center/cover no-repeat}.publisher-main{display:grid;margin-top:-31px;padding:0 16px;place-items:center;gap:6px;text-align:center}.publisher-main :deep(.user-avatar-badge){border:4px solid rgb(var(--v-theme-surface));box-sizing:content-box}.publisher-main :deep(.identity-name){font-size:13px}.publisher-main>span{color:rgba(var(--v-theme-on-surface),.52);font-size:11px}.publisher-card>p{display:-webkit-box;margin:13px 17px 0;overflow:hidden;color:rgba(var(--v-theme-on-surface),.6);font-size:12px;line-height:1.65;text-align:center;-webkit-box-orient:vertical;-webkit-line-clamp:2}.publisher-stats{display:flex;height:36px;margin:13px 16px 0;padding:0 11px;align-items:center;gap:7px;border-radius:9px;background:rgba(var(--v-theme-on-surface),.04);color:rgba(var(--v-theme-on-surface),.62);font-size:11px}.publisher-stats svg{color:rgb(var(--v-theme-primary))}.publisher-stats strong{margin-left:auto;color:rgb(var(--v-theme-on-surface));font-size:13px}.publisher-resources{display:grid;margin:12px 16px 16px;padding-top:9px;border-top:1px solid rgba(var(--v-theme-on-surface),.08);gap:2px}.publisher-resources a{display:grid;min-height:30px;grid-template-columns:7px minmax(0,1fr) auto;align-items:center;gap:7px;color:rgba(var(--v-theme-on-surface),.72);font-size:11px}.publisher-resources i{width:5px;height:5px;border:1.5px solid rgb(var(--v-theme-primary));border-radius:50%}.publisher-resources span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.publisher-resources small{display:flex;align-items:center;gap:3px;color:rgba(var(--v-theme-on-surface),.45);font-size:9px}.publisher-resources small svg{width:11px;height:11px}
</style>
