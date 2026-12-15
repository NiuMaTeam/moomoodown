<script setup>
/**
 * 详情画布：用共享包里的前台 widget 组件原生渲染，不再套 iframe。
 * 主栏 / 侧栏都是普通 DOM，点选、拖动、隐藏、删除都是本地交互。
 */
import { DetailLayoutShell, DetailWidgetRenderer } from '@moodown/detail-widgets'
import { createMockDetail } from '@/preview/detailMock'

const props = defineProps({
  regions: { type: Object, required: true },
  selectedId: { type: String, default: '' },
  detailTemplate: { type: String, default: 'marketplace' }
})
const emit = defineEmits(['add', 'select', 'move', 'remove', 'visible'])

const { item, category } = createMockDetail()
const listOf = region => props.regions?.[region] || []
const isSelected = widget => String(props.selectedId) === String(widget.id)

const dragInfo = ref(null)
const dropAt = ref(null)

function resetDrag() {
  dragInfo.value = null
  dropAt.value = null
}

function onWidgetDragStart(event, widget, region) {
  dragInfo.value = { id: widget.id, region }
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', String(widget.id))
}

/** 按屏幕坐标定位落点区域与插入下标，不依赖事件 target，避免 drop 目标漂移 */
function resolveDrop(x, y) {
  const probe = document.elementFromPoint(x, y)
  const widget = probe?.closest?.('.d-widget')
  if (widget) {
    const rect = widget.getBoundingClientRect()
    const at = Number(widget.dataset.index || 0)
    return { region: widget.closest('.d-region')?.dataset.region || 'main', index: y - rect.top > rect.height / 2 ? at + 1 : at }
  }
  const regionEl = probe?.closest?.('.d-region')
  const sideRect = document.querySelector('.detail-canvas .d-sidebar')?.getBoundingClientRect()
  const region = regionEl?.dataset.region || (sideRect && x >= sideRect.left - 10 ? 'sidebar' : 'main')
  return { region, index: listOf(region).length }
}

function onCanvasDragOver(event) {
  event.preventDefault()
  if (event.dataTransfer) event.dataTransfer.dropEffect = dragInfo.value ? 'move' : 'copy'
  dropAt.value = resolveDrop(event.clientX, event.clientY)
}

function onCanvasDrop(event) {
  event.preventDefault()
  const widgetType = event.dataTransfer?.getData('application/moodown-widget')
  const { region, index } = resolveDrop(event.clientX, event.clientY)
  if (widgetType) {
    emit('add', { type: widgetType, region, index })
  } else if (dragInfo.value) {
    const source = listOf(dragInfo.value.region)
    const sourceIndex = source.findIndex(widget => widget.id === dragInfo.value.id)
    if (sourceIndex >= 0) {
      emit('move', {
        id: dragInfo.value.id,
        region: dragInfo.value.region,
        index: sourceIndex,
        targetRegion: region,
        targetIndex: index
      })
    }
  }
  resetDrag()
}

function toggleVisible(widget) {
  emit('visible', { id: widget.id, visible: widget.visible === false })
}
</script>

