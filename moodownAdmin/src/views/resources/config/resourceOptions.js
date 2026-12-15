import {
  normalizeDetailTemplate,
  normalizeListTemplate,
} from '../../categories/config/categoryTemplates'

export const ACCESS_TYPES = [
  { title: '免费', value: 'free' },
  { title: '付费购买', value: 'paid' },
  { title: '会员专属', value: 'member' },
  { title: '密码访问', value: 'password' },
]

export const DOWNLOAD_PROVIDERS = [
  { title: '百度网盘', value: 'baidu' },
  { title: '夸克网盘', value: 'quark' },
  { title: '阿里云盘', value: 'aliyun' },
  { title: '蓝奏云', value: 'lanzou' },
  { title: 'OneDrive', value: 'onedrive' },
  { title: '自定义', value: 'custom' },
]

export function createEmptyDownloadLink(seed = null) {
  const base = {
    provider: 'baidu',
    name: '',
    url: '',
    access_code: '',
    decompression_password: '',
    sort: 0,
    status: 1,
    expired_at: '',
  }
  if (!seed || typeof seed !== 'object') return { ...base }
  return {
    ...base,
    ...seed,
    provider: seed.provider || base.provider,
    name: seed.name || '',
    url: seed.url || '',
    access_code: seed.access_code || seed.accessCode || '',
    decompression_password: seed.decompression_password || seed.decompressionPassword || '',
    sort: Number(seed.sort) || 0,
    status: seed.status === 0 ? 0 : 1,
    expired_at: seed.expired_at || seed.expiredAt || '',
  }
}

export const SERIAL_STATUS = [
  { title: '连载中', value: 'ongoing' },
  { title: '已完结', value: 'completed' },
  { title: '暂停', value: 'paused' },
]

/** 0 草稿 / 1 待审核 / 2 已发布 / 3 已拒绝 / 4 已下架 */
export const RESOURCE_STATUS_META = {
  0: { title: '草稿', color: 'default' },
  1: { title: '待审核', color: 'warning' },
  2: { title: '已发布', color: 'success' },
  3: { title: '已拒绝', color: 'error' },
  4: { title: '已下架', color: 'secondary' },
}

export const RESOURCE_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '草稿', value: '0' },
  { title: '待审核', value: '1' },
  { title: '已发布', value: '2' },
  { title: '已拒绝', value: '3' },
  { title: '已下架', value: '4' },
]

export const RESOURCE_CONTENT_TYPE_FILTERS = [
  { title: '全部类型', value: 'all' },
  { title: '商城资源', value: 'marketplace' },
  { title: '图片图集', value: 'gallery' },
  { title: '连载作品', value: 'serial' },
  { title: '文章内容', value: 'article' },
  { title: '社区帖子', value: 'forum' },
]

export const RESOURCE_SOURCE_FILTERS = [
  { title: '全部来源', value: 'all' },
  { title: '后台发布', value: 'admin' },
  { title: '用户投稿', value: 'user' },
]

export function contentTypeLabel(type) {
  return PUBLISH_PROFILES[type]?.label || type || '—'
}

export function resolveResourceSource(item) {
  if (!item || typeof item !== 'object') return 'admin'
  if (item.source === 'user' || item.source === 'admin') return item.source
  if (Number(item.user_id) > 0) return 'user'
  return 'admin'
}

export function sourceLabel(source) {
  return source === 'user' ? '用户投稿' : '后台发布'
}

export const PUBLISH_PROFILES = {
  marketplace: {
    key: 'marketplace',
    label: '商城资源',
    hint: '网盘下载链、价格与安装说明',
    icon: 'mdi-cart-outline',
    fields: {
      coverRequired: true,
      subtitle: true,
      banner: true,
      gallery: true,
      package: true,
      downloadLinks: true,
      downloadLinksRequired: true,
      installation: true,
      runtime: true,
      version: true,
      notices: true,
    },
  },
  gallery: {
    key: 'gallery',
    label: '图片图集',
    hint: '多图预览与可选下载链',
    icon: 'mdi-image-multiple-outline',
    fields: {
      coverRequired: true,
      gallery: true,
      package: false,
      downloadLinks: true,
      downloadLinksRequired: false,
    },
  },
  serial: {
    key: 'serial',
    label: '连载作品',
    hint: '小说整本 txt 按章标题拆分；漫画按 pdf 等',
    icon: 'mdi-book-open-page-variant-outline',
    fields: {
      coverRequired: true,
      serial: true,
      gallery: false,
      package: true,
      packageRequired: false,
      downloadLinks: true,
      downloadLinksRequired: false,
    },
  },
  article: {
    key: 'article',
    label: '文章内容',
    hint: '封面与长文正文',
    icon: 'mdi-file-document-outline',
    fields: {
      coverRequired: false,
      subtitle: true,
      banner: false,
      gallery: false,
      package: false,
      downloadLinks: false,
    },
  },
  forum: {
    key: 'forum',
    label: '社区帖子',
    hint: '标题、正文与附件图',
    icon: 'mdi-forum-outline',
    fields: {
      coverRequired: false,
      gallery: true,
      package: false,
      downloadLinks: false,
      author: true,
    },
  },
}

