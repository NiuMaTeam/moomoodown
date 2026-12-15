<script setup>
/**
 * 首页画布：直接用前台真实组件在后台渲染，不再走 iframe。
 * 画布 = 普通 DOM，点选、拖动排序、插入位置都是本地交互。
 */
import HomeCarousel from '@/components/preview/home/HomeCarousel.vue'
import HomeFeatureGrid from '@/components/preview/home/HomeFeatureGrid.vue'
import HomeTextList from '@/components/preview/home/HomeTextList.vue'
import HomeMediaList from '@/components/preview/home/HomeMediaList.vue'
import HomeLatest from '@/components/preview/home/HomeLatest.vue'
import { buildHomeBlocks } from '@/preview/homeBlocks'

const props = defineProps({
  modules: { type: Array, default: () => [] },
  preview: { type: Object, default: () => ({ banners: [], sections: [] }) },
  selectedId: { type: [String, Number], default: null }
})
const emit = defineEmits(['select', 'reorder', 'add-layout', 'remove'])

const blocks = computed(() => buildHomeBlocks(props.modules, props.preview))
const selectedTitle = computed(() => {
  const block = blocks.value.find(item => item.entries.some(entry => String(entry.id) === String(props.selectedId)))
  return block?.title || '未选中模块'
})
const isSelected = block => block.entries.some(entry => String(entry.id) === String(props.selectedId))

const dragKey = ref('')
const dropIndex = ref(null)

function onCanvasClick(event) {
  const anchor = event.target.closest?.('a')
  if (anchor) event.preventDefault()
  if (event.target.closest?.('.block-tools')) return
  for (const block of blocks.value) {
    const node = event.target.closest?.(`[data-block-key="${CSS.escape(block.key)}"]`)
    if (node) {
      emit('select', block.entries[0]?.id ?? null)
      return
    }
  }
}

function onDragStart(event, block) {
  dragKey.value = block.key
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', block.key)
}
function resetDrag() {
  dragKey.value = ''
  dropIndex.value = null
}

/** 按屏幕坐标算插入下标：落在模块上半 → 插到它前面，下半 → 插到它后面，否则放末尾 */
function indexAt(x, y) {
  const block = document.elementFromPoint(x, y)?.closest?.('[data-block-key]')
  if (!block) return blocks.value.length
  const rect = block.getBoundingClientRect()
  const at = Number(block.dataset.index || 0)
  return y - rect.top < rect.height / 2 ? at : at + 1
}

function onCanvasDragOver(event) {
  event.preventDefault()
  if (event.dataTransfer) event.dataTransfer.dropEffect = dragKey.value ? 'move' : 'copy'
  dropIndex.value = indexAt(event.clientX, event.clientY)
}

function onDrop(event) {
  event.preventDefault()
  const types = Array.from(event.dataTransfer?.types || [])
  const index = indexAt(event.clientX, event.clientY)
  const beforeId = blocks.value[index]?.entries[0]?.id ?? null
  if (types.includes('application/moodown-home-layout')) {
    const layout = event.dataTransfer.getData('application/moodown-home-layout')
    if (layout) emit('add-layout', { layout, beforeId })
  } else if (dragKey.value) {
    const block = blocks.value.find(item => item.key === dragKey.value)
    const ids = block ? block.entries.map(entry => entry.id) : []
    const selfAnchor = beforeId != null && ids.some(id => String(id) === String(beforeId))
    if (block && !selfAnchor) emit('reorder', { ids, beforeId })
  }
  resetDrag()
}

function moveBy(block, step) {
  const list = [...blocks.value]
  const from = list.findIndex(item => item.key === block.key)
  const to = from + step
  if (from < 0 || to < 0 || to >= list.length) return
  const beforeId = step > 0
    ? (list[to + 1]?.entries[0]?.id ?? null)
    : list[to].entries[0]?.id ?? null
  emit('reorder', { ids: block.entries.map(entry => entry.id), beforeId })
}

function emitAdd(block) {
  emit('add-layout', { layout: null, beforeId: block.entries[0]?.id ?? null, ask: true })
}
function emitRemove(block) {
  emit('remove', block.entries.map(entry => entry.id))
}
</script>

