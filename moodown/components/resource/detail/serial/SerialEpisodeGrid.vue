<script setup>
import { PhEye, PhLockSimple, PhPlay } from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, required: true },
  chapters: { type: Array, default: () => [] },
  categorySlug: { type: String, required: true }
})

const list = computed(() => props.chapters?.length ? props.chapters : [])

const formatDuration = (seconds) => {
  const value = Number(seconds || 0)
  if (!value) return ''
  const mins = Math.max(1, Math.round(value / 60))
  return `${mins}分钟`
}

const isLocked = (chapter) => {
  if (Number(chapter.is_preview) === 1) return false
  return chapter.access_type && chapter.access_type !== 'free'
}
</script>

<template>
  <VCard class="episode-card" rounded="lg" elevation="0">
    <h2><PhPlay />剧集列表</h2>
    <VDivider />
    <div v-if="list.length" class="episode-grid">
      <NuxtLink
        v-for="(chapter, index) in list"
        :key="chapter.id"
        :to="`/read/${categorySlug}/${item.id}/${chapter.id}`"
      >
        <div class="thumb" :class="{ 'has-image': item.image }">
          <VImg v-if="item.image" :src="item.image" cover />
          <div v-else class="episode-mark">
            <PhPlay weight="fill" />
            <b>{{ String(chapter.chapter_no || index + 1).padStart(2, '0') }}</b>
          </div>
          <span>
            <PhLockSimple v-if="isLocked(chapter)" />
            <PhPlay v-else />
            {{ Number(chapter.is_preview) === 1 ? '试看' : (formatDuration(chapter.duration) || '正片') }}
          </span>
        </div>
        <strong>第{{ chapter.chapter_no || index + 1 }}集</strong>
        <p>{{ chapter.title }}</p>
        <small>
          <PhEye />
          {{ chapter.image_count || '—' }}
          <template v-if="chapter.duration">　{{ formatDuration(chapter.duration) }}</template>
        </small>
      </NuxtLink>
    </div>
    <div v-else class="empty-tip">暂无剧集</div>
  </VCard>
</template>

<style scoped>
.episode-card{padding:18px;border:1px solid #e4e8ee;background:#fff}
.episode-card h2{display:flex;margin:0;padding:0 2px 13px;align-items:center;gap:7px;font-size:17px}
.episode-grid{display:grid;margin-top:14px;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.episode-grid>a{overflow:hidden;border:1px solid #e3e7ed;border-radius:10px;color:#303640}
.thumb{position:relative;aspect-ratio:16/10;overflow:hidden}
.thumb .v-img{height:100%}
.thumb span{position:absolute;right:5px;bottom:5px;display:flex;padding:2px 5px;align-items:center;gap:2px;border-radius:6px;background:rgba(22,27,35,.75);color:#fff;font-size:9px}
.episode-grid strong,.episode-grid p,.episode-grid small{display:block;margin:0;padding:0 8px}
.episode-grid strong{padding-top:8px;font-size:13px}
.episode-grid p{margin-top:2px;overflow:hidden;font-size:11px;text-overflow:ellipsis;white-space:nowrap}
.episode-grid small{display:flex;padding-top:5px;padding-bottom:8px;align-items:center;color:#9098a3;font-size:9px}
.empty-tip{padding:28px 12px;color:#8a929e;font-size:13px;text-align:center}
@media(max-width:600px){.episode-card{padding:13px}.episode-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.episode-card{border-color:rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}
.episode-grid>a{border-color:rgba(var(--v-theme-on-surface),.12);background:rgba(var(--v-theme-on-surface),.025);color:rgba(var(--v-theme-on-surface),.86);transition:border-color .18s,transform .18s}
.episode-grid>a:hover{border-color:rgba(var(--v-theme-primary),.5);transform:translateY(-2px)}
.episode-mark{display:grid;position:absolute;inset:0;place-items:center;background:linear-gradient(145deg,rgba(var(--v-theme-primary),.14),rgba(var(--v-theme-primary),.035));color:rgb(var(--v-theme-primary))}
.episode-mark>svg{width:24px;height:24px}
.episode-mark>b{position:absolute;top:8px;left:9px;color:rgba(var(--v-theme-on-surface),.25);font-size:18px}
.episode-grid small{color:rgba(var(--v-theme-on-surface),.5)}
</style>