export function resolvePublishProfile(category) {
  const detail = normalizeDetailTemplate(
    category?.detail_template || category?.detailTemplate || category?.content_type || 'marketplace',
  )
  const profile = PUBLISH_PROFILES[detail] || PUBLISH_PROFILES.marketplace
  const readerMode = category?.reader_mode || category?.readerMode || ''
  const contentMode = category?.content_mode || category?.contentMode || ''
  return {
    ...profile,
    detailTemplate: detail,
    listTemplate: normalizeListTemplate(category?.list_template || category?.listTemplate || ''),
    readerMode: detail === 'serial' ? (readerMode || 'novel') : '',
    contentMode: detail === 'serial'
      ? (contentMode || (readerMode === 'video' ? 'episodes' : 'chapters'))
      : '',
    contentType: category?.content_type || category?.contentType || detail,
  }
}

export function readerModeToSerialType(readerMode) {
  return matchSerialType(readerMode)
}

function matchSerialType(readerMode) {
  if (readerMode === 'comic') return 'comic'
  if (readerMode === 'video') return 'anime'
  return 'novel'
}

export function serialTypeLabel(serialType) {
  return ({ novel: '小说', comic: '漫画', anime: '动漫' })[serialType] || '连载'
}

export function slugify(text) {
  return String(text || '')
    .trim()
    .toLowerCase()
    .replace(/\s+/g, '-')
    .replace(/[^a-z0-9\u4e00-\u9fa5-]/g, '')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
    .slice(0, 80)
}

export function createEmptyResourceForm() {
  return {
    title: '',
    subtitle: '',
    slug: '',
    summary: '',
    tagNames: [],
    contentType: '',
    detailTemplate: '',
    listTemplate: '',
    readerMode: '',
    contentMode: '',
    primaryCategoryId: null,
    cover: null,
    banner: null,
    gallery: [],
    packageFile: null,
    downloadLinks: [],
    content: '',
    hiddenContent: '',
    hiddenContentEnabled: false,
    hiddenContentAccess: 'purchase',
    installation: '',
    usageInstructions: '',
    systemRequirements: '',
    changelog: '',
    purchaseNotice: '',
    downloadNotice: '',
    accessType: 'free',
    price: 0,
    pointsPrice: 0,
    downloadPricingEnabled: false,
    vipPointsEnabled: false,
    vipCashAllowed: false,
    accessPassword: '',
    allowComment: true,
    allowDownload: true,
    allowPreview: true,
    isFeatured: false,
    isTop: false,
    isOriginal: false,
    authorName: '',
    versionName: '',
    language: '',
    platform: '',
    runtimeEnvironment: '',
    sort: 0,
    seoTitle: '',
    seoKeywords: '',
    seoDescription: '',
    publishAction: 0,
    // serial
    serialStatus: 'ongoing',
    serialArtist: '',
    serialDirector: '',
    serialStudio: '',
    serialRegion: '',
    serialAgeRating: '',
    serialReleaseYear: null,
  }
}

export function applyCategoryToForm(form, category, profile) {
  form.primaryCategoryId = category.id
  form.contentType = profile.contentType
  form.detailTemplate = profile.detailTemplate
  form.listTemplate = profile.listTemplate
  form.readerMode = profile.readerMode
  form.contentMode = profile.contentMode
}

function asFileObject(value) {
  if (!value || typeof value !== 'object') return null
  const id = Number(value.id || value.file_id || 0)
  if (!id) return null
  return { ...value, id }
}

function asFileList(value) {
  if (!Array.isArray(value)) return []
  return value.map(asFileObject).filter(Boolean)
}

