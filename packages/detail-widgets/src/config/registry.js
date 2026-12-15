export const detailWidgetGroups = [
  { title: '内容组件', items: [
    { type: 'resource-info', frontendKey: 'summary', title: '资源基础信息', description: '封面、标题、标签与简介', icon: 'mdi-card-account-details-outline', region: 'main' },
    { type: 'media-gallery', frontendKey: 'screenshots', title: '多图展示', description: '资源预览图与图集', icon: 'mdi-image-multiple-outline', region: 'main' },
    { type: 'intro', frontendKey: 'intro', title: '资源详情', description: '后台富文本正文、图片与受限内容', icon: 'mdi-text-box-outline', region: 'main' },
    { type: 'file-tree', frontendKey: 'fileTree', title: '文件目录', description: '源码压缩包目录结构', icon: 'mdi-file-tree-outline', region: 'main' },
    { type: 'chapter-list', frontendKey: 'serialDirectory', title: '章节目录', description: '小说、漫画和动漫章节', icon: 'mdi-format-list-numbered', region: 'main' },
    { type: 'pricing', frontendKey: 'pricing', title: '定价信息', description: '价格、会员权益与购买', icon: 'mdi-tag-outline', region: 'main' },
    { type: 'comments', frontendKey: 'comments', title: '评论区', description: '评论、回复与互动输入', icon: 'mdi-comment-text-multiple-outline', region: 'main' },
  ] },
  { title: '侧栏组件', items: [
    { type: 'interaction', frontendKey: 'actions', title: '互动数据', description: '点赞、收藏、评论与分享', icon: 'mdi-heart-outline', region: 'sidebar' },
    { type: 'ranking', frontendKey: 'rankedList', title: '彩色排行榜', description: '带彩色序号的内容排行', icon: 'mdi-chart-box-outline', region: 'sidebar' },
    { type: 'related', frontendKey: 'related', title: '相关资源', description: '同分类资源推荐', icon: 'mdi-view-grid-outline', region: 'sidebar' },
    { type: 'publisher', frontendKey: 'seller', title: '发布者信息', description: '头像、等级、会员身份与发布数量', icon: 'mdi-account-badge-outline', region: 'sidebar' },
    { type: 'toc', frontendKey: 'toc', title: '内容目录', description: '根据正文标题生成锚点', icon: 'mdi-format-list-bulleted', region: 'sidebar' },
    { type: 'share', frontendKey: 'share', title: '二维码分享', description: '链接、海报与二维码', icon: 'mdi-qrcode', region: 'sidebar' },
  ] },
]

export const detailWidgetMap = Object.fromEntries(
  detailWidgetGroups.flatMap(group => group.items).map(item => [item.type, item])
)

export const frontendKeyToType = Object.fromEntries(
  Object.values(detailWidgetMap).map(item => [item.frontendKey, item.type])
)

/** 按详情模板类型的默认布局（与前台 resource-templates 对齐） */
export const templateDefaultLayouts = {
  marketplace: {
    main: ['resource-info', 'media-gallery', 'intro', 'file-tree', 'pricing', 'comments'],
    sidebar: ['toc', 'interaction', 'related', 'share'],
  },
  serial: {
    main: ['resource-info', 'pricing', 'chapter-list', 'comments'],
    sidebar: ['toc', 'interaction', 'related', 'share'],
  },
  gallery: {
    main: ['resource-info', 'media-gallery', 'comments'],
    sidebar: ['interaction', 'related', 'share'],
  },
  article: {
    main: ['resource-info', 'comments'],
    sidebar: ['toc'],
  },
  forum: {
    main: ['resource-info', 'comments'],
    sidebar: ['interaction', 'related'],
  },
}

export const defaultDetailLayout = buildLayoutFromTypes(
  templateDefaultLayouts.marketplace.main,
  templateDefaultLayouts.marketplace.sidebar
)

export function createWidget(type, overrides = {}) {
  const meta = detailWidgetMap[type]
  if (!meta) return null
  return {
    id: `${type}-${Date.now()}-${Math.random().toString(16).slice(2)}`,
    type,
    title: meta.title,
    visible: true,
    limit: 6,
    titleStyle: 'default',
    ...overrides,
  }
}

export function buildLayoutFromTypes(mainTypes = [], sidebarTypes = []) {
  return {
    main: mainTypes.map((type, index) => {
      const meta = detailWidgetMap[type]
      if (!meta) return null
      return {
        id: `${type}-default-${index}`,
        type,
        title: meta.title,
        visible: true,
        limit: 6,
        titleStyle: 'default',
      }
    }).filter(Boolean),
    sidebar: sidebarTypes.map((type, index) => {
      const meta = detailWidgetMap[type]
      if (!meta) return null
      return {
        id: `${type}-default-${index}`,
        type,
        title: meta.title,
        visible: true,
        limit: 6,
        titleStyle: 'default',
      }
    }).filter(Boolean),
  }
}

