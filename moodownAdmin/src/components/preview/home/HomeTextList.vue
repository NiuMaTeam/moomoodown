<script setup>
import { resourceDetailPath } from '@/preview/apiMappers'

defineProps({ section: { type: Object, required: true } })

const itemPath = item => item.resource
  ? resourceDetailPath(item.resource, item.resource.category?.slug || 'r')
  : (item.target_url || '/')
</script>

<template>
  <section class="home-text-section">
    <VContainer>
      <header>
        <div><h2>{{ section.title }}</h2><p v-if="section.subtitle">{{ section.subtitle }}</p></div>
        <NuxtLink v-if="section.more_link" :to="section.more_link">查看更多 →</NuxtLink>
      </header>
      <div class="text-list">
        <NuxtLink v-for="item in section.items" :key="item.id || item.resource?.id" :to="itemPath(item)">
          <span>{{ item.title || item.resource?.title }}</span>
          <time v-if="section.config?.show_date !== false">{{ item.resource?.published_at?.slice(0, 10) || '' }}</time>
        </NuxtLink>
      </div>
    </VContainer>
  </section>
</template>

<style scoped>
.home-text-section{padding:0 0 56px;color:rgb(var(--v-theme-on-background))}.home-text-section header{display:flex;margin-bottom:16px;align-items:flex-end;justify-content:space-between}.home-text-section h2{margin:0;color:rgb(var(--v-theme-on-background));font-size:26px}.home-text-section header p{margin:5px 0 0;color:rgba(var(--v-theme-on-background),.58);font-size:13px}.home-text-section header>a{color:rgb(var(--v-theme-primary))!important;font-size:13px;font-weight:600}.text-list{display:grid;padding:8px 20px;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:36px;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:16px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.text-list>a{display:flex;min-width:0;padding:13px 2px;align-items:center;gap:16px;border-bottom:1px solid rgba(var(--v-theme-on-surface),.1);color:rgb(var(--v-theme-on-surface))!important;font-size:14px}.text-list>a:hover{color:rgb(var(--v-theme-primary))!important}.text-list span{overflow:hidden;flex:1;color:inherit;text-overflow:ellipsis;white-space:nowrap}.text-list time{flex:none;color:rgba(var(--v-theme-on-surface),.58);font-size:12px}@media(max-width:650px){.home-text-section{padding-bottom:40px}.home-text-section h2{font-size:20px}.text-list{grid-template-columns:1fr;padding:5px 14px}.text-list>a{font-size:13px}}
:global(html.moodown-dark) .home-text-section h2,:global(.v-theme--dark) .home-text-section h2{color:#f1f5f9}:global(html.moodown-dark) .home-text-section header p,:global(.v-theme--dark) .home-text-section header p{color:#94a3b8}:global(html.moodown-dark) .text-list,:global(.v-theme--dark) .text-list{border-color:rgba(148,163,184,.2);background:#151d28;color:#e2e8f0}:global(html.moodown-dark) .text-list>a,:global(.v-theme--dark) .text-list>a{border-color:rgba(148,163,184,.14);color:#e2e8f0!important}:global(html.moodown-dark) .text-list time,:global(.v-theme--dark) .text-list time{color:#94a3b8}
</style>
