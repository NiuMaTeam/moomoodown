const LIST_TEMPLATE_ALIASES = Object.freeze({
  marketplace: 'marketplace',
  resource_card: 'marketplace',
  gallery: 'gallery',
  gallery_grid: 'gallery',
  serial: 'serial',
  serial_list: 'serial',
  media: 'media',
  article: 'media',
  article_list: 'media',
  forum: 'forum',
  forum_list: 'forum',
  text: 'text',
  text_list: 'text'
})

const DETAIL_TEMPLATE_ALIASES = Object.freeze({
  marketplace: 'marketplace',
  gallery: 'gallery',
  serial: 'serial',
  article: 'article',
  forum: 'article'
})

const SERIAL_STATUS_LABELS = Object.freeze({
  ongoing: '连载中',
  serializing: '连载中',
  completed: '已完结',
  finished: '已完结',
  paused: '暂停',
  hiatus: '暂停'
})

const ACCESS_TYPE_BADGE = Object.freeze({
  free: '免费',
  member: '会员',
  paid: '付费',
  password: '密令'
})

const FEATURE_COLORS = ['#4d7ff0', '#17b3a4', '#3d83ed', '#e5a900', '#8b5cf6', '#ef5a48']

export function normalizeListTemplate(value, contentType = '') {
  const raw = String(value || contentType || 'marketplace').toLowerCase()
  return LIST_TEMPLATE_ALIASES[raw] || 'marketplace'
}

export function normalizeDetailTemplate(value, contentType = '') {
  const raw = String(value || contentType || 'marketplace').toLowerCase()
  return DETAIL_TEMPLATE_ALIASES[raw] || 'marketplace'
}

export function resolveCoverRatio(categoryOrResource = {}) {
  const reader = String(categoryOrResource.reader_mode || '').toLowerCase()
  const contentType = String(categoryOrResource.content_type || '').toLowerCase()
  if (reader === 'video' || contentType === 'anime') return '16 / 10'
  if (reader === 'comic' || contentType === 'comic') return '3 / 4'
  if (contentType === 'serial' || reader === 'novel') return '2 / 3'
  if (contentType === 'gallery') return '3 / 4'
  return ''
}

export function formatRelativeTime(value) {
  if (!value) return ''
  const date = new Date(String(value).replace(/-/g, '/'))
  if (Number.isNaN(date.getTime())) return String(value)
  const diff = Date.now() - date.getTime()
  if (diff < 60_000) return '刚刚'
  if (diff < 3_600_000) return `${Math.floor(diff / 60_000)} 分钟前`
  if (diff < 86_400_000) return `${Math.floor(diff / 3_600_000)} 小时前`
  if (diff < 864_000_000) return `${Math.floor(diff / 86_400_000)} 天前`
  return date.toLocaleDateString('zh-CN')
}

export function resourceDetailPath(resource, fallbackCategorySlug = 'r') {
  const id = resource?.id
  if (!id) return '/'
  const slug = resource?.category?.slug || fallbackCategorySlug || 'r'
  return `/resource/${slug}/${id}`
}

export function mapResourceCard(resource, options = {}) {
  if (!resource) return null
  const categorySlug = resource.category?.slug || options.categorySlug || 'r'
  const accessType = String(resource.access_type || '')
  const tagItems = (Array.isArray(resource.tags) ? resource.tags : [])
    .filter(tag => tag && tag.name && tag.slug)
    .map(tag => ({ id: tag.id, name: tag.name, slug: tag.slug, color: tag.color || '' }))
  const badge = resource.is_top
    ? '置顶'
    : resource.is_featured
    ? '推荐'
    : (ACCESS_TYPE_BADGE[accessType] || options.badge || '')

  return {
    id: resource.id,
    slug: String(resource.id),
    title: resource.title || '',
    image: resource.cover_url || resource.cover?.url || '',
    attachments: (Array.isArray(resource.attachments) ? resource.attachments : [])
      .map(image => image?.url || '')
      .filter(Boolean)
      .slice(0, 6),
    description: resource.summary || resource.subtitle || '',
    author: resource.publisher?.name || resource.author_name || resource.serial?.author || '',
    authorAvatar: resource.publisher?.avatar_url || '',
    publisher: resource.publisher || null,
    category: resource.category?.name || '',
    tags: (tagItems.length ? tagItems.map(tag => tag.name) : [
      resource.category?.name, resource.platform, resource.language, ACCESS_TYPE_BADGE[accessType]
    ].filter(Boolean)).slice(0, 4),
    tagItems: tagItems.slice(0, 4),
    badge,
    views: Number(resource.view_count ?? 0),
    comments: Number(resource.comment_count ?? 0),
    likes: Number(resource.like_count ?? 0),
    sales: Number(resource.purchase_count ?? resource.download_count ?? 0),
    updatedAt: formatRelativeTime(resource.published_at),
    isNew: resource.published_at
      ? Date.now() - new Date(String(resource.published_at).replace(/-/g, '/')).getTime() < 3 * 86_400_000
      : false,
    price: Number(resource.price || 0),
    pointsPrice: Number(resource.points_price || 0),
    access_type: accessType,
    categorySlug,
    detailTo: resourceDetailPath(resource, categorySlug)
  }
}

