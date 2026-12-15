export const NAV_LOCATIONS = [
  { value: 'header', title: '主导航', hint: '站点顶部菜单' },
  { value: 'footer', title: '页脚导航', hint: '页脚链接分组' },
]

export const TARGET_TYPES = [
  { title: '无跳转', value: 'none' },
  { title: '首页', value: 'home' },
  { title: '分类', value: 'category' },
  { title: '资源', value: 'resource' },
  { title: '文章', value: 'article' },
  { title: '自定义链接', value: 'url' },
]

export const OPEN_TARGETS = [
  { title: '当前窗口', value: '_self' },
  { title: '新窗口', value: '_blank' },
]

export const PERMISSIONS = [
  { title: '全部可见', value: '' },
  { title: '仅游客', value: 'guest' },
  { title: '登录用户', value: 'user' },
  { title: '会员', value: 'member' },
  { title: '管理员', value: 'admin' },
]

export function emptyNavForm(location = 'header') {
  return {
    id: null,
    location,
    parent_id: null,
    title: '',
    icon_name: '',
    icon_file_id: null,
    icon_file: null,
    icon_color: '',
    badge_text: '',
    badge_color: '#ff5b70',
    badge_text_color: '#ffffff',
    text_effect: 'default',
    text_color: '',
    text_gradient_color: '#8b5cf6',
    badge_effect: 'solid',
    badge_gradient_color: '#ff9f43',
    target_type: 'none',
    target_category_id: null,
    target_resource_id: null,
    target_url: '',
    open_target: '_self',
    permission: '',
    status: 1,
    sort: 0,
  }
}

export function itemToForm(item, location) {
  return {
    id: item.id,
    location: item.location || location,
    parent_id: item.parent_id ?? null,
    title: item.title || '',
    icon_name: item.icon_name || '',
    icon_file_id: item.icon_file_id || null,
    icon_file: item.icon_file || null,
    icon_color: item.icon_color || '',
    badge_text: item.badge_text || '',
    badge_color: item.badge_color || '#ff5b70',
    badge_text_color: item.badge_text_color || '#ffffff',
    text_effect: item.text_effect || 'default',
    text_color: item.text_color || '',
    text_gradient_color: item.text_gradient_color || '#8b5cf6',
    badge_effect: item.badge_effect || 'solid',
    badge_gradient_color: item.badge_gradient_color || '#ff9f43',
    target_type: item.target_type || 'none',
    target_category_id: item.target_category_id || null,
    target_resource_id: item.target_resource_id || null,
    target_url: item.target_url || '',
    open_target: item.open_target || '_self',
    permission: item.permission || '',
    status: Number(item.status ?? 1),
    sort: Number(item.sort || 0),
  }
}

export function targetLabel(item) {
  if (!item) return ''
  if (item.target_type === 'category' && item.target_category) {
    return `分类 · ${item.target_category.name}`
  }
  if ((item.target_type === 'resource' || item.target_type === 'article') && item.target_resource) {
    return `资源 · ${item.target_resource.title}`
  }
  if (item.target_type === 'url') return item.target_url || '自定义链接'
  if (item.target_type === 'home') return '首页'
  if (item.target_type === 'none') return '无跳转'
  return item.target_type || ''
}

/** 树扁平化为 reorder payload */
export function flattenTreeForReorder(nodes, parentId = null, acc = []) {
  ;(nodes || []).forEach((node, index) => {
    acc.push({
      id: node.id,
      parent_id: parentId,
      sort: index,
    })
    if (Array.isArray(node.children) && node.children.length) {
      flattenTreeForReorder(node.children, node.id, acc)
    }
  })
  return acc
}
