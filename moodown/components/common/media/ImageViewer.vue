<script setup>
import {
  PhCaretLeft,
  PhCaretRight,
  PhMagnifyingGlassMinus,
  PhMagnifyingGlassPlus,
  PhX
} from '@phosphor-icons/vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  images: { type: Array, default: () => [] },
  index: { type: Number, default: 0 },
  title: { type: String, default: '' }
})

const emit = defineEmits(['update:modelValue', 'update:index'])

const open = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value)
})

const currentIndex = computed({
  get: () => Math.min(Math.max(0, props.index), Math.max(0, props.images.length - 1)),
  set: value => emit('update:index', value)
})

const scale = ref(1)
const offsetX = ref(0)
const offsetY = ref(0)
const dragging = ref(false)
const dragStart = ref({ x: 0, y: 0, ox: 0, oy: 0 })

const currentSrc = computed(() => props.images[currentIndex.value] || '')
const total = computed(() => props.images.length)

const resetTransform = () => {
  scale.value = 1
  offsetX.value = 0
  offsetY.value = 0
}

watch(open, (value) => {
  if (value) resetTransform()
})

watch(currentIndex, () => resetTransform())

const close = () => {
  open.value = false
}

const prev = () => {
  if (total.value <= 1) return
  currentIndex.value = (currentIndex.value - 1 + total.value) % total.value
}

const next = () => {
  if (total.value <= 1) return
  currentIndex.value = (currentIndex.value + 1) % total.value
}

const zoomIn = () => {
  scale.value = Math.min(4, Number((scale.value + 0.25).toFixed(2)))
}

const zoomOut = () => {
  scale.value = Math.max(1, Number((scale.value - 0.25).toFixed(2)))
  if (scale.value === 1) {
    offsetX.value = 0
    offsetY.value = 0
  }
}

const onWheel = (event) => {
  event.preventDefault()
  if (event.deltaY < 0) zoomIn()
  else zoomOut()
}

const onPointerDown = (event) => {
  if (scale.value <= 1) return
  dragging.value = true
  dragStart.value = {
    x: event.clientX,
    y: event.clientY,
    ox: offsetX.value,
    oy: offsetY.value
  }
  event.currentTarget.setPointerCapture?.(event.pointerId)
}

const onPointerMove = (event) => {
  if (!dragging.value) return
  offsetX.value = dragStart.value.ox + (event.clientX - dragStart.value.x)
  offsetY.value = dragStart.value.oy + (event.clientY - dragStart.value.y)
}

const onPointerUp = () => {
  dragging.value = false
}

const onKeydown = (event) => {
  if (!open.value) return
  if (event.key === 'Escape') close()
  if (event.key === 'ArrowLeft') prev()
  if (event.key === 'ArrowRight') next()
  if (event.key === '+' || event.key === '=') zoomIn()
  if (event.key === '-') zoomOut()
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Teleport to="body">
    <Transition name="viewer-fade">
      <div
        v-if="open && currentSrc"
        class="image-viewer"
        role="dialog"
        aria-modal="true"
        @click.self="close"
      >
        <header class="viewer-bar">
          <div class="viewer-title">
            <strong>{{ title || '图片预览' }}</strong>
            <span v-if="total">{{ currentIndex + 1 }} / {{ total }}</span>
          </div>
          <div class="viewer-tools">
            <button type="button" aria-label="缩小" @click="zoomOut"><PhMagnifyingGlassMinus /></button>
            <button type="button" class="zoom-label" @click="resetTransform">{{ Math.round(scale * 100) }}%</button>
            <button type="button" aria-label="放大" @click="zoomIn"><PhMagnifyingGlassPlus /></button>
            <button type="button" class="close-btn" aria-label="关闭" @click="close"><PhX /></button>
          </div>
        </header>

        <button v-if="total > 1" type="button" class="nav prev" aria-label="上一张" @click="prev">
          <PhCaretLeft />
        </button>
        <button v-if="total > 1" type="button" class="nav next" aria-label="下一张" @click="next">
          <PhCaretRight />
        </button>

        <div
          class="viewer-stage"
          :class="{ zoomed: scale > 1, dragging }"
          @wheel.prevent="onWheel"
          @pointerdown="onPointerDown"
          @pointermove="onPointerMove"
          @pointerup="onPointerUp"
          @pointercancel="onPointerUp"
          @dblclick="scale > 1 ? resetTransform() : zoomIn()"
        >
          <img
            :src="currentSrc"
            :alt="title || '预览图'"
            :style="{
              transform: `translate(${offsetX}px, ${offsetY}px) scale(${scale})`
            }"
            draggable="false"
          >
        </div>

        <div v-if="total > 1" class="viewer-thumbs">
          <button
            v-for="(image, i) in images"
            :key="`${image}-${i}`"
            type="button"
            :class="{ active: i === currentIndex }"
            @click="currentIndex = i"
          >
            <img :src="image" alt="">
          </button>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped lang="scss">
.image-viewer{position:fixed;inset:0;z-index:2600;display:grid;grid-template-rows:auto 1fr auto;background:rgba(10,14,22,.92);backdrop-filter:blur(6px)}.viewer-bar{display:flex;padding:14px 18px;align-items:center;justify-content:space-between;gap:12px;color:#fff}.viewer-title{display:grid;gap:3px;min-width:0}.viewer-title strong{overflow:hidden;font-size:14px;text-overflow:ellipsis;white-space:nowrap}.viewer-title span{color:rgba(255,255,255,.65);font-size:12px}.viewer-tools{display:flex;align-items:center;gap:6px}.viewer-tools button{display:grid;width:36px;height:36px;place-items:center;border:0;border-radius:10px;background:rgba(255,255,255,.1);color:#fff;cursor:pointer}.viewer-tools button:hover{background:rgba(255,255,255,.18)}.zoom-label{width:auto!important;padding:0 10px;font-size:12px;font-weight:700}.close-btn{background:rgba(255,255,255,.16)!important}.viewer-stage{position:relative;display:grid;place-items:center;overflow:hidden;cursor:zoom-in;touch-action:none;user-select:none}.viewer-stage.zoomed{cursor:grab}.viewer-stage.dragging{cursor:grabbing}.viewer-stage img{max-width:min(92vw,1280px);max-height:min(78vh,860px);object-fit:contain;transform-origin:center center;transition:transform .08s linear;pointer-events:none}.nav{position:absolute;top:50%;z-index:2;display:grid;width:46px;height:46px;place-items:center;border:0;border-radius:50%;background:rgba(255,255,255,.12);color:#fff;cursor:pointer;transform:translateY(-50%)}.nav:hover{background:rgba(255,255,255,.22)}.nav.prev{left:16px}.nav.next{right:16px}.nav svg{width:24px;height:24px}.viewer-thumbs{display:flex;padding:12px 16px 18px;justify-content:center;gap:8px;overflow-x:auto}.viewer-thumbs button{flex:none;width:58px;height:42px;padding:0;overflow:hidden;border:2px solid transparent;border-radius:8px;background:#1f2937;cursor:pointer;opacity:.72}.viewer-thumbs button.active,.viewer-thumbs button:hover{border-color:#60a5fa;opacity:1}.viewer-thumbs img{width:100%;height:100%;object-fit:cover}.viewer-fade-enter-active,.viewer-fade-leave-active{transition:opacity .18s ease}.viewer-fade-enter-from,.viewer-fade-leave-to{opacity:0}@media(max-width:700px){.viewer-bar{padding:12px}.nav{width:38px;height:38px}.nav.prev{left:8px}.nav.next{right:8px}.viewer-stage img{max-width:96vw;max-height:68vh}}
</style>