export function mapSerialListItem(resource) {
  const card = mapResourceCard(resource)
  if (!card) return null
  const serial = resource.serial || {}
  const statusRaw = String(serial.serial_status || '')
  return {
    ...card,
    author: serial.author || resource.author_name || '未知',
    genre: resource.category?.name || '连载',
    status: SERIAL_STATUS_LABELS[statusRaw] || statusRaw || '连载中',
    progress: serial.latest_chapter_title
      || (serial.total_chapters ? `共 ${serial.total_chapters} 章` : '连载中'),
    updatedAt: formatRelativeTime(serial.latest_updated_at || resource.published_at)
  }
}

export function mapResourceDetailItem(detail, chapters = []) {
  if (!detail) return null
  const serial = detail.serial || null
  const statusRaw = String(serial?.serial_status || '')
  const explicitGallery = (detail.gallery || []).map(item => item.url).filter(Boolean)
  const contentHtml = String(detail.content?.content || '')
  const contentImages = [...contentHtml.matchAll(/<img\b[^>]*\bsrc=["']([^"']+)["'][^>]*>/gi)]
    .map(match => String(match[1] || '').replace(/&amp;/gi, '&').trim())
    .filter(Boolean)
  // 图片详情优先使用发布时上传的预览图；历史资源没有预览图时，回退正文图片。
  const gallery = [...new Set(explicitGallery.length ? explicitGallery : contentImages)]
  const tagItems = (Array.isArray(detail.tags) ? detail.tags : [])
    .filter(tag => tag && tag.name && tag.slug)
    .map(tag => ({ id: tag.id, name: tag.name, slug: tag.slug, color: tag.color || '' }))
  const bodySummary = String(detail.content?.content || '')
    .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ' ')
    .replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, ' ')
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/\s+/g, ' ')
    .trim()
  return {
    id: detail.id,
    title: detail.title || '',
    image: detail.cover_url || detail.cover?.url || '',
    description: detail.summary || detail.subtitle || bodySummary.slice(0, 180),
    tags: [
      ...(tagItems.length ? tagItems.map(tag => tag.name) : [detail.category?.name, detail.platform, detail.language, detail.version_name])
    ].filter(Boolean),
    tagItems,
    genre: detail.category?.name || '',
    author: serial?.author || detail.author_name || '',
    status: SERIAL_STATUS_LABELS[statusRaw] || statusRaw || (detail.access_type === 'free' ? '免费下载' : '持续更新'),
    progress: serial?.latest_chapter_title
      || (serial?.total_chapters ? `共 ${serial.total_chapters} 章` : ''),
    updatedAt: formatRelativeTime(serial?.latest_updated_at || detail.published_at),
    views: Number(detail.view_count || 0),
    likes: Number(detail.like_count || 0),
    favorites: Number(detail.favorite_count || 0),
    shares: Number(detail.share_count || 0),
    liked: Boolean(detail.liked),
    favorited: Boolean(detail.favorited),
    sales: Number(detail.download_count || 0) || detail.download_links_count || 0,
    comments: Number(detail.comment_count || 0),
    allow_comment: Number(detail.allow_comment ?? 1),
    price: Number(detail.price || 0),
    points_price: Number(detail.points_price || 0),
    access_type: detail.access_type,
    allow_download: detail.allow_download,
    download_links: detail.download_links || [],
    download_links_count: detail.download_links_count || 0,
    content: detail.content || {},
    gallery,
    images: gallery,
    attachments: gallery,
    fileTree: Array.isArray(detail.file_tree?.tree) ? detail.file_tree.tree : [],
    fileTreeFileCount: Number(detail.file_tree?.file_count || 0),
    fileTreeDirCount: Number(detail.file_tree?.dir_count || 0),
    chapters: Array.isArray(chapters) ? chapters : [],
    serial,
    publisher: detail.publisher || null,
    coverRatio: resolveCoverRatio(detail),
    raw: detail
  }
}

