/** 与前台 moodown/config/resource-templates.js 对齐 */

export const listTemplates = [
  { value: 'marketplace', title: '商城卡片', description: '适合游戏、应用与源码，一行多列展示封面和价格', icon: 'mdi-view-grid-outline', preview: 'grid' },
  { value: 'gallery', title: '图片瀑布流', description: '突出图片比例，适合壁纸、摄影和素材图库', icon: 'mdi-view-dashboard-variant-outline', preview: 'masonry' },
  { value: 'serial', title: '连载图文', description: '封面 + 进度，适合小说、漫画与动漫', icon: 'mdi-book-open-page-variant-outline', preview: 'media' },
  { value: 'media', title: '图文列表', description: '左侧封面、右侧摘要，适合教程与资讯', icon: 'mdi-view-list-outline', preview: 'media' },
  { value: 'forum', title: '论坛帖子', description: '标题、摘要与附件预览，适合社区讨论', icon: 'mdi-forum-outline', preview: 'text' },
  { value: 'text', title: '纯文字列表', description: '高信息密度，适合公告、规则和帮助', icon: 'mdi-format-list-text', preview: 'text' },
]

export const detailTemplates = [
  { value: 'marketplace', title: '购买下载详情', description: '封面、介绍、价格、资源包与相关推荐', icon: 'mdi-cart-outline', preview: 'standard' },
  { value: 'serial', title: '章节/剧集详情', description: '作品信息、目录、付费阅读与进度', icon: 'mdi-book-open-page-variant-outline', preview: 'reader' },
  { value: 'gallery', title: '图片预览详情', description: '多图预览、分辨率信息和原图下载', icon: 'mdi-image-multiple-outline', preview: 'gallery' },
  { value: 'article', title: '文章内容详情', description: '长文正文、目录与互动内容', icon: 'mdi-file-document-outline', preview: 'standard' },
]

export const readerTemplates = [
  { value: 'novel', title: '文字阅读器', description: '小说章节正文阅读', icon: 'mdi-book-alphabet', preview: 'reader' },
  { value: 'comic', title: '漫画阅读器', description: '长图分页阅读', icon: 'mdi-image-multiple-outline', preview: 'gallery' },
  { value: 'video', title: '视频播放器', description: '剧集视频播放与选集', icon: 'mdi-play-circle-outline', preview: 'media' },
]

export const contentModes = [
  { title: '章节列表', value: 'chapters' },
  { title: '剧集网格', value: 'episodes' },
]

export const loadModes = [
  { title: '分页加载', value: 'pagination' },
  { title: '无限滚动', value: 'infinite' },
  { title: '点击加载更多', value: 'load-more' },
]

/** 列表模板 → 推荐详情（首选） */
export const LIST_DETAIL_RECOMMEND = Object.freeze({
  marketplace: 'marketplace',
  gallery: 'gallery',
  serial: 'serial',
  media: 'article',
  forum: 'article',
  text: 'article',
})

/** 列表模板 → 可选详情（含推荐，用于角标） */
export const LIST_DETAIL_OPTIONS = Object.freeze({
  marketplace: ['marketplace'],
  gallery: ['gallery'],
  serial: ['serial'],
  media: ['article', 'marketplace'],
  forum: ['article'],
  text: ['article'],
})

/** 内容类型 → 默认整套模板 */
export const CONTENT_TYPE_DEFAULTS = Object.freeze({
  marketplace: { listTemplate: 'marketplace', detailTemplate: 'marketplace', readerMode: '', contentMode: '', loadMode: 'pagination', pageSize: 20 },
  gallery: { listTemplate: 'gallery', detailTemplate: 'gallery', readerMode: '', contentMode: '', loadMode: 'infinite', pageSize: 24 },
  serial: { listTemplate: 'serial', detailTemplate: 'serial', readerMode: 'novel', contentMode: 'chapters', loadMode: 'pagination', pageSize: 15 },
  article: { listTemplate: 'media', detailTemplate: 'article', readerMode: '', contentMode: '', loadMode: 'load-more', pageSize: 15 },
  forum: { listTemplate: 'forum', detailTemplate: 'article', readerMode: '', contentMode: '', loadMode: 'pagination', pageSize: 20 },
})

/** 旧 Admin key → 前台 key（读配置时兼容） */
const LEGACY_LIST = {
  'resource-card': 'marketplace',
  'cover-list': 'media',
  masonry: 'gallery',
  'text-forum': 'forum',
}

const LEGACY_DETAIL = {
  standard: 'marketplace',
  source: 'marketplace',
  reader: 'serial',
  gallery: 'gallery',
  forum: 'article',
}

export function normalizeListTemplate(code) {
  const key = String(code || '').trim()
  return LEGACY_LIST[key] || key || 'marketplace'
}

export function normalizeDetailTemplate(code) {
  const key = String(code || '').trim()
  return LEGACY_DETAIL[key] || key || 'marketplace'
}

export function defaultReaderMode(detailTemplate, contentType) {
  if (detailTemplate !== 'serial' && contentType !== 'serial') return ''
  return 'novel'
}

export function defaultContentMode(readerMode) {
  return readerMode === 'video' ? 'episodes' : 'chapters'
}

export function recommendDetailForList(listTemplate) {
  const key = normalizeListTemplate(listTemplate)
  return LIST_DETAIL_RECOMMEND[key] || 'marketplace'
}

export function recommendedDetailsForList(listTemplate) {
  const key = normalizeListTemplate(listTemplate)
  return LIST_DETAIL_OPTIONS[key] || [recommendDetailForList(key)]
}

export function defaultsForContentType(contentType) {
  return { ...(CONTENT_TYPE_DEFAULTS[contentType] || CONTENT_TYPE_DEFAULTS.marketplace) }
}

export function detailTemplateTitle(code) {
  const item = detailTemplates.find((t) => t.value === normalizeDetailTemplate(code))
  return item?.title || code
}