<template>
  <VCard border class="template-canvas">
    <header>
      <div><VIcon icon="mdi-monitor-dashboard" /><h2>详情页画布</h2></div>
      <small>点选组件 · 拖 ⠿ 排序 · 从左侧拖入</small>
    </header>
    <VDivider />
    <div class="canvas-body">
      <div class="canvas-scroll">
        <div class="detail-canvas" @click.capture="emit('select', $event.target.closest('.d-widget')?.dataset.widgetId || '')" @dragenter.prevent @dragover="onCanvasDragOver" @drop="onCanvasDrop">
          <DetailLayoutShell>
            <div class="d-region d-main" data-region="main">
              <div v-if="!listOf('main').length" class="d-empty">把左侧「内容组件」拖到这里</div>
              <div
                v-for="(widget, index) in listOf('main')"
                :key="widget.id"
                class="d-widget"
                :class="{
                  'is-selected': isSelected(widget),
                  'is-hidden': widget.visible === false,
                  'drop-before': dropAt?.region === 'main' && dropAt.index === index,
                  'drop-after': dropAt?.region === 'main' && dropAt.index === index + 1
                }"
                :data-widget-id="widget.id"
                :data-index="index"
              >
                <div class="d-tools">
                  <span class="d-name">{{ widget.title || widget.type }}</span>
                  <button draggable="true" title="拖动排序" @dragstart="onWidgetDragStart($event, widget, 'main')" @dragend="resetDrag">⠿</button>
                  <button title="在前台显示或隐藏" @click.stop="toggleVisible(widget)">{{ widget.visible === false ? '◌' : '◉' }}</button>
                  <button class="danger" title="删除组件" @click.stop="emit('remove', widget.id)">✕</button>
                </div>
                <!-- 正文组件直接渲染示例富文本，代码块才能看到前台的 macOS 窗口样式 -->
                <div v-if="widget.type === 'intro'" class="d-intro">
                  <div class="d-intro-head">{{ widget.title || '资源详情' }}</div>
                  <div class="rich-body" v-html="item.content.content" />
                </div>
                <DetailWidgetRenderer v-else :widget="widget" :item="item" :category="category" :cover-ratio="category.coverRatio" />
              </div>
            </div>
            <div class="d-region d-sidebar" data-region="sidebar">
              <div v-if="!listOf('sidebar').length" class="d-empty">把「侧栏组件」拖到这里</div>
              <div
                v-for="(widget, index) in listOf('sidebar')"
                :key="widget.id"
                class="d-widget"
                :class="{
                  'is-selected': isSelected(widget),
                  'is-hidden': widget.visible === false,
                  'drop-before': dropAt?.region === 'sidebar' && dropAt.index === index,
                  'drop-after': dropAt?.region === 'sidebar' && dropAt.index === index + 1
                }"
                :data-widget-id="widget.id"
                :data-index="index"
              >
                <div class="d-tools">
                  <span class="d-name">{{ widget.title || widget.type }}</span>
                  <button draggable="true" title="拖动排序" @dragstart="onWidgetDragStart($event, widget, 'sidebar')" @dragend="resetDrag">⠿</button>
                  <button title="在前台显示或隐藏" @click.stop="toggleVisible(widget)">{{ widget.visible === false ? '◌' : '◉' }}</button>
                  <button class="danger" title="删除组件" @click.stop="emit('remove', widget.id)">✕</button>
                </div>
                <!-- 正文组件直接渲染示例富文本，代码块才能看到前台的 macOS 窗口样式 -->
                <div v-if="widget.type === 'intro'" class="d-intro">
                  <div class="d-intro-head">{{ widget.title || '资源详情' }}</div>
                  <div class="rich-body" v-html="item.content.content" />
                </div>
                <DetailWidgetRenderer v-else :widget="widget" :item="item" :category="category" :cover-ratio="category.coverRatio" />
              </div>
            </div>
          </DetailLayoutShell>
        </div>
      </div>
    </div>
  </VCard>
</template>