const FRONTEND_KEY_TO_WIDGET_TYPE = Object.freeze({
  summary: 'resource-info',
  screenshots: 'media-gallery',
  fileTree: 'file-tree',
  serialDirectory: 'chapter-list',
  pricing: 'pricing',
  comments: 'comments',
  seller: 'publisher',
  actions: 'interaction',
  rankedList: 'ranking',
  related: 'related',
  toc: 'toc',
  share: 'share',
  purchase: 'purchase',
  intro: 'intro',
  install: 'install'
})

function resolveWidgetType(raw) {
  const value = String(raw || '').trim()
  if (!value) return ''
  return FRONTEND_KEY_TO_WIDGET_TYPE[value] || value
}

function normalizeWidgetList(list) {
  if (!Array.isArray(list) || !list.length) return []
  return list
    .map((item, index) => {
      if (!item) return null
      if (typeof item === 'string') {
        const type = resolveWidgetType(item)
        return type ? { id: `${type}-${index}`, type, title: '', visible: true } : null
      }
      const type = resolveWidgetType(item.type || item.frontendKey || item.frontend_key)
      if (!type) return null
      return {
        id: item.id || `${type}-${index}`,
        type,
        title: item.title || '',
        visible: item.visible !== false,
        limit: Number(item.limit || 6),
        titleStyle: item.titleStyle || item.title_style || 'default',
        frontendKey: item.frontendKey || item.frontend_key || ''
      }
    })
    .filter(Boolean)
}

export function mapCategoryView(apiCategory) {
  if (!apiCategory) return null
  const listTemplate = normalizeListTemplate(apiCategory.list_template, apiCategory.content_type)
  const detailTemplate = normalizeDetailTemplate(apiCategory.detail_template, apiCategory.content_type)
  const pageSize = Math.max(1, Number(apiCategory.page_size || 20))
  const loadMode = apiCategory.load_mode || 'pagination'
  const coverRatio = resolveCoverRatio(apiCategory)

  const mainWidgets = normalizeWidgetList(
    apiCategory.main_widgets || apiCategory.mainWidgets
  )
  const sidebarWidgets = normalizeWidgetList(
    apiCategory.sidebar_widgets || apiCategory.sidebarWidgets
  )
  const sections = ['summary']
  if (!mainWidgets.length || mainWidgets.some(item => item.visible !== false && item.type === 'comments')) sections.push('comments')
  if (!sidebarWidgets.length || sidebarWidgets.some(item => item.visible !== false && item.type === 'related')) sections.push('related')

  const defaultMainModules = detailTemplate === 'serial'
    ? ['pricing', 'serialDirectory']
    : ['screenshots', 'fileTree', 'intro', 'install']
  const defaultSidebar = detailTemplate === 'serial'
    ? ['toc', 'actions', 'related']
    : ['toc', 'actions', 'purchase', 'seller', 'related']

  return {
    id: apiCategory.id,
    title: apiCategory.name || '',
    slug: apiCategory.slug || '',
    description: apiCategory.description || '',
    content_type: apiCategory.content_type || '',
    theme_color: apiCategory.theme_color || '',
    resource_count: Number(apiCategory.resource_count || 0),
    coverRatio,
    listConfig: {
      template: listTemplate,
      loadMode,
      pageSize,
      search: apiCategory.search_config || null
    },
    detailConfig: {
      template: detailTemplate,
      contentMode: apiCategory.content_mode || (detailTemplate === 'serial' ? 'chapters' : ''),
      readerMode: apiCategory.reader_mode || null,
      sections,
      // 有后台装修时优先用 widgets；否则回退旧 mainModules/sidebar
      mainWidgets,
      sidebarWidgets,
      mainModules: mainWidgets.length
        ? [...new Set(mainWidgets
          .filter(item => item.visible !== false && !['resource-info', 'comments'].includes(item.type))
          .map(item => item.frontendKey || item.type))]
        : defaultMainModules,
      sidebar: sidebarWidgets.length
        ? sidebarWidgets
          .filter(item => item.visible !== false)
          .map(item => item.frontendKey || item.type)
        : defaultSidebar
    },
    raw: apiCategory
  }
}

