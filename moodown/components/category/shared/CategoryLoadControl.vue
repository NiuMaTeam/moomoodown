<script setup>
import { PhArrowDown } from '@phosphor-icons/vue'

const props = defineProps({
  mode: { type: String, default: 'pagination' },
  hasMore: Boolean,
  loading: Boolean
})

const emit = defineEmits(['loadMore'])
const sentinel = ref(null)
let observer

onMounted(() => {
  if (props.mode !== 'infinite') return
  observer = new IntersectionObserver(([entry]) => {
    if (entry.isIntersecting && props.hasMore && !props.loading) emit('loadMore')
  }, { rootMargin: '220px' })
  if (sentinel.value) observer.observe(sentinel.value)
})

onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <div v-if="mode !== 'pagination'" ref="sentinel" class="load-control">
    <VBtn
      v-if="mode === 'loadMore' && hasMore"
      variant="tonal"
      color="primary"
      :loading="loading"
      @click="emit('loadMore')"
    >
      <PhArrowDown :size="17" />
      加载更多
    </VBtn>
    <VProgressCircular v-else-if="mode === 'infinite' && hasMore" indeterminate color="primary" size="24" width="2" />
    <span v-else>已经到底了</span>
  </div>
</template>

<style scoped lang="scss">
.load-control {
  display: flex;
  min-height: 68px;
  align-items: center;
  justify-content: center;
  color: #9299a4;
  font-size: 11px;
}

.load-control .v-btn {
  min-width: 132px;
  font-size: 12px;
}
</style>