<style scoped>
.template-canvas{display:flex;height:100%;min-width:0;min-height:0;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);flex-direction:column}
.template-canvas>header{display:flex;min-height:54px;padding:0 14px;align-items:center;justify-content:space-between;gap:10px}
.template-canvas>header>div{display:flex;align-items:center;gap:7px}
.template-canvas h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.template-canvas>header .v-icon{color:rgb(var(--v-theme-primary))}
.template-canvas>header small{overflow:hidden;color:var(--admin-muted);font-size:var(--admin-font-xs);text-overflow:ellipsis;white-space:nowrap}
.canvas-body{display:flex;min-height:0;flex:1;overflow:hidden}
.canvas-scroll{flex:1;min-height:0;overflow:auto;padding:14px;background:#eef1f6}
.detail-canvas{min-width:1000px;padding:18px;border-radius:12px;background:rgb(var(--v-theme-background));box-shadow:0 8px 30px rgba(15,23,42,.08)}
:global(.v-theme--dark) .canvas-scroll{background:#0d1117}
.d-region{display:flex;min-width:0;flex-direction:column;gap:12px}
.d-empty{display:grid;height:90px;place-items:center;border:1px dashed rgba(var(--v-theme-on-surface),.25);border-radius:10px;color:var(--admin-muted);font-size:11px}
.d-widget{position:relative;border-radius:10px;outline:1px dashed transparent;outline-offset:2px;transition:outline-color .15s ease,opacity .15s ease}
.d-widget:hover{outline-color:rgba(var(--v-theme-primary),.4)}
.d-widget:hover .d-tools{opacity:1;pointer-events:auto}
.d-widget.is-selected{outline:2px solid rgb(var(--v-theme-primary))}
.d-widget.is-selected .d-tools{opacity:1;pointer-events:auto}
.d-widget.is-hidden{opacity:.45}
.d-widget.is-hidden::after{content:'前台已隐藏';position:absolute;top:6px;left:8px;padding:1px 6px;border-radius:5px;background:rgb(var(--v-theme-warning));color:#fff;font-size:10px}
.d-widget.drop-before::before,.d-widget.drop-after::after{content:'';position:absolute;z-index:5;left:0;right:0;height:3px;border-radius:999px;background:rgb(var(--v-theme-primary))}
.d-widget.drop-before::before{top:-8px}
.d-widget.drop-after::after{bottom:-8px}
.d-tools{position:absolute;z-index:6;top:6px;right:6px;display:flex;padding:3px;align-items:center;gap:2px;border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-surface));box-shadow:0 4px 14px rgba(15,23,42,.12);opacity:0;pointer-events:none;transition:opacity .15s ease}
.d-tools .d-name{margin:0 4px 0 2px;color:var(--admin-muted);font-size:10px;white-space:nowrap}
.d-tools button{display:grid;width:22px;height:22px;place-items:center;border:0;border-radius:5px;background:transparent;color:var(--admin-muted);font-size:12px;cursor:pointer}
.d-tools button:hover{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}
.d-tools button.danger:hover{background:rgba(var(--v-theme-error),.12);color:rgb(var(--v-theme-error))}
.d-tools button[draggable=true]{cursor:grab}
.d-intro{padding:18px 20px;border:1px solid rgba(var(--v-theme-on-surface),.1);border-radius:14px;background:rgb(var(--v-theme-surface))}
.d-intro-head{margin-bottom:6px;color:rgb(var(--v-theme-on-surface));font-size:15px;font-weight:700}
</style>

<style>
/* 画布内富文本与代码块：与前台同一套 macOS 窗口样式，只作用于 .detail-canvas */
.detail-canvas .detail-widget-renderer .rich-body h2,
.detail-canvas .detail-widget-renderer .rich-content h2 {
  margin: 26px 0 12px;
  font-size: 19px;
  font-weight: 760;
  letter-spacing: -0.02em;
}
.detail-canvas .detail-widget-renderer .rich-body p,
.detail-canvas .detail-widget-renderer .rich-content p {
  margin: 10px 0;
  color: rgba(var(--v-theme-on-surface), 0.72);
  font-size: 14px;
  line-height: 1.8;
}
.detail-canvas pre {
  position: relative;
  margin: 14px 0;
  padding: 46px 18px 18px;
  overflow: auto;
  border-radius: 13px;
  background: #111827;
  color: #e2e8f0;
  font: 12.5px/1.75 "SFMono-Regular", Consolas, monospace;
}
.detail-canvas pre::before {
  content: '';
  position: absolute;
  top: 15px;
  left: 16px;
  width: 11px;
  height: 11px;
  border-radius: 50%;
  background: #ff5f57;
  box-shadow: 18px 0 0 #febc2e, 36px 0 0 #28c840;
}
.detail-canvas pre code {
  display: block;
  background: transparent;
  color: inherit;
  font: inherit;
}
</style>
