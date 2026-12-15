<script setup>
import { resolvePhosphorIcon } from '~/utils/resolvePhosphorIcon'

const props = defineProps({
  name: { type: String, default: '' },
  url: { type: String, default: '' },
  size: { type: [Number, String], default: 18 },
  weight: { type: String, default: 'bold' }
})

const icon = computed(() => resolvePhosphorIcon(props.name))
</script>

<template>
  <img
    v-if="url"
    class="phosphor-icon-img"
    :src="url"
    alt=""
    :style="{ width: `${size}px`, height: `${size}px` }"
  >
  <component :is="icon" v-else :size="Number(size)" :weight="weight" />
</template>

<style scoped>
.phosphor-icon-img {
  display: block;
  object-fit: contain;
  flex: none;
}
</style>