export function defaultLayoutForTemplate(detailTemplate = 'marketplace') {
  const key = templateDefaultLayouts[detailTemplate] ? detailTemplate : 'marketplace'
  const preset = templateDefaultLayouts[key]
  return structuredClone(buildLayoutFromTypes(preset.main, preset.sidebar))
}

function normalizeWidgetItem(item, index, region) {
  if (!item) return null
  if (typeof item === 'string') {
    const type = detailWidgetMap[item] ? item : frontendKeyToType[item]
    return type ? createWidget(type, { id: `${type}-${region}-${index}` }) : null
  }
  const type = detailWidgetMap[item.type]
    ? item.type
    : (frontendKeyToType[item.frontendKey || item.frontend_key] || null)
  if (!type) return null
  const meta = detailWidgetMap[type]
  return {
    id: item.id || `${type}-${region}-${index}`,
    type,
    title: item.title || meta.title,
    visible: item.visible !== false,
    limit: Number(item.limit || 6),
    titleStyle: item.titleStyle || item.title_style || 'default',
  }
}

/**
 * 从分类 page-config / detail_config 解析编辑器布局
 */
export function resolveDetailLayout(pageConfig = {}) {
  const detailTemplate = pageConfig.detail_template || pageConfig.detailTemplate || 'marketplace'
  const detailConfig = pageConfig.detail_config || pageConfig.detailConfig || {}

  const rawMain = detailConfig.main_widgets || detailConfig.mainWidgets || pageConfig.main_widgets || pageConfig.mainWidgets
  const rawSidebar = detailConfig.sidebar_widgets || detailConfig.sidebarWidgets || pageConfig.sidebar_widgets || pageConfig.sidebarWidgets

  if ((Array.isArray(rawMain) && rawMain.length) || (Array.isArray(rawSidebar) && rawSidebar.length)) {
    const main = (rawMain || []).map((item, index) => normalizeWidgetItem(item, index, 'main')).filter(Boolean)
    if (detailTemplate === 'marketplace' && !main.some(item => item.type === 'intro')) {
      const galleryIndex = main.findIndex(item => item.type === 'media-gallery')
      main.splice(galleryIndex >= 0 ? galleryIndex + 1 : Math.min(1, main.length), 0,
        createWidget('intro', { id: 'intro-compat' }))
    }
    return {
      main,
      sidebar: (rawSidebar || []).map((item, index) => normalizeWidgetItem(item, index, 'sidebar')).filter(Boolean),
    }
  }

  const mainModules = detailConfig.mainModules || detailConfig.main_modules || []
  const sidebarModules = detailConfig.sidebarModules || detailConfig.sidebar_modules || detailConfig.sidebar || []
  if (mainModules.length || sidebarModules.length) {
    const mainTypes = ['resource-info', ...mainModules.map(key => frontendKeyToType[key] || key)].filter(type => detailWidgetMap[type])
    const sidebarTypes = sidebarModules.map(key => frontendKeyToType[key] || key).filter(type => detailWidgetMap[type])
    return buildLayoutFromTypes([...new Set(mainTypes)], [...new Set(sidebarTypes)])
  }

  return defaultLayoutForTemplate(detailTemplate)
}

export function toFrontendDetailConfig(regions) {
  const main = regions.main.filter(item => item.visible !== false)
  const sidebar = regions.sidebar.filter(item => item.visible !== false)
  return {
    mainWidgets: main.map(item => ({ ...item, frontendKey: detailWidgetMap[item.type]?.frontendKey })),
    sidebarWidgets: sidebar.map(item => ({ ...item, frontendKey: detailWidgetMap[item.type]?.frontendKey })),
    mainModules: main
      .filter(item => !['resource-info', 'comments'].includes(item.type))
      .map(item => detailWidgetMap[item.type]?.frontendKey)
      .filter(Boolean),
    sidebarModules: sidebar.map(item => detailWidgetMap[item.type]?.frontendKey).filter(Boolean),
    sections: ['summary', ...(main.some(item => item.type === 'comments') ? ['comments'] : [])],
    widgets: [...main, ...sidebar].map(item => ({
      ...item,
      frontendKey: detailWidgetMap[item.type]?.frontendKey,
    })),
  }
}

/** 写入 API detail_config 的布局字段（snake_case） */
export function toPersistedDetailLayout(regions) {
  const config = toFrontendDetailConfig(regions)
  return {
    main_widgets: config.mainWidgets,
    sidebar_widgets: config.sidebarWidgets,
    mainModules: config.mainModules,
    sidebarModules: config.sidebarModules,
    sections: config.sections,
  }
}
