<script setup>
import { PhArrowsOut } from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, required: true },
  category: { type: Object, default: () => ({ title: '图片' }) }
})

const viewerOpen = ref(false)
const viewerIndex = ref(0)

const galleryImages = computed(() => {
  const list = [
    props.item.image,
    ...(props.item.gallery || []),
    ...(props.item.images || [])
  ].filter(Boolean)
  return [...new Set(list)]
})

const metaRows = computed(() => [
  { label: '分辨率', value: props.item.size || props.item.raw?.platform || '—' },
  { label: '文件格式', value: props.item.format || props.item.raw?.language || '—' },
  { label: '下载次数', value: props.item.downloads || props.item.sales || 0 }
])

const openViewer = (index = 0) => {
  viewerIndex.value = index
  viewerOpen.value = true
}
</script>

<template>
  <div class="gallery-detail">
    <VCard class="image-stage" rounded="lg" elevation="0">
      <button class="stage-main" type="button" @click="openViewer(0)">
        <VImg :src="item.image" :alt="item.title" contain />
        <span><PhArrowsOut /> 点击放大</span>
      </button>
      <div v-if="galleryImages.length > 1" class="stage-thumbs">
        <button
          v-for="(image, index) in galleryImages"
          :key="`${image}-${index}`"
          type="button"
          @click="openViewer(index)"
        >
          <VImg :src="image" cover />
        </button>
      </div>
    </VCard>
    <div class="image-side">
      <VCard class="image-info" rounded="lg" elevation="0">
        <h1>{{ item.title }}</h1>
        <p>{{ item.description || '适合作为桌面、手机背景或设计素材使用的高清图片资源。' }}</p>
        <VDivider />
        <dl>
          <div v-for="row in metaRows" :key="row.label">
            <dt>{{ row.label }}</dt>
            <dd>{{ row.value }}</dd>
          </div>
        </dl>
      </VCard>
      <ResourcePurchasePanel :item="item" :category="category" />
    </div>

    <ImageViewer
      v-model="viewerOpen"
      v-model:index="viewerIndex"
      :images="galleryImages"
      :title="item.title"
    />
  </div>
</template>

<style scoped>
.gallery-detail{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:18px}
.image-stage,.image-info{border:1px solid #e4e8ee;background:#fff}
.image-stage{display:grid;min-height:580px;padding:22px;gap:12px;align-content:center;background:#eef1f5}
.stage-main{position:relative;display:grid;width:100%;min-height:480px;padding:0;place-items:center;border:0;border-radius:12px;background:transparent;cursor:zoom-in}
.stage-main .v-img{width:100%;height:100%}
.stage-main>span{position:absolute;right:12px;bottom:12px;display:flex;padding:6px 10px;align-items:center;gap:5px;border-radius:8px;background:rgba(20,27,38,.72);color:#fff;font-size:11px;opacity:0;transition:opacity .18s}
.stage-main:hover>span{opacity:1}
.stage-thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(72px,1fr));gap:8px}
.stage-thumbs button{padding:0;overflow:hidden;border:2px solid transparent;border-radius:8px;background:transparent;cursor:pointer}
.stage-thumbs button:hover{border-color:#3b82f6}
.stage-thumbs .v-img{aspect-ratio:1;background:#e5e9ef}
.image-side{display:grid;align-content:start;gap:14px}
.image-info{padding:24px}
.image-info h1{margin:0;font-size:23px}
.image-info p{margin:10px 0 20px;color:#737d8a;font-size:13px;line-height:1.7}
dl{margin:18px 0}
dl div{display:flex;padding:8px 0;justify-content:space-between;font-size:13px}
dt{color:#8b939e}
dd{margin:0;font-weight:650}
.image-side :deep(.purchase-panel){position:static}
@media(max-width:800px){.gallery-detail{grid-template-columns:1fr}.image-stage{min-height:360px;padding:10px}.stage-main{min-height:300px}}
</style>
