<script setup>
defineProps({ label:String, value:String, change:String, hint:String, color:{type:String,default:'primary'}, icon:[Object,Function] })
</script>
<template><VCard border class="metric-card"><div class="metric-card__top"><span class="metric-card__icon" :class="`text-${color}`"><Component :is="icon" /></span><VChip size="x-small" :color="change?.startsWith('-') ? 'error' : 'success'" variant="tonal">{{ change }}</VChip></div><strong>{{ value }}</strong><span class="metric-card__label">{{ label }}</span><small>{{ hint }}</small></VCard></template>
<style scoped>
.metric-card{display:grid;min-height:142px;padding:18px;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}.metric-card:hover{transform:translateY(-2px);border-color:rgba(var(--v-theme-primary),.25)!important;box-shadow:0 9px 24px rgba(15,23,42,.07)}.metric-card__top{display:flex;align-items:center;justify-content:space-between}.metric-card__icon{display:grid;width:38px;height:38px;place-items:center;border-radius:9px;background:rgba(var(--v-theme-primary),.08)}.metric-card__icon :deep(svg){width:20px;height:20px}.metric-card strong{margin-top:13px;color:var(--admin-heading);font-size:22px;font-weight:600;line-height:1.2}.metric-card__label{margin-top:3px;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:500}.metric-card small{margin-top:5px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
</style>
<style scoped>
.metric-card strong{font-size:20px}.metric-card :deep(.v-chip){font-size:var(--admin-font-xs);font-weight:500}
</style>
