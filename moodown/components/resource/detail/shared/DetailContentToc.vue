<script setup>
import { PhListChecks } from '@phosphor-icons/vue'

defineProps({
  items: { type: Array, default: () => [] },
  compact: { type: Boolean, default: false }
})

const scrollToEntry = (event, id) => {
  const target = document.getElementById(id)
  if (!target) return
  event.preventDefault()
  target.scrollIntoView({ behavior: 'smooth', block: 'start' })
  history.replaceState(null, '', `#${id}`)
}
</script>

<template>
  <VCard class="content-toc" :class="{ compact }" rounded="lg" elevation="0">
    <header>
      <PhListChecks weight="duotone" />
      <strong>内容目录</strong>
    </header>
    <nav>
      <a v-for="entry in items" :key="entry.id" :href="`#${entry.id}`" @click="scrollToEntry($event, entry.id)">
        <span>{{ entry.index }}</span>
        {{ entry.title }}
      </a>
    </nav>
  </VCard>
</template>

<style scoped>
.content-toc{width:100%;min-width:0;padding:15px;border:1px solid rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.content-toc header{display:flex;margin-bottom:10px;align-items:center;gap:7px}.content-toc header svg{width:19px;height:19px;color:rgb(var(--v-theme-primary))}.content-toc strong{font-size:15px}.content-toc nav{display:grid;gap:5px}.content-toc a{display:grid;min-width:0;padding:8px 9px;grid-template-columns:24px minmax(0,1fr);align-items:center;border-radius:8px;color:rgba(var(--v-theme-on-surface),.7);font-size:12px;text-decoration:none;transition:background-color .18s,color .18s,transform .18s}.content-toc a:hover{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));transform:translateX(2px)}.content-toc span{color:rgba(var(--v-theme-on-surface),.44);font-size:10px;font-weight:800}.content-toc a:hover span{color:rgb(var(--v-theme-primary))}.compact a{font-size:11px}@media(max-width:900px){.compact{display:none}}
</style>
