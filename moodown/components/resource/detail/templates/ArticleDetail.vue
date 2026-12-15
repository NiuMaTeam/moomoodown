<script setup>
import { PhClock, PhEye, PhListBullets, PhUser } from '@phosphor-icons/vue'
import hljs from 'highlight.js/lib/core'
import xml from 'highlight.js/lib/languages/xml'
import css from 'highlight.js/lib/languages/css'
import javascript from 'highlight.js/lib/languages/javascript'
import php from 'highlight.js/lib/languages/php'
import bash from 'highlight.js/lib/languages/bash'

hljs.registerLanguage('html', xml)
hljs.registerLanguage('css', css)
hljs.registerLanguage('javascript', javascript)
hljs.registerLanguage('php', php)
hljs.registerLanguage('shell', bash)

const decodeCode = value => String(value)
  .replace(/&lt;/gi, '<')
  .replace(/&gt;/gi, '>')
  .replace(/&quot;/gi, '"')
  .replace(/&#0?39;|&apos;/gi, "'")
  .replace(/&amp;/gi, '&')

const highlightCodeBlocks = html => html.replace(
  /<pre([^>]*)>\s*<code(?:\s+class=["'](?:language-)?([^"']+)["'])?>([\s\S]*?)<\/code>\s*<\/pre>/gi,
  (match, preAttrs, languageName, source) => {
    const language = String(languageName || '').trim().toLowerCase()
    const code = decodeCode(source)
    const result = language && hljs.getLanguage(language)
      ? hljs.highlight(code, { language, ignoreIllegals: true })
      : hljs.highlightAuto(code, ['html', 'css', 'javascript', 'php', 'shell'])
    const detected = language || result.language || 'plaintext'
    return `<pre${preAttrs}><button type="button" class="code-copy-button" aria-label="复制代码">复制</button><code class="hljs language-${detected}">${result.value}</code></pre>`
  }
)

const props = defineProps({
  item: { type: Object, required: true },
  category: { type: Object, required: true },
  config: { type: Object, default: () => ({}) }
})
const emit = defineEmits(['update:stats'])

const editorType = computed(() => String(props.item.content?.editor_type || 'html'))
const rawBody = computed(() => String(props.item.content?.content || '').trim())
const hasProtectedBlocks = computed(() => Array.isArray(props.item.content?.content_blocks) && props.item.content.content_blocks.length > 0)
const isPlainText = computed(() => ['text', 'plain'].includes(editorType.value))
const articleRoot = ref(null)
const activeHeadingId = ref('')
let headingObserver
let headingLockUntil = 0
let headingUnlockTimer

const parsedArticle = computed(() => {
  if (isPlainText.value) return { html: rawBody.value, headings: [], blocks: props.item.content?.content_blocks || [] }
  const headings = []
  let index = 0
  const enrich = source => highlightCodeBlocks(String(source || '')).replace(/<(h2)([^>]*)>([\s\S]*?)<\/\1>/gi, (match, tag, attrs, inner) => {
    index += 1
    const existingId = attrs.match(/\sid=["']([^"']+)["']/i)?.[1]
    const id = existingId || `article-section-${index}`
    const title = inner.replace(/<[^>]+>/g, '').replace(/&nbsp;/gi, ' ').trim()
    if (title) headings.push({ id, title, level: 2 })
    const nextAttrs = existingId ? attrs : `${attrs} id="${id}"`
    return `<${tag}${nextAttrs}>${inner}</${tag}>`
  })
  const sourceBlocks = Array.isArray(props.item.content?.content_blocks) ? props.item.content.content_blocks : []
  if (sourceBlocks.length) {
    const blocks = sourceBlocks.map(block => block?.type === 'public' ? { ...block, content: enrich(block.content) } : block)
    return { html: '', headings, blocks }
  }
  return { html: enrich(rawBody.value), headings, blocks: [] }
})

const body = computed(() => parsedArticle.value.html)
const headings = computed(() => parsedArticle.value.headings)
const renderedItem = computed(() => parsedArticle.value.blocks.length ? {
  ...props.item,
  content: { ...props.item.content, content_blocks: parsedArticle.value.blocks }
} : props.item)
const sidebarTypes = computed(() => (props.config.sidebarWidgets || []).filter(item => item.visible !== false).map(item => item.type))
const showToc = computed(() => !sidebarTypes.value.length || sidebarTypes.value.includes('toc'))

const observeHeadings = async () => {
  if (!import.meta.client) return
  headingObserver?.disconnect()
  await nextTick()
  const elements = headings.value
    .map(heading => articleRoot.value?.querySelector(`#${CSS.escape(heading.id)}`))
    .filter(Boolean)
  if (!elements.length) return
  activeHeadingId.value = elements[0].id
  headingObserver = new IntersectionObserver((entries) => {
    if (Date.now() < headingLockUntil) return
    const visible = entries
      .filter(entry => entry.isIntersecting)
      .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)
    if (visible[0]) activeHeadingId.value = visible[0].target.id
  }, { rootMargin: '-90px 0px -68% 0px', threshold: [0, 1] })
  elements.forEach(element => headingObserver.observe(element))
}

