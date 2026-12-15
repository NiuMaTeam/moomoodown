<script setup>
import logo from '@/assets/logo.png'

defineProps({
  compact: { type: Boolean, default: false },
  light: { type: Boolean, default: false },
})
</script>

<template>
  <div class="app-brand" :class="{ compact, light }">
    <span class="app-brand__mark"><img :src="logo" alt="MOODOWN"></span>
    <span v-if="!compact" class="app-brand__copy">
      <strong>MOODOWN</strong>
      <small>ADMIN CONSOLE</small>
    </span>
  </div>
</template>

<style scoped>
.app-brand{display:flex;min-width:0;align-items:center;gap:10px}.app-brand__mark{display:grid;width:36px;height:36px;flex:none;place-items:center;overflow:hidden;border-radius:10px;background:#fff;box-shadow:0 3px 12px rgba(15,23,42,.12)}.app-brand__mark img{width:100%;height:100%;object-fit:contain}.app-brand__copy{display:grid;min-width:0;line-height:1}.app-brand__copy strong{overflow:hidden;color:rgb(var(--v-theme-on-surface));font-size:15px;font-weight:780;letter-spacing:.045em;text-overflow:ellipsis;white-space:nowrap}.app-brand__copy small{margin-top:5px;color:rgba(var(--v-theme-on-surface),.42);font-size:7px;font-weight:700;letter-spacing:.18em}.light .app-brand__copy strong{color:#fff}.light .app-brand__copy small{color:rgba(255,255,255,.52)}.compact{justify-content:center}
</style>