function boolFlag(value, fallback = false) {
  if (value === undefined || value === null) return fallback
  return Number(value) === 1 || value === true
}

/**
 * 用详情接口数据回填发布表单（文件字段保持 {id, url, ...}）
 * @returns {{ categoryHint: object|null, status: number }}
 */
export function hydrateResourceForm(form, detail) {
  const empty = createEmptyResourceForm()
  Object.assign(form, empty)
  if (!detail || typeof detail !== 'object') {
    return { categoryHint: null, status: 0 }
  }

  const content = detail.content && typeof detail.content === 'object' ? detail.content : {}
  const serial = detail.serial && typeof detail.serial === 'object' ? detail.serial : {}
  const extra = detail.extra_data && typeof detail.extra_data === 'object' ? detail.extra_data : {}
  const detailTemplate = normalizeDetailTemplate(
    detail.detail_template || extra.detail_template || detail.content_type || 'marketplace',
  )

  form.title = detail.title || ''
  form.subtitle = detail.subtitle || ''
  form.slug = detail.slug || ''
  form.summary = detail.summary || ''
  form.tagNames = Array.isArray(detail.tags) ? detail.tags.map(tag => tag.name).filter(Boolean) : []
  form.contentType = detail.content_type || detailTemplate
  form.detailTemplate = detailTemplate
  form.listTemplate = detail.list_template || ''
  form.readerMode = detail.reader_mode || extra.reader_mode || ''
  form.contentMode = detail.content_mode || extra.content_mode || ''
  form.primaryCategoryId = detail.primary_category_id || detail.primaryCategory?.id || null
  form.cover = asFileObject(detail.cover || detail.cover_file)
  form.banner = asFileObject(detail.banner || detail.banner_file)
  form.gallery = asFileList(detail.gallery || detail.gallery_files)
  form.packageFile = asFileObject(detail.package || detail.package_file || detail.packageFile)
  form.downloadLinks = Array.isArray(detail.download_links)
    ? detail.download_links.map((item) => createEmptyDownloadLink(item))
    : []
  const contentBlocks = Array.isArray(content.content_blocks) ? content.content_blocks : []
  const publicBlock = contentBlocks.find(item => item?.type === 'public')
  const hiddenBlock = contentBlocks.find(item => item?.type === 'hidden')
  form.content = publicBlock?.content || content.content || detail.body || ''
  form.hiddenContent = hiddenBlock?.content || ''
  form.hiddenContentEnabled = Boolean(hiddenBlock)
  form.hiddenContentAccess = hiddenBlock?.access_type === 'member' ? 'member' : 'purchase'
  form.installation = content.installation || ''
  form.usageInstructions = content.usage_instructions || ''
  form.systemRequirements = content.system_requirements || ''
  form.changelog = content.changelog || ''
  form.purchaseNotice = content.purchase_notice || ''
  form.downloadNotice = content.download_notice || ''
  form.accessType = detail.access_type || 'free'
  form.price = Number(detail.price) || 0
  form.pointsPrice = Number(detail.points_price) || 0
  const downloadPolicy = extra.download_policy && typeof extra.download_policy === 'object'
    ? extra.download_policy
    : {}
  form.downloadPricingEnabled = Boolean(downloadPolicy.enabled)
  form.vipPointsEnabled = Boolean(downloadPolicy.vip_points_enabled)
  form.vipCashAllowed = Boolean(downloadPolicy.vip_cash_allowed)
  form.accessPassword = detail.access_password
    || extra.access_password
    || ''
  form.allowComment = boolFlag(detail.allow_comment, true)
  form.allowDownload = boolFlag(detail.allow_download, true)
  form.allowPreview = boolFlag(detail.allow_preview, true)
  form.isFeatured = boolFlag(detail.is_featured, false)
  form.isTop = boolFlag(detail.is_top, false)
  form.isOriginal = boolFlag(detail.is_original, false)
  form.authorName = detail.author_name || serial.author || ''
  form.versionName = detail.version_name || ''
  form.language = detail.language || serial.language || ''
  form.platform = detail.platform || ''
  form.runtimeEnvironment = detail.runtime_environment || ''
  form.sort = Number(detail.sort) || 0
  form.seoTitle = detail.seo_title || ''
  form.seoKeywords = detail.seo_keywords || ''
  form.seoDescription = detail.seo_description || ''
  form.publishAction = Number(detail.status) || 0
  form.serialStatus = serial.serial_status || 'ongoing'
  form.serialArtist = serial.artist || ''
  form.serialDirector = serial.director || ''
  form.serialStudio = serial.studio || ''
  form.serialRegion = serial.region || ''
  form.serialAgeRating = serial.age_rating || ''
  form.serialReleaseYear = serial.release_year ? Number(serial.release_year) : null

  const category = detail.primary_category || detail.primaryCategory || detail.category || null
  const categoryHint = category
    ? {
        id: category.id || form.primaryCategoryId,
        name: category.name || detail.category_name || '分类',
        slug: category.slug || '',
        content_type: category.content_type || form.contentType,
        list_template: category.list_template || form.listTemplate,
        detail_template: category.detail_template || form.detailTemplate,
        reader_mode: category.reader_mode || form.readerMode,
        content_mode: category.content_mode || form.contentMode,
        status: category.status ?? 1,
      }
    : (form.primaryCategoryId
        ? {
            id: form.primaryCategoryId,
            name: detail.category_name || `分类 #${form.primaryCategoryId}`,
            content_type: form.contentType,
            list_template: form.listTemplate,
            detail_template: form.detailTemplate,
            reader_mode: form.readerMode,
            content_mode: form.contentMode,
            status: 1,
          }
        : null)

  return {
    categoryHint,
    status: Number(detail.status) || 0,
  }
}