<template>
  <div class="home-canvas">
    <div class="canvas-bar">
      <span class="dot" />
      <strong>首页画布</strong>
      <small>点选模块 · 拖 ⠿ 排序 · 从左侧拖入添加</small>
      <em>当前：{{ selectedTitle }}</em>
    </div>
    <div class="canvas-scroll">
      <div class="canvas-page" @click.capture="onCanvasClick" @dragenter.prevent @dragover="onCanvasDragOver" @drop="onDrop">
        <div v-if="!blocks.length" class="canvas-empty">从左侧组件库拖入模块，或点击组件添加</div>
        <template v-for="(block, index) in blocks" :key="block.key">
          <div class="drop-line" :class="{ active: dropIndex === index }" />
          <div
            class="canvas-block"
            :class="{ selected: isSelected(block), dragging: dragKey === block.key }"
            :data-block-key="block.key"
            :data-index="index"
          >
            <div class="block-view">
              <HomeCarousel v-if="block.layout === 'carousel'" v-bind="block.props" />
              <HomeFeatureGrid v-else-if="block.layout === 'feature_grid'" v-bind="block.props" />
              <HomeTextList v-else-if="block.layout === 'text_list'" v-bind="block.props" />
              <HomeMediaList v-else-if="block.layout === 'media_list'" v-bind="block.props" />
              <HomeLatest v-else v-bind="block.props" />
            </div>
            <div class="block-tools">
              <span class="tag">{{ block.label }}</span>
              <button draggable="true" title="拖动排序" @dragstart="onDragStart($event, block)" @dragend="resetDrag">⠿</button>
              <button title="上移" @click.stop="moveBy(block, -1)">↑</button>
              <button title="下移" @click.stop="moveBy(block, 1)">↓</button>
              <button title="在这里插入" @click.stop="emitAdd(block)">＋</button>
              <button title="从画布移除" @click.stop="emitRemove(block)">✕</button>
            </div>
            <span v-if="block.entries.length > 1" class="block-note">合并 {{ block.entries.length }} 个入口</span>
          </div>
        </template>
        <div
          class="drop-line end"
          :class="{ active: dropIndex === blocks.length }"
          @dragover.prevent="dropIndex = blocks.length"
        >拖到这里放到页面末尾</div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.home-canvas{display:flex;min-height:0;height:100%;flex-direction:column;gap:8px}
.canvas-bar{display:flex;flex:none;padding:0 4px;align-items:center;gap:8px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.canvas-bar strong{color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}
.canvas-bar .dot{width:7px;height:7px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.16)}
.canvas-bar em{margin-left:auto;padding:2px 8px;border-radius:999px;background:rgba(var(--v-theme-primary),.09);color:rgb(var(--v-theme-primary));font-style:normal;font-size:10px;font-weight:600}
.canvas-scroll{flex:1;min-height:0;overflow:auto;padding:14px;border-radius:12px;background:#eef1f6}
.canvas-page{position:relative;min-width:940px;padding:0 0 10px;border-radius:12px;background:rgb(var(--v-theme-background));box-shadow:0 8px 30px rgba(15,23,42,.08);overflow:hidden}
:global(.v-theme--dark) .canvas-scroll{background:#0d1117}
.canvas-empty{padding:70px 20px;color:var(--admin-muted);text-align:center;font-size:12px}
.canvas-block{position:relative;outline:1px dashed rgba(var(--v-theme-primary),0);outline-offset:-1px;transition:outline-color .15s ease,background-color .15s ease}
.canvas-block:hover{outline-color:rgba(var(--v-theme-primary),.35)}
.canvas-block:hover .block-tools{opacity:1;pointer-events:auto}
.canvas-block.selected{outline:2px solid rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.02)}
.canvas-block.selected .block-tools{opacity:1;pointer-events:auto}
.canvas-block.dragging{opacity:.45}
.block-view{pointer-events:auto}
.block-tools{position:absolute;z-index:6;top:6px;right:6px;display:flex;padding:3px;align-items:center;gap:2px;border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-surface));box-shadow:0 4px 14px rgba(15,23,42,.12);opacity:0;pointer-events:none;transition:opacity .15s ease}
.block-tools .tag{margin:0 4px 0 2px;color:var(--admin-muted);font-size:10px;white-space:nowrap}
.block-tools button{display:grid;width:22px;height:22px;place-items:center;border:0;border-radius:5px;background:transparent;color:var(--admin-muted);font-size:12px;cursor:pointer}
.block-tools button:hover{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}
.block-tools button[draggable=true]{cursor:grab}
.block-tools button[draggable=true]:active{cursor:grabbing}
.block-note{position:absolute;z-index:5;top:6px;left:8px;padding:1px 6px;border-radius:5px;background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));font-size:10px}
.drop-line{height:0;transition:height .12s ease,background-color .12s ease}
.drop-line.active{height:3px;margin:2px 0;border-radius:999px;background:rgb(var(--v-theme-primary))}
.drop-line.end{display:grid;height:30px;margin:6px 14px;place-items:center;border:1px dashed rgba(var(--v-theme-on-surface),.25);border-radius:8px;color:var(--admin-muted);font-size:10px;opacity:0;transition:opacity .15s ease}
.canvas-page:hover .drop-line.end{opacity:1}
.drop-line.end.active{opacity:1;border-color:rgb(var(--v-theme-primary));color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.06)}
</style>
