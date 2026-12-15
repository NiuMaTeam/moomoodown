<script setup>
import { PhCaretRight } from '@phosphor-icons/vue'

defineProps({
  tabs: {
    type: Array,
    default: () => ['猜你喜欢', '热门推荐', '最近更新', '科技新闻']
  },
  items: {
    type: Array,
    default: () => [
      '付费资源的购买与下载使用说明',
      '网站运营与 SEO 优化的区别',
      '网站策划怎么做？从内容定位开始',
      'SEO 优化：如何提升排名并保持稳定',
      '新款 iPad 在创作与学习中的体验'
    ]
  }
})

const activeTab = ref(0)
const page = ref(1)
const rankColors = ['rank-red', 'rank-orange', 'rank-blue', 'rank-cyan', 'rank-green']
</script>

<template>
  <VCard class="text-rank-card" rounded="lg" elevation="0">
    <VTabs
      v-model="activeTab"
      class="text-rank-tabs"
      color="primary"
      density="compact"
      height="38"
      show-arrows
    >
      <VTab v-for="tab in tabs" :key="tab" class="text-rank-tab" :ripple="true">
        {{ tab }}
      </VTab>
    </VTabs>

    <VDivider />

    <VList class="text-rank-list" density="compact" lines="one">
      <VListItem
        v-for="(entry, index) in items"
        :key="entry"
        :to="`/resource/notices/text-${index + 1}`"
        class="text-rank-item"
        rounded="lg"
      >
        <template #prepend>
          <VAvatar class="rank-index" :class="rankColors[index % rankColors.length]" rounded="sm" size="22">
            {{ index + 1 }}
          </VAvatar>
        </template>
        <VListItemTitle class="rank-title">{{ entry }}</VListItemTitle>
      </VListItem>
    </VList>

    <div class="rank-pager">
      <VBtn
        v-for="value in [1, 2, 3]"
        :key="value"
        :color="page === value ? 'primary' : undefined"
        :variant="page === value ? 'flat' : 'tonal'"
        class="pager-btn"
        size="small"
        min-width="30"
        height="30"
        @click="page = value"
      >
        {{ value }}
      </VBtn>
      <VBtn class="pager-btn" variant="text" size="small" min-width="26" height="30" disabled>…</VBtn>
      <VBtn class="pager-btn" variant="tonal" size="small" min-width="30" height="30" @click="page = 27">27</VBtn>
      <VBtn
        class="pager-btn"
        variant="tonal"
        size="small"
        min-width="30"
        height="30"
        aria-label="下一页"
        @click="page = Math.min(page + 1, 27)"
      >
        <PhCaretRight weight="bold" />
      </VBtn>
    </div>
  </VCard>
</template>

<style scoped>
.text-rank-card {
  overflow: hidden;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  background: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
}
.text-rank-tabs { padding: 0 10px; }
.text-rank-tab {
  min-width: auto !important;
  padding: 0 8px !important;
  font-size: 13px !important;
  font-weight: 650 !important;
  letter-spacing: 0 !important;
  text-transform: none !important;
}
.text-rank-tabs :deep(.v-tab__slider) { height: 3px; border-radius: 3px 3px 0 0; }
.text-rank-list { padding: 8px; background: transparent; }
.text-rank-item { min-height: 36px !important; padding-inline: 7px !important; }
.text-rank-item + .text-rank-item { margin-top: 2px; }
.text-rank-item :deep(.v-list-item__prepend) { margin-right: 9px !important; }
.text-rank-item:hover { background: rgba(var(--v-theme-primary), .07); }
.rank-index { font-size: 12px; font-weight: 800; }
.rank-title {
  overflow: hidden;
  font-size: 13px !important;
  font-weight: 600;
  line-height: 1.45;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.text-rank-item:hover .rank-title { color: rgb(var(--v-theme-primary)); }
.rank-red { background: #fff0f1 !important; color: #ef5361 !important; }
.rank-orange { background: #fff4e5 !important; color: #ed982f !important; }
.rank-blue { background: #eaf2ff !important; color: #3b82f6 !important; }
.rank-cyan { background: #e9f8fb !important; color: #28a9bd !important; }
.rank-green { background: #eaf8ef !important; color: #36a866 !important; }
.rank-pager {
  display: flex;
  padding: 0 15px 14px;
  align-items: center;
  gap: 6px;
}
.pager-btn { border-radius: 7px !important; letter-spacing: 0 !important; }
.pager-btn :deep(.v-btn__content) { font-size: 12px; }
.pager-btn svg { width: 14px; height: 14px; }
:global(.v-theme--moodownDark .rank-red) { background: rgba(239,83,97,.16) !important; }
:global(.v-theme--moodownDark .rank-orange) { background: rgba(237,152,47,.16) !important; }
:global(.v-theme--moodownDark .rank-blue) { background: rgba(59,130,246,.18) !important; }
:global(.v-theme--moodownDark .rank-cyan) { background: rgba(40,169,189,.17) !important; }
:global(.v-theme--moodownDark .rank-green) { background: rgba(54,168,102,.17) !important; }
@media (max-width: 600px) {
  .text-rank-tab { padding: 0 7px !important; font-size: 12px !important; }
  .rank-title { font-size: 12.5px !important; }
}
</style>
