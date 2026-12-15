export const SECTION_TYPES = [
  { title: '资源列表', value: 'resources' },
  { title: '分类', value: 'categories' },
  { title: '排行', value: 'ranking' },
  { title: 'Banner', value: 'banner' },
  { title: '自定义', value: 'custom' },
]

export const DATA_SOURCES = [
  { title: '手动挑选', value: 'manual' },
  { title: '最新', value: 'latest' },
  { title: '热门', value: 'popular' },
  { title: '销量', value: 'sales' },
  { title: '指定分类', value: 'category' },
]

export const DISPLAY_STYLES = [
  { title: '资源卡片列表', value: 'resource_grid' },
  { title: '文字列表', value: 'text_list' },
  { title: '分类入口卡片', value: 'feature_card' },
  { title: '首页轮播', value: 'carousel' },
]

export function sectionTypeLabel(value) {
  return SECTION_TYPES.find((i) => i.value === value)?.title || value || '—'
}

export function dataSourceLabel(value) {
  return DATA_SOURCES.find((i) => i.value === value)?.title || value || '—'
}