export function resolveLinkTarget(item) {
  if (!item) return null
  const type = String(item.target_type || '')
  const openTarget = item.open_target || '_self'
  if (type === 'home') return { to: '/', external: false, openTarget }
  if (type === 'category' && item.target_category?.slug) {
    return { to: `/category/${item.target_category.slug}`, external: false, openTarget }
  }
  if ((type === 'resource' || type === 'article') && item.target_resource?.id) {
    return { to: `/resource/r/${item.target_resource.id}`, external: false, openTarget }
  }
  if ((type === 'url' || type === 'external_url' || type === 'custom') && item.target_url) {
    const url = String(item.target_url)
    const external = item.open_target === '_blank' || /^https?:\/\//i.test(url)
    return { to: url, external, openTarget: item.open_target || '_self' }
  }
  // 兜底：有 target_url 也能跳
  if (item.target_url) {
    const url = String(item.target_url)
    const external = item.open_target === '_blank' || /^https?:\/\//i.test(url)
    return { to: url, external, openTarget: item.open_target || '_self' }
  }
  return null
}

export function mapBannerSlide(banner) {
  if (!banner) return null
  const image = banner.image?.url || banner.mobile_image?.url || ''
  if (!image) return null
  const target = resolveLinkTarget(banner)
  return {
    id: banner.id,
    title: banner.title || '',
    image,
    to: target?.to || '/',
    external: Boolean(target?.external),
    openTarget: target?.openTarget || '_self'
  }
}

/** 首页四宫格等入口卡片：来自 /home sections（非分类树） */
export function mapFeatureSection(section, index = 0) {
  if (!section) return null
  const config = section.config && typeof section.config === 'object' ? section.config : {}
  const slug = section.category?.slug || config.category_slug || ''
  const to = section.more_link
    || (slug ? `/category/${slug}` : '')
    || ''

  return {
    id: section.id,
    title: section.title || '',
    subtitle: section.subtitle || '',
    to,
    clickable: Boolean(to),
    color: config.color || section.category?.theme_color || FEATURE_COLORS[index % FEATURE_COLORS.length],
    layout: config.layout || '',
    code: section.code || ''
  }
}

export function isFeatureCardSection(section) {
  const layout = String(section?.config?.layout || '').toLowerCase()
  const source = String(section?.config?.source || '').toLowerCase()
  return layout === 'feature_card'
    || source.includes('homefeaturegrid')
    || source.includes('feature_grid')
}

export function isResourceListSection(section) {
  if (!section || isFeatureCardSection(section)) return false
  const type = String(section.section_type || '')
  const source = String(section.data_source || '')
  return type === 'resources'
    || ['latest', 'popular', 'sales', 'category', 'manual'].includes(source)
    || (section.items || []).some(item => item.item_type === 'resource' && item.resource)
}

export function mapFeatureCategory(category, index = 0) {
  if (!category) return null
  return {
    id: category.id,
    title: category.name || category.title || '',
    subtitle: category.description || '精选资源等你发现',
    to: `/category/${category.slug}`,
    color: category.theme_color || FEATURE_COLORS[index % FEATURE_COLORS.length]
  }
}

export function flattenCategoryTree(nodes, acc = []) {
  for (const node of nodes || []) {
    acc.push(node)
    if (node.children?.length) flattenCategoryTree(node.children, acc)
  }
  return acc
}

export function mapCommentView(comment) {
  if (!comment) return null
  const user = comment.user || {}
  return {
    id: comment.id,
    userId: Number(user.id || comment.user_id || 0),
    author: user.nickname || user.username || '用户',
    avatar: user.avatar_url || '',
    level: Number(user.level || 1),
    levelName: user.level_name || '',
    levelIcon: user.level_icon_url || '',
    levelColor: user.level_color || '#94a3b8',
    vip: user.membership_name || '',
    vipIcon: user.membership_icon_url || '',
    vipColor: user.membership_color || '#f59e0b',
    is_verified: Boolean(user.is_verified),
    verification_label: user.verification_label || '',
    verification_icon_url: user.verification_icon_url || '',
    content: comment.content || '',
    createdAt: formatRelativeTime(comment.created_at) || comment.created_at || '',
    likes: Number(comment.like_count || 0),
    liked: Boolean(comment.liked),
    status: Number(comment.status ?? 1),
    pending: Number(comment.status) === 0 || Boolean(comment.pending),
    replyTo: comment.reply_to_user?.nickname || comment.reply_to_user?.username || '',
    mentions: Array.isArray(comment.mentions)
      ? comment.mentions.map(item => ({ id: Number(item.id || 0), name: String(item.name || '') })).filter(item => item.name)
      : [],
    replies: Array.isArray(comment.replies)
      ? comment.replies.map(mapCommentView).filter(Boolean)
      : []
  }
}
