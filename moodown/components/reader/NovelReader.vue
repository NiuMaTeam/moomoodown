<script setup>
import { PhMinus, PhPlus } from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, required: true },
  chapter: { type: Object, required: true },
  chapters: { type: Array, default: () => [] },
  contentIndex: { type: Number, required: true },
  categorySlug: { type: String, required: true }
})
const { isDark, toggleTheme } = useThemeMode()
const fontSize = ref(18)
const catalog = ref(false)
const paragraphs = computed(() => String(props.chapter.content || '')
  .replace(/<br\s*\/?>/gi, '\n')
  .replace(/<\/p>/gi, '\n')
  .replace(/<[^>]+>/g, '')
  .split(/\r?\n+/)
  .map(value => value.trim())
  .filter(Boolean))
const chapterTitle = computed(() => {
  const title = String(props.chapter?.title || '').trim()
  if (/^(第.{1,12}[章节回卷集话篇部]|序章|楔子|引子|前言|后记|尾声|终章|番外)/u.test(title)) return title
  return `第 ${props.chapter?.chapter_no || ''} 章${title ? ` · ${title}` : ''}`
})
const catalogTitle = entry => {
  const title = String(entry?.title || '').trim()
  if (/^(第.{1,12}[章节回卷集话篇部]|序章|楔子|引子|前言|后记|尾声|终章|番外)/u.test(title)) return title
  return `第 ${entry?.chapter_no || ''} 章${title ? ` · ${title}` : ''}`
}
</script>

<template>
  <div class="novel-reader" :class="{ dark: isDark }">
    <ReaderHeader :item="item" :category-slug="categorySlug" :content-index="contentIndex" :dark="isDark" @toggle-theme="toggleTheme" @open-catalog="catalog=true" />
    <main class="novel-page" :style="{ '--reader-font-size': `${fontSize}px` }">
      <div class="chapter-mark">CHAPTER {{ String(contentIndex).padStart(2, '0') }}</div>
      <h1>{{ chapterTitle }}</h1>
      <p class="chapter-meta">本章共 {{ chapter.word_count || 0 }} 字</p>
      <article><p v-for="(paragraph,index) in paragraphs" :key="index">{{ paragraph }}</p></article>
      <div class="next-chapter"><span>本章结束</span><NuxtLink v-if="chapter.next_id" :to="`/read/${categorySlug}/${item.id}/${chapter.next_id}`">阅读下一章</NuxtLink><span v-else>已经是最后一章</span></div>
    </main>
    <div class="font-tools"><button @click="fontSize=Math.max(14,fontSize-1)"><PhMinus /></button><span>{{ fontSize }}</span><button @click="fontSize=Math.min(24,fontSize+1)"><PhPlus /></button></div>
    <VNavigationDrawer v-model="catalog" temporary location="right" width="320"><div class="catalog"><h2>章节目录</h2><NuxtLink v-for="entry in chapters" :key="entry.id" :to="`/read/${categorySlug}/${item.id}/${entry.id}`">{{ catalogTitle(entry) }}</NuxtLink></div></VNavigationDrawer>
  </div>
</template>

<style scoped>
.novel-reader{min-height:100vh;background:#f4f1e9;color:#332f2a;transition:.2s}.novel-reader.dark{background:#16191e;color:#d9dce2}.novel-reader :deep(.reader-header){background:rgba(250,248,242,.9)}.novel-reader.dark :deep(.reader-header){border-color:#30343b;background:rgba(24,27,32,.92);color:#e4e7ec}.novel-page{width:min(760px,calc(100% - 32px));margin:0 auto;padding:72px 72px 100px;background:#fff;box-shadow:0 10px 40px rgba(66,58,45,.07)}.dark .novel-page{background:#20242a;box-shadow:none}.chapter-mark{color:#3b82f6;font-size:12px;font-weight:800;letter-spacing:.18em}.novel-page h1{margin:14px 0 8px;font-family:serif;font-size:30px}.chapter-meta{margin:0 0 45px;color:#929088;font-size:13px}.novel-page article p{margin:0 0 1.45em;font-family:"Noto Serif SC",serif;font-size:var(--reader-font-size);line-height:2.1;text-align:justify;text-indent:2em}.next-chapter{display:grid;margin-top:60px;padding-top:28px;justify-items:center;gap:14px;border-top:1px solid #e6e1d8}.dark .next-chapter{border-color:#363b43}.next-chapter span{color:#969188;font-size:13px}.next-chapter a{padding:10px 22px;border-radius:8px;background:#3b82f6;color:#fff;font-size:13px}.font-tools{display:flex;position:fixed;right:24px;bottom:24px;padding:5px;align-items:center;border:1px solid #dfe4eb;border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(34,43,57,.12)}.font-tools button{display:grid;width:32px;height:32px;place-items:center;border:0;background:transparent;cursor:pointer}.font-tools span{width:30px;text-align:center;font-size:13px}.catalog{display:grid;padding:25px 18px}.catalog h2{margin:0;padding:0 8px 12px;font-size:18px;line-height:1.5}.catalog a{display:flex;min-height:44px;padding:11px 8px;align-items:center;border-bottom:1px solid #edf0f3;color:#556170;font-size:13px;line-height:1.55}.catalog a.router-link-active{color:#3b82f6;font-weight:600;background:rgba(59,130,246,.06)}@media(max-width:600px){.novel-page{width:100%;padding:40px 22px 80px}.novel-page h1{font-size:24px}.chapter-meta,.next-chapter span,.next-chapter a,.catalog a{font-size:13px}.font-tools{right:10px;bottom:12px}}
</style>
