<script setup>
import * as PhosphorIcons from '@phosphor-icons/vue'

const props = defineProps({
  modelValue: { type: String, default: 'PhFile' },
  label: { type: String, default: '菜单图标' },
  clearable: { type: Boolean, default: false },
  hint: { type: String, default: '' },
  persistentHint: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue'])
const dialog = ref(false)
const keyword = ref('')
const visibleLimit = ref(120)

const semanticMap = { game: 'PhGameController', book: 'PhBookOpenText', comic: 'PhNewspaper', anime: 'PhPlay', code: 'PhCode', image: 'PhImage', app: 'PhAppWindow', article: 'PhArticle', forum: 'PhUsersThree', video: 'PhVideo', music: 'PhMusicNotes', template: 'PhSquaresFour', plugin: 'PhPuzzlePiece', material: 'PhPaintBrush', font: 'PhTextT', tool: 'PhToolbox', shop: 'PhStorefront', resource: 'PhPackage', reading: 'PhBooks', file: 'PhFile' }
const legacyMap = { 'mdi-gamepad-variant-outline': 'PhGameController', 'mdi-book-open-page-variant-outline': 'PhBookOpenText', 'mdi-bookshelf': 'PhBookshelf', 'mdi-newspaper-variant-outline': 'PhNewspaper', 'mdi-play-circle-outline': 'PhPlay', 'mdi-code-tags': 'PhCode', 'mdi-image-outline': 'PhImage', 'mdi-image-multiple-outline': 'PhImages', 'mdi-forum-outline': 'PhUsersThree', 'mdi-folder-outline': 'PhFile', 'mdi-home-outline': 'PhHouse', 'mdi-link-variant': 'PhLink' }
const labels = { PhGameController: '游戏', PhBookOpenText: '小说', PhNewspaper: '漫画 / 资讯', PhPlay: '动漫 / 播放', PhCode: '源码', PhImage: '图片', PhImages: '图库', PhAppWindow: '应用', PhArticle: '文章', PhUsersThree: '社区', PhVideo: '视频', PhMusicNotes: '音乐', PhSquaresFour: '模板', PhPuzzlePiece: '插件', PhPaintBrush: '素材 / 设计', PhTextT: '字体', PhToolbox: '工具', PhStorefront: '商城', PhPackage: '资源包', PhBooks: '读物', PhFile: '文件', PhHouse: '首页', PhLink: '链接', PhListBullets: '菜单' }
const featured = Object.keys(labels)
const humanize = name => name.replace(/^Ph/, '').replace(/([a-z0-9])([A-Z])/g, '$1 $2')
const allOptions = Object.keys(PhosphorIcons)
  .filter(name => /^Ph[A-Z]/.test(name))
  .sort((a, b) => {
    const ai = featured.indexOf(a); const bi = featured.indexOf(b)
    if (ai !== -1 || bi !== -1) return (ai === -1 ? 9999 : ai) - (bi === -1 ? 9999 : bi)
    return a.localeCompare(b)
  })
  .map(value => ({ value, label: labels[value] || humanize(value), icon: PhosphorIcons[value] }))

const normalizedValue = computed(() => {
  if (!props.modelValue) return props.clearable ? '' : 'PhFile'
  return legacyMap[props.modelValue] || semanticMap[props.modelValue] || props.modelValue || 'PhFile'
})
const selected = computed(() => allOptions.find(item => item.value === normalizedValue.value) || allOptions.find(item => item.value === 'PhFile'))
const filteredOptions = computed(() => {
  const query = keyword.value.trim().toLowerCase()
  return query ? allOptions.filter(item => `${item.label} ${item.value} ${humanize(item.value)}`.toLowerCase().includes(query)) : allOptions
})
const visibleOptions = computed(() => filteredOptions.value.slice(0, visibleLimit.value))
watch(keyword, () => { visibleLimit.value = 120 })
watch(dialog, value => { if (!value) { keyword.value = ''; visibleLimit.value = 120 } })
function selectIcon(item) { emit('update:modelValue', item.value); dialog.value = false }
function clearIcon() { emit('update:modelValue', ''); dialog.value = false }
</script>

<template>
  <div class="icon-picker-field">
    <div class="icon-picker-label">{{ label }}</div>
    <VBtn class="icon-picker-trigger" variant="outlined" block @click="dialog = true">
      <span class="selected-icon"><component :is="selected.icon" :size="21" weight="duotone" /></span>
      <span class="selected-copy">
        <strong>{{ modelValue ? selected.label : '未选择图标' }}</strong>
        <small>{{ modelValue ? selected.value : '点击选择' }}</small>
      </span>
      <VIcon icon="mdi-chevron-down" size="18" />
    </VBtn>
    <p v-if="hint && persistentHint" class="icon-picker-hint">{{ hint }}</p>
    <VDialog v-model="dialog" width="720" max-width="calc(100vw - 28px)">
      <VCard class="icon-picker-dialog">
        <VCardTitle class="picker-header">
          <div>
            <strong>选择{{ label }}</strong>
            <span>Phosphor Icons · 共 {{ allOptions.length }} 个</span>
          </div>
          <VBtn icon="mdi-close" variant="text" size="small" @click="dialog = false" />
        </VCardTitle>
        <VCardText>
          <VTextField v-model="keyword" autofocus clearable hide-details prepend-inner-icon="mdi-magnify" placeholder="搜索中文分类或英文图标名" variant="outlined" density="comfortable" />
          <div class="icon-grid">
            <button v-for="item in visibleOptions" :key="item.value" type="button" class="icon-option" :class="{ active: normalizedValue === item.value }" :title="item.value" @click="selectIcon(item)">
              <span><component :is="item.icon" :size="25" weight="duotone" /></span>
              <strong>{{ item.label }}</strong>
              <small>{{ item.value.replace(/^Ph/, '') }}</small>
            </button>
          </div>
          <div v-if="visibleOptions.length < filteredOptions.length" class="load-more">
            <VBtn variant="tonal" color="primary" @click="visibleLimit += 120">显示更多（剩余 {{ filteredOptions.length - visibleOptions.length }}）</VBtn>
          </div>
          <div v-if="clearable" class="load-more">
            <VBtn variant="text" @click="clearIcon">清除图标</VBtn>
          </div>
          <VEmptyState v-if="!filteredOptions.length" class="admin-empty-state" icon="mdi-image-search-outline" title="没有找到图标" text="可输入 Phosphor 图标的英文名称" />
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.icon-picker-field{display:grid;align-content:start;gap:6px}.icon-picker-label{padding-inline:1px;color:var(--admin-muted);font-size:var(--admin-font-xs)}.icon-picker-hint{margin:0;padding-inline:1px;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.45}.icon-picker-trigger{height:48px!important;padding:0 12px!important;justify-content:flex-start;border-color:rgba(var(--v-border-color),var(--v-border-opacity));font-size:var(--admin-font-sm);letter-spacing:0}.icon-picker-trigger :deep(.v-btn__content){width:100%;justify-content:flex-start;gap:10px}.selected-icon{display:grid;width:30px;height:30px;place-items:center;border-radius:7px;background:rgba(var(--v-theme-primary),.09);color:rgb(var(--v-theme-primary))}.selected-copy{display:grid;min-width:0;margin-right:auto;text-align:left;line-height:1.15}.selected-copy strong{max-width:230px;overflow:hidden;font-size:var(--admin-font-sm);font-weight:550;text-overflow:ellipsis;white-space:nowrap}.selected-copy small{margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}.icon-picker-dialog{overflow:hidden;border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));background:rgb(var(--v-theme-surface))}.picker-header{display:flex;padding:18px 20px 14px!important;align-items:flex-start;justify-content:space-between}.picker-header>div{display:grid}.picker-header strong{color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650}.picker-header span{margin-top:4px;color:var(--admin-muted);font-size:var(--admin-font-xs);font-weight:400}.icon-grid{display:grid;max-height:430px;padding:16px 2px 2px;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;overflow-y:auto}.icon-option{display:grid;min-width:0;padding:11px 6px 9px;place-items:center;border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));border-radius:9px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface));cursor:pointer;transition:border-color .16s ease,background .16s ease,transform .16s ease}.icon-option:hover{border-color:rgba(var(--v-theme-primary),.55);background:rgba(var(--v-theme-primary),.045);transform:translateY(-1px)}.icon-option.active{border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.09);color:rgb(var(--v-theme-primary))}.icon-option>span{display:grid;width:34px;height:34px;place-items:center}.icon-option strong,.icon-option small{display:block;width:100%;overflow:hidden;text-align:center;text-overflow:ellipsis;white-space:nowrap}.icon-option strong{margin-top:3px;font-size:var(--admin-font-xs);font-weight:550}.icon-option small{margin-top:2px;color:var(--admin-muted);font-size:9px}.load-more{display:flex;padding-top:14px;justify-content:center}.load-more :deep(.v-btn){font-size:var(--admin-font-xs);letter-spacing:0}@media(max-width:600px){.icon-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