/** 组装后端 payload */
export function toResourcePayload(form, profile) {
  const detail = profile?.detailTemplate || form.detailTemplate || form.contentType
  const payload = {
    title: form.title.trim(),
    subtitle: form.subtitle.trim(),
    slug: form.slug.trim() || undefined,
    summary: form.summary.trim(),
    tag_names: (form.tagNames || []).map(name => String(name).trim()).filter(Boolean),
    content_type: form.contentType || detail,
    detail_template: detail,
    primary_category_id: form.primaryCategoryId,
    cover_file_id: form.cover?.id || null,
    banner_file_id: form.banner?.id || null,
    gallery_file_ids: (form.gallery || []).map((f) => f.id).filter(Boolean),
    // 商城压缩包同时用于目录解析，连载源文件用于发布后的拆章队列。
    // 下载仍使用 download_links 中生成的百度分享链接。
    package_file_id: profile?.fields?.package ? (form.packageFile?.id || null) : null,
    download_links: (form.downloadLinks || [])
      .filter((item) => String(item?.url || '').trim())
      .map((item, index) => ({
        provider: item.provider || 'custom',
        name: String(item.name || '').trim(),
        url: String(item.url || '').trim(),
        access_code: String(item.access_code || '').trim(),
        decompression_password: String(item.decompression_password || '').trim(),
        sort: Number(item.sort) || index,
        status: item.status === 0 ? 0 : 1,
        expired_at: String(item.expired_at || '').trim() || undefined,
      })),
    content: {
      editor_type: 'html',
      content: form.content || '',
      content_blocks: [
        {
          id: 'public-main',
          type: 'public',
          title: '公开内容',
          content: form.content || '',
        },
        ...(form.hiddenContentEnabled && form.hiddenContent
          ? [{
              id: 'protected-main',
              type: 'hidden',
              title: form.hiddenContentAccess === 'member' ? '会员内容' : '付费内容',
              access_type: form.hiddenContentAccess || 'purchase',
              content: form.hiddenContent,
            }]
          : []),
      ],
      installation: form.installation || '',
      usage_instructions: form.usageInstructions || '',
      system_requirements: form.systemRequirements || '',
      changelog: form.changelog || '',
      purchase_notice: form.purchaseNotice || '',
      download_notice: form.downloadNotice || '',
    },
    access_type: form.downloadPricingEnabled ? 'paid' : form.accessType,
    access_password: form.accessType === 'password' ? form.accessPassword.trim() : undefined,
    price: Number(form.price) || 0,
    points_price: Number(form.pointsPrice) || 0,
    extra_data: {
      download_policy: {
        enabled: Boolean(form.downloadPricingEnabled),
        cash_enabled: Boolean(form.downloadPricingEnabled && Number(form.price) > 0),
        vip_points_enabled: Boolean(form.downloadPricingEnabled && form.vipPointsEnabled),
        vip_cash_allowed: Boolean(form.downloadPricingEnabled && form.vipCashAllowed),
      },
    },
    allow_comment: form.allowComment ? 1 : 0,
    allow_download: form.allowDownload ? 1 : 0,
    allow_preview: form.allowPreview ? 1 : 0,
    is_featured: form.isFeatured ? 1 : 0,
    is_top: form.isTop ? 1 : 0,
    is_original: form.isOriginal ? 1 : 0,
    author_name: form.authorName.trim(),
    version_name: form.versionName.trim(),
    language: form.language.trim(),
    platform: form.platform.trim(),
    runtime_environment: form.runtimeEnvironment.trim(),
    sort: Number(form.sort) || 0,
    seo_title: form.seoTitle.trim(),
    seo_keywords: form.seoKeywords.trim(),
    seo_description: form.seoDescription.trim(),
    status: Number(form.publishAction) || 0,
  }

  if (detail === 'serial') {
    payload.serial = {
      serial_type: matchSerialType(form.readerMode),
      serial_status: form.serialStatus || 'ongoing',
      author: form.authorName.trim(),
      artist: form.serialArtist.trim(),
      director: form.serialDirector.trim(),
      studio: form.serialStudio.trim(),
      region: form.serialRegion.trim(),
      language: form.language.trim(),
      age_rating: form.serialAgeRating.trim(),
      release_year: form.serialReleaseYear ? Number(form.serialReleaseYear) : null,
    }
    payload.reader_mode = form.readerMode || 'novel'
    payload.content_mode = form.contentMode || 'chapters'
  }

  return payload
}

