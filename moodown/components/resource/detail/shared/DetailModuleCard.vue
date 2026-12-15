<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' }
})
</script>

<template>
  <VCard class="detail-module-card" rounded="lg" elevation="0">
    <header class="module-heading">
      <div>
        <slot name="icon" />
        <strong>{{ title }}</strong>
      </div>
      <span v-if="subtitle">{{ subtitle }}</span>
    </header>
    <slot />
  </VCard>
</template>

<style scoped>
.detail-module-card{padding:20px;border:1px solid #e1e6ed;background:#fff}.module-heading{display:flex;margin-bottom:15px;align-items:center;justify-content:space-between;gap:12px}.module-heading>div{display:flex;min-width:0;align-items:center;gap:8px}.module-heading svg{width:20px;height:20px;color:rgb(var(--v-theme-primary))}.module-heading strong{font-size:17px}.module-heading span{color:#8b94a0;font-size:11px;white-space:nowrap}@media(max-width:600px){.detail-module-card{padding:15px}.module-heading{align-items:flex-start}.module-heading span{white-space:normal;text-align:right}}
.detail-module-card{border-color:rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.module-heading span{color:rgba(var(--v-theme-on-surface),.52)}
</style>
