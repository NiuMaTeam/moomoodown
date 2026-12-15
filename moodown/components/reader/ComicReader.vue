<script setup>
defineProps({ item: { type: Object, required: true }, contentIndex: { type: Number, required: true }, categorySlug: { type: String, required: true }, images: { type: Array, default: () => [] } })
const { isDark, toggleTheme } = useThemeMode()
const catalog = ref(false)
</script>

<template>
  <div class="comic-reader" :class="{ light: !isDark }">
    <ReaderHeader :item="item" :category-slug="categorySlug" :content-index="contentIndex" :dark="isDark" @toggle-theme="toggleTheme" @open-catalog="catalog=true" />
    <main>
      <div class="comic-title"><span>第 {{ contentIndex }} 话</span><h1>新的相遇</h1><p>长图阅读模式</p></div>
      <div class="comic-pages">
        <VImg v-for="(image,index) in [...images,...images]" :key="`${image}-${index}`" :src="image" cover :alt="`漫画第${index+1}页`" />
      </div>
      <div class="comic-next"><NuxtLink :to="`/read/${categorySlug}/${item.id}/${contentIndex+1}`">继续阅读第 {{ contentIndex+1 }} 话</NuxtLink></div>
    </main>
    <VNavigationDrawer v-model="catalog" temporary location="right" width="320"><div class="catalog"><h2>话数目录</h2><NuxtLink v-for="index in 20" :key="index" :to="`/read/${categorySlug}/${item.id}/${index}`">第 {{ index }} 话</NuxtLink></div></VNavigationDrawer>
  </div>
</template>

<style scoped>
.comic-reader{min-height:100vh;background:#15171b;color:#fff}.comic-reader.light{background:#edf0f4;color:#252b34}.comic-reader :deep(.reader-header){border-color:#2c3138;background:rgba(20,22,26,.92);color:#fff}.light :deep(.reader-header){background:rgba(255,255,255,.92);color:#252b34}.comic-title{padding:35px 16px 22px;text-align:center}.comic-title span{color:#5fa0ff;font-size:10px;font-weight:800}.comic-title h1{margin:7px 0;font-size:23px}.comic-title p{margin:0;color:#858d98;font-size:10px}.comic-pages{width:min(860px,100%);margin:0 auto;overflow:hidden;background:#0b0d10}.comic-pages .v-img{width:100%;min-height:500px;aspect-ratio:4/3}.comic-next{padding:40px;text-align:center}.comic-next a{display:inline-flex;padding:12px 24px;border-radius:9px;background:#3b82f6;color:#fff;font-size:12px}.catalog{display:grid;padding:24px 18px}.catalog a{padding:12px;border-bottom:1px solid #e9edf2;color:#4e5a68;font-size:12px}@media(max-width:600px){.comic-pages .v-img{min-height:280px}.comic-title{padding-top:25px}}
</style>
