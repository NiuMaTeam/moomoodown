<script setup>
defineProps({ title:{type:String,required:true}, description:{type:String,default:''}, icon:[Object,Function], compact:Boolean })
</script>
<template><VCard border class="dashboard-panel" :class="{compact}"><header><div class="panel-title"><span v-if="icon"><Component :is="icon" /></span><div><h2>{{ title }}</h2><p v-if="description">{{ description }}</p></div></div><slot name="action" /></header><div class="dashboard-panel__body"><slot /></div></VCard></template>
<style scoped>
.dashboard-panel{padding:18px;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow)}.dashboard-panel>header{display:flex;min-height:38px;align-items:flex-start;justify-content:space-between;gap:12px}.panel-title{display:flex;min-width:0;align-items:flex-start;gap:10px}.panel-title>span{display:grid;width:30px;height:30px;place-items:center;border-radius:7px;background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary));flex:none}.panel-title>span :deep(svg){width:17px;height:17px}.panel-title h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600;line-height:1.35}.panel-title p{margin:3px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs)}.dashboard-panel__body{margin-top:15px}.compact{padding:16px}
</style>
<style scoped>
.dashboard-panel :deep(.v-btn){font-size:var(--admin-font-sm);font-weight:500;letter-spacing:0}
</style>
