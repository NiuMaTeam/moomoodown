<script setup>
defineProps({ groups: { type: Array, default: () => [] }, activeIndex: { type: Number, default: 0 }, loading: Boolean })
defineEmits(['select'])
</script>

<template>
  <aside class="settings-nav">
    <div class="nav-heading"><span>配置中心</span><small>按业务模块管理系统参数</small></div>
    <div v-if="loading" class="nav-skeleton"><VSkeletonLoader v-for="n in 6" :key="n" type="list-item-avatar-two-line" /></div>
    <nav v-else aria-label="设置分组">
      <button v-for="(group, index) in groups" :key="group.code" type="button" :class="{ active: index === activeIndex }" @click="$emit('select', index)">
        <span class="group-icon"><VIcon :icon="group.icon || 'mdi-cog-outline'" size="19" /></span>
        <span class="group-copy"><strong>{{ group.label }}</strong><small>{{ group.count || 0 }} 项配置</small></span>
        <VIcon icon="mdi-chevron-right" size="17" />
      </button>
    </nav>
    <div class="nav-tip"><VIcon icon="mdi-information-outline" size="17" /><span>敏感配置只在保存时提交，不会在浏览器中额外持久化。</span></div>
  </aside>
</template>

<style scoped>
.settings-nav{display:flex;min-height:0;padding:14px;border:1px solid var(--admin-border);border-radius:10px;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);flex-direction:column}.nav-heading{display:grid;padding:5px 7px 14px}.nav-heading span{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:650}.nav-heading small{margin-top:4px;color:var(--admin-muted);font-size:var(--admin-font-xs)}nav{display:grid;gap:4px}.settings-nav button{display:flex;width:100%;min-height:58px;padding:8px 9px;align-items:center;gap:10px;border:1px solid transparent;border-radius:8px;background:transparent;color:var(--admin-heading);text-align:left;cursor:pointer;transition:background .16s ease,border-color .16s ease,color .16s ease}.settings-nav button:hover{background:rgba(var(--v-theme-primary),.045)}.settings-nav button.active{border-color:rgba(var(--v-theme-primary),.18);background:rgba(var(--v-theme-primary),.09);color:rgb(var(--v-theme-primary))}.group-icon{display:grid;width:34px;height:34px;place-items:center;border-radius:8px;background:rgb(var(--v-theme-background));color:var(--admin-muted);flex:none}.active .group-icon{background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary));box-shadow:0 2px 8px rgba(var(--v-theme-primary),.1)}.group-copy{display:grid;min-width:0;margin-right:auto}.group-copy strong{font-size:var(--admin-font-sm);font-weight:600}.group-copy small{margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}.nav-tip{display:flex;padding:12px 7px 3px;margin-top:auto;align-items:flex-start;gap:7px;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.55}.nav-tip .v-icon{margin-top:1px;flex:none}.nav-skeleton{display:grid;gap:3px}@media(max-width:900px){.settings-nav{padding:10px}.nav-heading,.nav-tip{display:none}.settings-nav nav{display:flex;overflow-x:auto;scrollbar-width:none}.settings-nav button{min-width:150px}.settings-nav button>.v-icon:last-child{display:none}}
</style>