const scrollToHeading = (heading) => {
  if (!import.meta.client) return
  const target = articleRoot.value?.querySelector(`#${CSS.escape(heading.id)}`)
  if (!target) return
  activeHeadingId.value = heading.id
  headingLockUntil = Date.now() + 900
  window.clearTimeout(headingUnlockTimer)
  headingUnlockTimer = window.setTimeout(() => {
    headingLockUntil = 0
  }, 920)
  target.scrollIntoView({ behavior: 'smooth', block: 'start' })
  window.history.replaceState(window.history.state, '', `${window.location.pathname}${window.location.search}#${heading.id}`)
}

const copyText = async (value) => {
  if (navigator.clipboard?.writeText) {
    await navigator.clipboard.writeText(value)
    return
  }
  const textarea = document.createElement('textarea')
  textarea.value = value
  textarea.style.position = 'fixed'
  textarea.style.opacity = '0'
  document.body.appendChild(textarea)
  textarea.select()
  document.execCommand('copy')
  textarea.remove()
}

const handleArticleClick = async (event) => {
  if (!import.meta.client) return
  const button = event.target.closest?.('.code-copy-button')
  if (!button || !articleRoot.value?.contains(button)) return
  const code = button.parentElement?.querySelector('code')?.textContent || ''
  if (!code) return
  try {
    await copyText(code)
    button.textContent = '已复制'
    button.classList.add('is-copied')
    window.setTimeout(() => {
      button.textContent = '复制'
      button.classList.remove('is-copied')
    }, 1600)
  } catch {
    button.textContent = '复制失败'
    window.setTimeout(() => { button.textContent = '复制' }, 1600)
  }
}

onMounted(observeHeadings)
watch(body, observeHeadings)
onBeforeUnmount(() => {
  headingObserver?.disconnect()
  window.clearTimeout(headingUnlockTimer)
})
</script>

<template>
  <div class="article-layout" :class="{ 'has-toc': showToc && headings.length > 1 }">
    <article ref="articleRoot" class="article-detail">
      <header class="article-header">
        <VChip color="primary" variant="tonal" size="small">{{ category.title }}</VChip>
        <h1>{{ item.title }}</h1>
        <div class="meta">
          <span class="meta-author"><PhUser /><UserIdentityLine :user="item.publisher" :name="item.publisher?.name || item.author || '平台发布'" size="sm" :show-level="false" :show-vip="false" /></span>
          <span><PhClock />{{ item.updatedAt }}</span>
          <span><PhEye />{{ item.views || 0 }}</span>
        </div>
      </header>

      <div v-if="item.images?.length" class="article-gallery" :class="`count-${Math.min(item.images.length, 3)}`">
        <VImg v-for="(image, index) in item.images.slice(0, 3)" :key="image" :src="image" :alt="`${item.title} - ${index + 1}`" class="article-gallery-image" cover />
      </div>

      <ProtectedContentBody v-if="hasProtectedBlocks" class="article-body" :item="renderedItem" :fallback="item.description" />
      <div v-else-if="body" class="article-body" :class="{ 'plain-text': isPlainText }" @click="handleArticleClick">
        <div v-if="isPlainText">{{ body }}</div>
        <div v-else v-html="body" />
      </div>
      <div v-else class="article-empty">暂无正文内容</div>

      <DetailQuickActions
        appearance="article"
        :item="item"
        :likes="item.likes || 0"
        :favorites="item.favorites || 0"
        :shares="item.shares || 0"
        :liked="Boolean(item.liked)"
        :favorited="Boolean(item.favorited)"
        @update:stats="emit('update:stats', $event)"
      />
    </article>

    <aside v-if="showToc && headings.length > 1" class="article-toc">
      <strong><PhListBullets />文章目录</strong>
      <VTimeline side="end" align="start" density="compact" truncate-line="both" class="toc-timeline">
        <VTimelineItem
          v-for="heading in headings"
          :key="heading.id"
          :dot-color="activeHeadingId === heading.id ? 'primary' : 'grey-lighten-1'"
          size="x-small"
          :class="{ active: activeHeadingId === heading.id }"
        >
          <a :href="`#${heading.id}`" @click.prevent="scrollToHeading(heading)">{{ heading.title }}</a>
        </VTimelineItem>
      </VTimeline>
    </aside>
  </div>
