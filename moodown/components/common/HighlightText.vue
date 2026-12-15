<script setup>
const props = defineProps({ text: { type: [String, Number], default: '' }, keyword: { type: String, default: '' } })
const parts = computed(() => {
  const text = String(props.text ?? '')
  const keyword = props.keyword.trim()
  if (!keyword) return [{ text, match: false }]
  const escaped = keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  return text.split(new RegExp(`(${escaped})`, 'ig')).filter(Boolean)
    .map(part => ({ text: part, match: part.toLocaleLowerCase() === keyword.toLocaleLowerCase() }))
})
</script>

<template><template v-for="(part,index) in parts" :key="index"><mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></template>

<style scoped>mark{padding:0 2px;border-radius:3px;background:rgba(var(--v-theme-primary),.16);color:rgb(var(--v-theme-primary));font-weight:800}</style>
