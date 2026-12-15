export const EMPTY_STATS = Object.freeze({
  purchases: 0,
  favorites: 0,
  downloads: 0,
  published: 0,
  comments: 0
})

export const EMPTY_ORDERS = Object.freeze({
  pending_payment: 0,
  paid: 0,
  completed: 0,
  refunding: 0
})

export const EMPTY_ASSETS = Object.freeze({
  purchases: [],
  favorites: [],
  downloads: [],
  published: [],
  comments: []
})

export function buildStatItems(stats = {}) {
  const data = { ...EMPTY_STATS, ...stats }
  return [
    { key: 'purchases', label: '已购资源', value: data.purchases, icon: 'bag', tone: 'blue' },
    { key: 'favorites', label: '我的收藏', value: data.favorites, icon: 'heart', tone: 'pink' },
    { key: 'downloads', label: '下载记录', value: data.downloads, icon: 'download', tone: 'cyan' },
    { key: 'published', label: '发布资源', value: data.published, icon: 'upload', tone: 'gold' },
    { key: 'comments', label: '我的评论', value: data.comments, icon: 'comment', tone: 'blue' }
  ]
}

export function formatJoinedAt(value) {
  if (!value) return ''
  const date = new Date(String(value).replace(/-/g, '/'))
  if (Number.isNaN(date.getTime())) return String(value)
  return date.toLocaleDateString('zh-CN')
}