</template>

<style scoped>
.article-layout{display:grid;min-width:0;gap:18px}.article-layout.has-toc{grid-template-columns:minmax(0,1fr) 220px;align-items:start}.article-detail{min-width:0;padding:36px 8%;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:12px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.article-header{text-align:center}.article-header h1{margin:14px 0 12px;font-size:30px;line-height:1.4}.meta{display:flex;margin-bottom:26px;justify-content:center;flex-wrap:wrap;gap:18px;color:rgba(var(--v-theme-on-surface),.55);font-size:12px}.meta span{display:flex;align-items:center;gap:5px}.meta svg{width:15px}.article-body{overflow-wrap:anywhere;color:rgba(var(--v-theme-on-surface),.78);font-size:15px;line-height:2}.article-body.plain-text{white-space:pre-wrap}.article-body :deep(p){margin:0 0 1.35em}.article-body :deep(h2){margin:30px 0 10px;color:rgb(var(--v-theme-on-surface));font-size:21px;scroll-margin-top:100px}.article-body :deep(h3){margin:24px 0 8px;color:rgb(var(--v-theme-on-surface));font-size:18px;scroll-margin-top:100px}.article-body :deep(img){display:block;max-width:100%;height:auto;margin:20px auto;border-radius:10px}.article-body :deep(ul),.article-body :deep(ol){padding-left:1.6em}.article-body :deep(a){color:rgb(var(--v-theme-primary))}.article-empty{padding:45px 0;color:rgba(var(--v-theme-on-surface),.45);font-size:13px;text-align:center}.article-toc{position:sticky;top:90px;max-height:calc(100vh - 110px);padding:17px 13px 18px;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:12px;background:rgb(var(--v-theme-surface));overflow:auto}.article-toc>strong{display:flex;margin:0 4px 12px;align-items:center;gap:7px;color:rgb(var(--v-theme-on-surface));font-size:13px}.article-toc>strong svg{width:17px;color:rgb(var(--v-theme-primary))}.toc-timeline{margin-left:-8px}.toc-timeline :deep(.v-timeline-divider__inner-dot){box-shadow:0 0 0 3px rgb(var(--v-theme-surface));transition:none!important}.toc-timeline :deep(.v-timeline-item__body){min-width:0;padding-block:5px}.toc-timeline :deep(.v-timeline-item__opposite){display:none}.toc-timeline a{display:block;max-width:145px;overflow:hidden;color:rgba(var(--v-theme-on-surface),.62);font-size:11px;font-weight:650;line-height:1.45;text-decoration:none;text-overflow:ellipsis;white-space:nowrap}.toc-timeline a:hover,.toc-timeline .active a{color:rgb(var(--v-theme-primary))}.article-toc::-webkit-scrollbar{width:5px}.article-toc::-webkit-scrollbar-thumb{border-radius:999px;background:rgba(var(--v-theme-on-surface),.16)}@media(max-width:1000px){.article-layout.has-toc{grid-template-columns:minmax(0,1fr)}.article-toc{position:relative;top:auto;grid-row:1;max-height:none}.toc-timeline a{max-width:none}}@media(max-width:650px){.article-detail{padding:22px 16px}.article-header h1{font-size:23px}.article-body{font-size:14px}.meta{gap:10px}}
.article-gallery{display:grid;margin:0 0 28px;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}.article-gallery.count-1{grid-template-columns:1fr}.article-gallery.count-2{grid-template-columns:repeat(2,minmax(0,1fr))}.article-gallery-image{aspect-ratio:16/10;border-radius:9px;background:rgba(var(--v-theme-on-surface),.06)}@media(max-width:650px){.article-gallery{gap:5px}.article-gallery-image{border-radius:6px}}
</style>
