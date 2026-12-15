export const COMMENT_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '待审核', value: '0' },
  { title: '正常', value: '1' },
  { title: '隐藏', value: '2' },
  { title: '违规', value: '3' },
]

export const COMMENT_STATUS_META = {
  0: { title: '待审核', color: 'warning' },
  1: { title: '正常', color: 'success' },
  2: { title: '隐藏', color: 'default' },
  3: { title: '违规', color: 'error' },
}

export function userLabel(user) {
  if (!user) return '—'
  return user.nickname || user.username || `#${user.id}`
}
