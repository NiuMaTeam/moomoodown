<script setup>
const props = defineProps({
  item: { type: Object, required: true },
  category: { type: Object, required: true },
  config: { type: Object, required: true },
  related: { type: Array, default: () => [] },
  categorySlug: { type: String, required: true }
})

const moduleTitles = computed(() => ({
  pricing: '定价信息',
  serialDirectory: props.config.contentMode === 'episodes' ? '剧集列表' : '章节列表'
}))
const tocItems = computed(() =>
  (props.config.mainModules || ['pricing', 'serialDirectory']).map((name, index) => ({
    id: `detail-module-${name}`,
    title: moduleTitles.value[name] || name,
    index: String(index + 1).padStart(2, '0')
  }))
)

const coverRatio = computed(() => props.item.coverRatio || props.category.coverRatio || '2 / 3')
const isLandscapeCover = computed(() => {
  const [width, height] = String(coverRatio.value).split('/').map(value => Number(value.trim()))
  return Number.isFinite(width) && Number.isFinite(height) && width > height
})

const emit = defineEmits(['update:stats'])
</script>

<template>
  <div class="serial-layout" :class="{ 'episode-layout': config.contentMode === 'episodes', 'landscape-cover': isLandscapeCover }">
    <div class="serial-main">
      <ResourceBasicInfo
        :item="item"
        :category="category"
        :cover-ratio="coverRatio"
        variant="serial"
      />

      <VCard class="content-tabs block" rounded="lg" elevation="0">
        <VTabs color="primary" density="comfortable">
          <VTab value="content" href="#detail-module-serialDirectory">{{ config.contentMode === 'episodes' ? '剧集列表' : '章节列表' }}</VTab>
          <VTab value="comments" href="#detail-comments">评论（{{ item.comments || 0 }}）</VTab>
        </VTabs>
      </VCard>

      <DetailContentModules
        :modules="config.mainModules"
        :item="item"
        :category="category"
        :category-slug="categorySlug"
        :config="config"
      />
    </div>

    <aside class="serial-sidebar">
      <ResourcePurchasePanel
        v-if="Number(item.allow_download) === 1"
        :item="item"
        :category="category"
      />
      <DetailContentToc :items="tocItems" compact />
      <DetailQuickActions
        :likes="item.likes || 0"
        :favorites="item.favorites || 0"
        :shares="item.shares || 0"
        :liked="Boolean(item.liked)"
        :favorited="Boolean(item.favorited)"
        :item="item"
        @update:stats="emit('update:stats', $event)"
      />
      <DetailPlainListModule />
      <DetailTextNumberListModule />
      <SerialRelatedList :items="related" :category-slug="categorySlug" />
    </aside>
  </div>
</template>

