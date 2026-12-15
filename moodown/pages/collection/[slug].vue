<script setup>
/**
 * 兼容历史运营链接（如种子数据里的 /collection/weekly-games）。
 * 合集页尚未实现时，先落到对应分类，避免路由告警与空页。
 */
const route = useRoute()
const slug = String(route.params.slug || '')

const COLLECTION_REDIRECTS = {
  'weekly-games': '/category/games',
  games: '/category/games',
  code: '/category/code',
  assets: '/category/assets'
}

await navigateTo(COLLECTION_REDIRECTS[slug] || '/category/games', {
  redirectCode: 302,
  replace: true
})
</script>

<template>
  <div />
</template>
