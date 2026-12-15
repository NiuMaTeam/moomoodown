<script setup>
import { PhArrowRight, PhCube } from '@phosphor-icons/vue'
const route=useRoute()
</script>
<template><div class="placeholder-page"><div class="page-heading"><div><span>MOODOWN WORKSPACE</span><h1>{{ route.meta.title }}</h1><p>{{ route.meta.description }}</p></div><VBtn color="primary" variant="tonal">开始配置<PhArrowRight /></VBtn></div><VCard border class="placeholder-card"><PhCube weight="duotone" /><strong>{{ route.meta.title }}</strong><span>页面骨架已经建立，后续在这里接入对应业务模块。</span></VCard></div></template>
<style scoped>
.placeholder-page{padding-top:20px}.page-heading{display:flex;margin-bottom:18px;align-items:flex-end;justify-content:space-between}.page-heading span{color:rgb(var(--v-theme-primary));font-size:9px;font-weight:800;letter-spacing:.12em}.page-heading h1{margin:5px 0 3px;font-size:22px}.page-heading p{margin:0;color:var(--admin-muted);font-size:12px}.page-heading .v-btn svg{width:14px;margin-left:6px}.placeholder-card{display:grid;min-height:300px;place-content:center;justify-items:center;gap:8px;background:rgb(var(--v-theme-surface));text-align:center}.placeholder-card>svg{width:45px;height:45px;color:rgb(var(--v-theme-primary))}.placeholder-card strong{font-size:16px}.placeholder-card span{color:var(--admin-muted);font-size:11px}@media(max-width:600px){.page-heading{align-items:flex-start;flex-direction:column;gap:15px}}
</style>
