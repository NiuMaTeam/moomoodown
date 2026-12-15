<script setup>
import { PhBookOpen, PhEye, PhLockSimple } from '@phosphor-icons/vue'

const props = defineProps({
  chapters: { type: Array, default: () => [] },
  count: { type: Number, default: 0 },
  categorySlug: { type: String, required: true },
  resourceId: { type: [String, Number], required: true }
})

const page = ref(1)
const { isLoggedIn } = useAuthState()
const { openLogin } = useAuthDialog()
const pageSize = 20

const list = computed(() => {
  if (props.chapters?.length) return props.chapters
  return []
})

const pageCount = computed(() => Math.max(1, Math.ceil(list.value.length / pageSize)))

const paged = computed(() => {
  const start = (page.value - 1) * pageSize
  return list.value.slice(start, start + pageSize)
})

const totalLabel = computed(() => props.count || list.value.length)

const isLocked = (chapter) => {
  if (Number(chapter.is_preview) === 1) return false
  return chapter.access_type && chapter.access_type !== 'free'
}

const openChapter = (event, chapter) => {
  if (!isLocked(chapter) || isLoggedIn.value) return
  event.preventDefault()
  event.stopPropagation()
  event.stopImmediatePropagation?.()
  openLogin()
}

const displayTitle = (chapter) => {
  const title = String(chapter?.title || '').trim()
  if (/^(第.{1,12}[章节回卷集话篇部]|序章|楔子|引子|前言|后记|尾声|终章|番外)/u.test(title)) {
    return title
  }
  return `第 ${chapter?.chapter_no || ''} 章${title ? ` · ${title}` : ''}`
}

watch(() => props.chapters, () => { page.value = 1 })
</script>

<template>
  <VCard class="chapter-card" rounded="lg" elevation="0">
    <h2>
      <PhBookOpen />章节列表
      <VChip size="x-small" color="primary">共 {{ totalLabel }} 章</VChip>
    </h2>
    <VDivider />

    <template v-if="paged.length">
      <NuxtLink
        v-for="chapter in paged"
        :key="chapter.id"
        :to="`/read/${categorySlug}/${resourceId}/${chapter.id}`"
        class="chapter"
        :class="{ locked: isLocked(chapter) }"
        @click.capture="openChapter($event, chapter)"
      >
        <div>
          <strong>{{ displayTitle(chapter) }}</strong>
          <VChip v-if="!isLocked(chapter)" size="x-small" color="success">
            {{ Number(chapter.is_preview) === 1 ? '试读' : '免费' }}
          </VChip>
          <VChip v-else size="x-small" color="error" variant="tonal">
            <PhLockSimple />需购买
          </VChip>
        </div>
        <small>
          {{ chapter.published_at || '待发布' }}
          <template v-if="chapter.word_count">　<PhEye /> {{ chapter.word_count }} 字</template>
        </small>
      </NuxtLink>
      <VPagination
        v-if="pageCount > 1"
        v-model="page"
        :length="pageCount"
        density="compact"
        rounded="circle"
        class="pager"
      />
    </template>
    <div v-else class="empty-tip">暂无章节</div>
  </VCard>
</template>

<style scoped>
.chapter-card{padding:18px;border:1px solid #e4e8ee;background:#fff}
.chapter-card h2{display:flex;margin:0;padding:0 2px 13px;align-items:center;gap:7px;font-size:17px}
.chapter{display:block;width:100%;padding:18px 12px;border:0;border-bottom:1px solid #edf0f4;background:transparent;color:#303641;text-align:left;cursor:pointer}
.chapter.locked{color:#7f8792}
.chapter>div,.chapter small{display:flex;align-items:center;gap:7px}
.chapter strong{font-size:14px;font-weight:600}
.chapter small{margin-top:7px;color:#939ba6;font-size:10px}
.chapter small svg{width:12px}
.pager{margin:18px 0 8px}
.empty-tip{padding:28px 12px;color:#8a929e;font-size:13px;text-align:center}
@media(max-width:600px){.chapter-card{padding:13px}.chapter{padding:15px 5px}.chapter strong{font-size:13px}}
.chapter-card{border-color:rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}
.chapter{border-color:rgba(var(--v-theme-on-surface),.09);color:rgba(var(--v-theme-on-surface),.86);transition:background-color .18s,color .18s}
.chapter:hover{background:rgba(var(--v-theme-primary),.07);color:rgb(var(--v-theme-primary))}
.chapter.locked{color:rgba(var(--v-theme-on-surface),.58)}
.chapter small{color:rgba(var(--v-theme-on-surface),.5)}
</style>
