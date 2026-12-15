<script setup>
import { PhArrowRight, PhDownloadSimple, PhFolderOpen } from '@phosphor-icons/vue'

const props = defineProps({
  assets: { type: Object, required: true },
  loading: { type: Boolean, default: false },
  modelValue: { type: String, default: 'purchases' }
})
const emit = defineEmits(['update:modelValue'])

const tab = computed({ get: () => props.modelValue, set: value => emit('update:modelValue', value) })
const tabs = [
  { value: 'purchases', label: '已购资源' },
  { value: 'favorites', label: '我的收藏' },
  { value: 'downloads', label: '下载记录' },
  { value: 'published', label: '我的发布' },
  { value: 'comments', label: '我的评论' }
]

const activeItems = computed(() => props.assets[tab.value] || [])

const resourceTo = (item) => `/resource/${item.category || 'r'}/${item.id}`
</script>

<template>
  <VCard class="asset-panel" rounded="xl" elevation="0">
    <div class="panel-heading">
      <div><PhFolderOpen :size="21" weight="duotone" /><h2>我的资源库</h2></div>
      <span v-if="loading" class="loading-tip">加载中…</span>
      <span v-else class="loading-tip">共 {{ activeItems.length }} 条</span>
    </div>

    <VTabs v-model="tab" color="primary" density="comfortable" class="asset-tabs">
      <VTab v-for="item in tabs" :key="item.value" :value="item.value">{{ item.label }}</VTab>
    </VTabs>

    <VWindow v-model="tab">
      <VWindowItem v-for="tabItem in tabs" :key="tabItem.value" :value="tabItem.value">
        <div class="asset-list">
          <NuxtLink
            v-for="item in activeItems"
            :key="`${tabItem.value}-${item.id}`"
            :to="resourceTo(item)"
            class="asset-row"
          >
            <VImg :src="item.image || '/images/site-background.png'" cover class="asset-cover" />
            <div class="asset-copy">
              <strong>{{ item.title }}</strong>
              <span>{{ item.meta }}</span>
            </div>
            <VChip size="small" color="primary" variant="tonal">{{ item.status }}</VChip>
            <VBtn icon size="small" variant="text" color="primary" aria-label="查看资源">
              <PhDownloadSimple />
            </VBtn>
          </NuxtLink>

          <div v-if="!loading && !activeItems.length" class="asset-empty">这里暂时还没有内容</div>
          <div v-if="loading && !activeItems.length" class="asset-empty">正在加载…</div>
        </div>
      </VWindowItem>
    </VWindow>
  </VCard>
</template>

<style scoped lang="scss">
.asset-panel{padding:20px;border:1px solid #e2e7ee;background:rgba(255,255,255,.94)}.panel-heading,.panel-heading>div{display:flex;align-items:center}.panel-heading{justify-content:space-between}.panel-heading>div{gap:7px}.panel-heading h2{margin:0;font-size:17px}.panel-heading>div svg{color:#3b82f6}.loading-tip{color:#9199a4;font-size:12px}.asset-tabs{margin-top:12px;border-bottom:1px solid #edf0f4}.asset-list{display:grid;padding-top:8px}.asset-row{display:grid;min-height:86px;padding:10px 8px;grid-template-columns:94px minmax(0,1fr) auto 34px;align-items:center;gap:13px;border-bottom:1px solid #edf0f4;border-radius:10px;color:inherit;transition:background .18s ease}.asset-row:hover{background:#f6f9fd}.asset-cover{width:94px;height:62px;border-radius:8px;background:#edf0f4}.asset-copy{display:grid;min-width:0;gap:7px}.asset-copy strong,.asset-copy span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.asset-copy strong{font-size:14px}.asset-copy span{color:#9199a4;font-size:11px}.asset-empty{padding:60px;text-align:center;color:#939ba6}@media(max-width:620px){.asset-panel{padding:14px}.asset-tabs :deep(.v-btn){min-width:74px;padding:0 8px;font-size:11px}.asset-row{grid-template-columns:72px minmax(0,1fr) auto;gap:9px}.asset-cover{width:72px;height:52px}.asset-row>.v-btn{display:none}.asset-row>.v-chip{font-size:10px}}
</style>