<style scoped>
.serial-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;align-items:start;gap:20px}.serial-main{min-width:0;max-width:100%}.work-card{display:flex;min-width:0;padding:24px;gap:28px;border:1px solid #e1e6ed;background:linear-gradient(135deg,#fff 0%,#fdfefe 62%,#f7faff 100%);box-shadow:0 7px 22px rgba(35,45,61,.08)!important}.cover{width:180px;max-height:250px;flex:none;overflow:hidden;border-radius:15px;background:#edf0f4;box-shadow:0 15px 34px rgba(30,38,51,.18)}.cover img{width:100%;height:100%;object-fit:cover;transition:transform .4s ease}.cover:hover img{transform:scale(1.035)}.chapter-work{position:relative;min-height:292px;margin-top:48px;padding:28px 30px 25px 258px;overflow:visible!important}.chapter-work::before{position:absolute;bottom:17px;left:27px;width:202px;height:270px;border-radius:22px;background:linear-gradient(145deg,rgba(59,130,246,.12),rgba(95,210,217,.06));content:"";filter:blur(.2px);transform:rotate(-2deg)}.chapter-work .cover{position:absolute;top:-31px;left:39px;z-index:2;width:188px;max-height:none;border:3px solid rgba(255,255,255,.94);border-radius:20px;box-shadow:0 24px 48px rgba(25,34,49,.25),0 5px 12px rgba(25,34,49,.12);transform:rotate(.35deg)}.chapter-work .work-copy{align-self:center}.work-copy{min-width:0;flex:1}.work-copy h1{margin:10px 0 9px;color:#171b22;font-size:26px;font-weight:780;letter-spacing:0;line-height:1.35}.work-meta{display:flex;margin-bottom:14px;flex-wrap:wrap;gap:14px;color:#687483;font-size:12px}.work-meta span{display:flex;align-items:center;gap:4px}.work-meta svg{width:15px}.work-copy dl{display:grid;margin:15px 0;grid-template-columns:repeat(3,1fr);gap:12px}.work-copy dl div{display:grid;padding:5px 8px;gap:3px;border-left:2px solid #e2eaf6}.work-copy dt{display:flex;align-items:center;gap:5px;color:#84909e;font-size:11px}.work-copy dd{margin:0;color:#202631;font-size:13px;font-weight:750}.work-copy h3{margin:11px 0 6px;color:#242a33;font-size:13px;font-weight:750}.work-intro{max-height:76px;padding-right:8px;overflow-y:auto;overscroll-behavior:contain;scrollbar-color:#aab3c1 transparent;scrollbar-width:thin}.work-intro::-webkit-scrollbar{width:5px}.work-intro::-webkit-scrollbar-track{background:transparent}.work-intro::-webkit-scrollbar-thumb{border-radius:8px;background:#b5bdc9}.work-intro::-webkit-scrollbar-thumb:hover{background:#8f99a8}.work-intro p{margin:0;color:#4f5b69;font-size:13.5px;line-height:1.8}.block{margin-top:16px}.content-tabs{border:1px solid #e4e8ee;background:#fff}.serial-sidebar{display:grid;position:sticky;top:78px;width:330px;min-width:0;max-width:100%;height:max-content;margin-top:48px;align-self:start;gap:14px;contain:layout paint}.serial-sidebar>*{min-width:0}.serial-sidebar :deep(.detail-module-card){padding:15px}.serial-sidebar :deep(.module-heading){margin-bottom:11px}.serial-sidebar :deep(.module-heading span){display:none}.serial-sidebar :deep(.plain-list){grid-template-columns:1fr}.serial-sidebar :deep(.text-number-list div){display:grid;gap:5px}.serial-sidebar :deep(.text-number-list strong){white-space:normal}.serial-sidebar :deep(.text-number-list span){justify-self:start}.episode-layout .chapter-work{min-height:270px;padding-left:292px}.episode-layout .chapter-work::before{bottom:58px;width:250px;height:168px}.episode-layout .chapter-work .cover{top:-22px;width:244px;aspect-ratio:16/10!important}
@media(max-width:1024px) and (min-width:901px){.serial-layout{grid-template-columns:minmax(0,1fr) 300px;gap:16px}.serial-sidebar{width:300px}.chapter-work{padding-left:225px}.chapter-work .cover{left:28px;width:166px}.episode-layout .chapter-work{padding-left:258px}.episode-layout .chapter-work .cover{width:216px}}
@media(max-width:900px){.serial-layout{grid-template-columns:1fr}.serial-sidebar{display:none;margin-top:0}}
@media(max-width:650px){.work-card,.chapter-work{min-height:0;margin-top:12px;padding:14px;gap:14px;overflow:hidden!important}.chapter-work::before{display:none}.chapter-work .cover,.cover{position:relative;top:auto;left:auto;width:108px;max-height:168px;border-width:1px;border-radius:11px;box-shadow:0 9px 20px rgba(30,38,51,.17);transform:none}.work-copy h1{font-size:19px}.work-meta{font-size:10px;gap:8px}.work-meta span:nth-child(n+4){display:none}.work-copy dl{grid-template-columns:repeat(2,1fr);margin:9px 0;gap:4px}.work-copy dl div{padding:2px 5px}.work-copy dl div:nth-child(3){display:none}.work-copy h3{margin-top:7px}.work-intro{max-height:52px}.work-intro p{font-size:11px;line-height:1.55}.episode-layout .chapter-work{min-height:0;padding-left:14px}.episode-layout .chapter-work .cover{top:auto;width:108px;aspect-ratio:16/10!important}}
.work-card{border-color:rgba(var(--v-theme-on-surface),.12);background:linear-gradient(135deg,rgb(var(--v-theme-surface)) 0%,rgb(var(--v-theme-surface)) 62%,rgba(var(--v-theme-primary),.035) 100%);color:rgb(var(--v-theme-on-surface))}
.chapter-work::before{display:none}
.cover{background:rgba(var(--v-theme-on-surface),.06)}
.chapter-work .cover{border-color:rgba(var(--v-theme-on-surface),.18)}
.work-copy h1,.work-copy dd,.work-copy h3{color:rgb(var(--v-theme-on-surface))}
.work-meta,.work-copy dt{color:rgba(var(--v-theme-on-surface),.58)}
.work-copy dl div{border-color:rgba(var(--v-theme-on-surface),.12)}
.work-intro p{color:rgba(var(--v-theme-on-surface),.72)}
.content-tabs{border-color:rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}
.block{margin-top:14px}.serial-sidebar{margin-top:24px}
.landscape-cover .chapter-work{min-height:270px;padding-left:292px}.landscape-cover .chapter-work .cover{top:-22px;width:244px;aspect-ratio:var(--cover-ratio)!important}.episode-layout .chapter-work .cover{aspect-ratio:var(--cover-ratio)!important}
@media(max-width:1024px) and (min-width:901px){.landscape-cover .chapter-work{padding-left:258px}.landscape-cover .chapter-work .cover{width:216px}}
@media(max-width:650px){.landscape-cover .chapter-work{padding-left:14px}.landscape-cover .chapter-work .cover{top:auto;width:108px;aspect-ratio:var(--cover-ratio)!important}}
</style>
<style scoped>
.serial-sidebar{position:static;top:auto;max-height:none;overflow:visible;overscroll-behavior:auto;contain:none}
.serial-sidebar :deep(.purchase-panel){position:static;top:auto}
</style>
