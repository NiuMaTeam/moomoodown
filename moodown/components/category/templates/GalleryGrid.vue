<script setup>
import { PhArrowSquareOut, PhHeart } from '@phosphor-icons/vue'

const props = defineProps({
  items: { type: Array, required: true },
  categorySlug: { type: String, required: true }
})

const ratios = [1.45, 0.82, 1.12, 0.72, 1.32, 0.92]
const columnCount = ref(4)

const updateColumnCount = () => {
  if (window.innerWidth <= 700) columnCount.value = 2
  else if (window.innerWidth <= 1050) columnCount.value = 3
  else columnCount.value = 4
}

onMounted(() => {
  updateColumnCount()
  window.addEventListener('resize', updateColumnCount, { passive: true })
})

onBeforeUnmount(() => window.removeEventListener('resize', updateColumnCount))

const masonryColumns = computed(() => {
  const columns = Array.from({ length: columnCount.value }, () => ({ height: 0, items: [] }))

  props.items.forEach((item, index) => {
    const ratio = ratios[index % ratios.length]
    const target = columns.reduce((shortest, column) => (column.height < shortest.height ? column : shortest))
    target.items.push({ ...item, ratio, flatIndex: index })
    target.height += (1 / ratio) + 0.16
  })

  return columns
})

const detailTo = item => item.detailTo || `/resource/${props.categorySlug}/${item.id}`
</script>

<template>
  <div class="gallery-masonry" :style="{ '--column-count': columnCount }">
    <div v-for="(column, columnIndex) in masonryColumns" :key="columnIndex" class="masonry-column">
      <VCard
        v-for="item in column.items"
        :key="item.id"
        class="gallery-card"
        rounded="lg"
        elevation="0"
        role="link"
        tabindex="0"
        @click="navigateTo(detailTo(item))"
        @keydown.enter="navigateTo(detailTo(item))"
      >
        <div class="image-link">
          <VImg
            :src="item.image"
            :alt="item.title"
            :aspect-ratio="item.ratio"
            cover
            class="gallery-image"
          >
            <template #placeholder>
              <div class="image-placeholder">
                <VProgressCircular indeterminate color="primary" size="28" width="2" />
              </div>
            </template>

            <div class="image-top">
              <VChip v-if="item.format" size="x-small" color="surface" variant="flat">{{ item.format }}</VChip>
              <VChip v-if="item.size" size="x-small" color="surface" variant="flat">{{ item.size }}</VChip>
            </div>

            <div class="image-overlay">
              <VBtn :to="detailTo(item)" icon size="small" color="surface" aria-label="查看详情" @click.stop>
                <PhArrowSquareOut :size="17" />
              </VBtn>
            </div>
          </VImg>
        </div>

        <div class="gallery-info">
          <NuxtLink :to="detailTo(item)" :title="item.title" @click.stop>
            <h2>{{ item.title }}</h2>
          </NuxtLink>
          <span><PhHeart :size="14" />{{ item.likes ?? 0 }}</span>
        </div>
      </VCard>
    </div>
  </div>
</template>

<style scoped lang="scss">
.gallery-masonry {
  display: grid;
  grid-template-columns: repeat(var(--column-count), minmax(0, 1fr));
  align-items: start;
  gap: 15px;
}

.masonry-column {
  display: grid;
  min-width: 0;
  align-content: start;
  gap: 15px;
}

.gallery-card {
  overflow: hidden;
  border: 1px solid #e4e8ee;
  background: #fff;
}

.image-link {
  position: relative;
  display: block;
  cursor: pointer;
}

.gallery-image {
  background: #edf0f4;
}

.image-placeholder {
  display: grid;
  width: 100%;
  height: 100%;
  place-items: center;
  background: #f1f4f8;
}

.image-top,
.image-overlay {
  position: absolute;
  left: 10px;
  right: 10px;
  display: flex;
  gap: 6px;
}

.image-top {
  top: 10px;
  justify-content: space-between;
}

.image-overlay {
  bottom: 10px;
  justify-content: flex-end;
  opacity: 0;
  transition: opacity .18s ease;
}

.image-link:hover .image-overlay {
  opacity: 1;
}

.gallery-info {
  display: flex;
  padding: 12px 13px;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.gallery-info h2 {
  margin: 0;
  overflow: hidden;
  font-size: 13px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.gallery-info span {
  display: flex;
  flex: none;
  align-items: center;
  gap: 4px;
  color: #8a93a0;
  font-size: 12px;
}

@media (max-width: 700px) {
  .image-overlay {
    opacity: 1;
  }
}
</style>
