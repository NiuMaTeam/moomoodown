<script setup>
import { PhArrowsOut, PhImages } from '@phosphor-icons/vue'

const props = defineProps({
  images: { type: Array, default: () => [] },
  title: { type: String, default: '资源预览' },
  heading: { type: String, default: '资源截图' }
})

const activeIndex = ref(0)
const viewerOpen = ref(false)

const openViewer = (index = activeIndex.value) => {
  activeIndex.value = index
  viewerOpen.value = true
}
</script>

<template>
  <VCard v-if="images.length" class="preview-card" rounded="xl" elevation="0">
    <div class="preview-heading">
      <div><PhImages weight="duotone" /><strong>{{ heading }}</strong><span>共 {{ images.length }} 张</span></div>
      <VBtn variant="text" size="small" @click="openViewer(activeIndex)"><PhArrowsOut /> 查看大图</VBtn>
    </div>

    <button class="preview-main" type="button" @click="openViewer(activeIndex)">
      <VImg :src="images[activeIndex]" :alt="`${title}预览图`" cover />
      <span><PhArrowsOut /> 点击放大查看</span>
    </button>

    <div class="preview-thumbs">
      <button
        v-for="(image, index) in images"
        :key="`${image}-${index}`"
        type="button"
        :class="{ active: activeIndex === index }"
        @click="activeIndex = index"
        @dblclick="openViewer(index)"
      >
        <VImg :src="image" cover />
      </button>
    </div>

    <ImageViewer
      v-model="viewerOpen"
      v-model:index="activeIndex"
      :images="images"
      :title="title"
    />
  </VCard>
</template>

<style scoped>
.preview-card{padding:19px;border:1px solid #e1e6ed;background:#fff}.preview-heading,.preview-heading>div{display:flex;align-items:center}.preview-heading{margin-bottom:14px;justify-content:space-between}.preview-heading>div{gap:8px}.preview-heading svg{color:rgb(var(--v-theme-primary))}.preview-heading strong{font-size:17px}.preview-heading span{color:#969eaa;font-size:10px}.preview-heading :deep(.v-btn){font-size:11px}.preview-main{position:relative;display:block;width:100%;padding:0;overflow:hidden;border:0;border-radius:12px;background:#edf0f4;cursor:zoom-in}.preview-main .v-img{aspect-ratio:16/8}.preview-main>span{position:absolute;right:12px;bottom:12px;display:flex;padding:6px 9px;align-items:center;gap:5px;border-radius:7px;background:rgba(20,27,38,.7);color:#fff;font-size:10px;opacity:0;transition:opacity .18s}.preview-main:hover>span{opacity:1}.preview-thumbs{display:grid;margin-top:10px;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}.preview-thumbs button{padding:2px;overflow:hidden;border:2px solid transparent;border-radius:9px;background:transparent;cursor:pointer}.preview-thumbs button.active{border-color:rgb(var(--v-theme-primary))}.preview-thumbs .v-img{aspect-ratio:16/10;border-radius:5px;background:#edf0f4}@media(max-width:600px){.preview-card{padding:14px}.preview-main .v-img{aspect-ratio:16/10}.preview-thumbs{gap:4px}}
</style>
