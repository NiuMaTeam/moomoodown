<script setup>
/**
 * 画布内的 NuxtLink 替身。
 * 后台设计器没有前台路由，链接只保留视觉与光标形态，点击一律不跳转，
 * 避免在画布里点卡片就离开设计页。
 */
const props = defineProps({
  to: { type: [String, Object], default: '' },
  external: { type: Boolean, default: false },
  target: { type: String, default: '' },
  rel: { type: String, default: '' }
})

const href = computed(() => (typeof props.to === 'string' ? props.to : '#'))
</script>

<template>
  <a :href="href" @click.prevent><slot /></a>
</template>
