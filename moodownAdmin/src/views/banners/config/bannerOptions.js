export const BANNER_POSITIONS = [
  { title: '首页', value: 'home' },
  { title: '分类页', value: 'category' },
  { title: '资源页', value: 'resource' },
  { title: '用户中心', value: 'user_center' },
]

export const BANNER_TARGET_TYPES = [
  { title: '无跳转', value: 'none' },
  { title: '资源', value: 'resource' },
  { title: '文章', value: 'article' },
  { title: '分类', value: 'category' },
  { title: '外链 / 自定义', value: 'external_url' },
]

export const BANNER_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '启用', value: '1' },
  { title: '禁用', value: '0' },
]

export function positionLabel(value) {
  return BANNER_POSITIONS.find((i) => i.value === value)?.title || value || '—'
}

export function targetTypeLabel(value) {
  return BANNER_TARGET_TYPES.find((i) => i.value === value)?.title || value || '—'
}