export function validateResourceForm(form, profile) {
  if (!form.primaryCategoryId) return '请选择分类'
  if (!form.title.trim()) return '请填写标题'
  if (profile.fields?.coverRequired && !form.cover?.id) return '请选择封面'
  const plain = String(form.content || '').replace(/<[^>]+>/g, '').trim()
  if (!plain && profile.detailTemplate !== 'gallery') return '请填写详情内容'
  if (form.accessType === 'paid' && !(Number(form.price) > 0)) return '请填写价格'
  if (form.downloadPricingEnabled && !(Number(form.price) > 0)) return '请填写普通用户现金下载价'
  if (form.downloadPricingEnabled && form.vipPointsEnabled && !(Number(form.pointsPrice) > 0)) return '请填写 VIP 积分下载价'
  if (form.accessType === 'password' && !form.accessPassword.trim()) return '请填写访问密码'
  if (profile.fields?.packageRequired && !form.packageFile?.id) return '请上传资源包'
  const hasDownloadLink = (form.downloadLinks || []).some((item) => String(item?.url || '').trim())
  if (profile.fields?.downloadLinksRequired && !hasDownloadLink) {
    return '请至少添加一条下载链接'
  }
  if (
    profile.detailTemplate === 'gallery'
    && !(form.gallery || []).some((f) => f?.id)
    && !hasDownloadLink
  ) {
    return '请至少添加预览图或下载链接'
  }
  return ''
}

export function groupCategoriesForPicker(tree) {
  const flat = []
  const walk = (nodes, depth = 0) => {
    for (const node of nodes || []) {
      flat.push({
        id: node.id,
        name: node.name,
        slug: node.slug,
        depth,
        contentType: node.content_type || '',
        listTemplate: node.list_template || '',
        detailTemplate: normalizeDetailTemplate(node.detail_template || node.content_type || ''),
        readerMode: node.reader_mode || '',
        contentMode: node.content_mode || '',
        resourceCount: Number(node.resource_count || 0),
        status: Number(node.status ?? 1),
        children: node.children,
      })
      if (Array.isArray(node.children) && node.children.length) {
        walk(node.children, depth + 1)
      }
    }
  }
  walk(tree)

  const groups = [
    { key: 'marketplace', title: '商城下载', match: (c) => c.detailTemplate === 'marketplace' },
    { key: 'gallery', title: '图片图集', match: (c) => c.detailTemplate === 'gallery' },
    { key: 'serial', title: '连载阅读', match: (c) => c.detailTemplate === 'serial' },
    { key: 'article', title: '文章资讯', match: (c) => c.detailTemplate === 'article' },
    { key: 'forum', title: '社区帖子', match: (c) => c.detailTemplate === 'forum' },
  ]

  return groups
    .map((g) => ({
      ...g,
      items: flat.filter((c) => c.status === 1 && g.match(c)),
    }))
    .filter((g) => g.items.length > 0)
}
