const commonSorts = [
  { label: '更新时间', value: 'latest' },
  { label: '浏览量', value: 'popular' },
  { label: '点赞数', value: 'likes' },
  { label: '收藏数', value: 'favorites' },
  { label: '评论数', value: 'comments' }
]

const group = (key, label, options) => ({
  key,
  label,
  options: options.map(([value, optionLabel]) => ({ value, label: optionLabel }))
})

export const CATEGORY_SEARCH_PRESETS = Object.freeze({
  game: {
    placeholder: '搜索游戏名称、平台或标签',
    groups: [
      group('genre', '游戏类型', [['all', '全部'], ['rpg', '角色扮演'], ['action', '动作'], ['sim', '模拟经营'], ['indie', '独立游戏']]),
      group('platform', '运行平台', [['all', '全部'], ['windows', 'Windows'], ['android', 'Android'], ['macos', 'macOS'], ['console', '主机']])
    ],
    switches: [{ key: 'verified', label: '仅显示已验证资源' }],
    sorts: [...commonSorts, { label: '评分', value: 'rating' }]
  },
  code: {
    placeholder: '搜索源码、框架或技术栈',
    groups: [
      group('language', '开发语言', [['all', '全部'], ['javascript', 'JavaScript'], ['php', 'PHP'], ['java', 'Java'], ['python', 'Python'], ['other', '其他']]),
      group('framework', '技术框架', [['all', '全部'], ['vue', 'Vue'], ['react', 'React'], ['nuxt', 'Nuxt'], ['laravel', 'Laravel']])
    ],
    switches: [{ key: 'hasDemo', label: '仅显示带演示资源' }],
    sorts: commonSorts
  },
  app: {
    placeholder: '搜索应用名称、系统或用途',
    groups: [
      group('platform', '适用系统', [['all', '全部'], ['windows', 'Windows'], ['android', 'Android'], ['ios', 'iOS'], ['macos', 'macOS']]),
      group('license', '授权方式', [['all', '全部'], ['free', '免费'], ['member', '会员'], ['paid', '付费']])
    ],
    switches: [{ key: 'verified', label: '仅显示已验证应用' }],
    sorts: [...commonSorts, { label: '评分', value: 'rating' }]
  },
  gallery: {
    placeholder: '搜索壁纸、插画或图片标签',
    groups: [
      group('type', '图片类型', [['all', '全部'], ['desktop', '桌面壁纸'], ['mobile', '手机壁纸'], ['illustration', '插画'], ['photo', '摄影']]),
      group('ratio', '画面比例', [['all', '全部'], ['landscape', '横图'], ['portrait', '竖图'], ['square', '方图']])
    ],
    switches: [{ key: 'commercial', label: '允许商业使用' }],
    sorts: [
      { label: '更新时间', value: 'latest' },
      { label: '下载量', value: 'popular' },
      { label: '点赞数', value: 'likes' }
    ]
  },
  novel: {
    placeholder: '搜索小说名称、作者或题材',
    groups: [
      group('genre', '小说分类', [['all', '全部'], ['city', '都市'], ['campus', '校园'], ['fantasy', '玄幻'], ['scifi', '科幻'], ['mystery', '悬疑']])
    ],
    switches: [{ key: 'completed', label: '仅显示已完结' }],
    sorts: commonSorts
  },
  comic: {
    placeholder: '搜索漫画名称、作者或标签',
    groups: [
      group('region', '漫画分类', [['all', '全部'], ['cn', '国漫'], ['kr', '韩漫'], ['jp', '日漫']]),
      group('relation', 'CP 类型', [['all', '全部'], ['bl', 'BL'], ['tl', 'TL'], ['gl', 'GL'], ['bg', 'BG']])
    ],
    switches: [
      { key: 'color', label: '彩色漫画' },
      { key: 'completed', label: '仅显示已完结' }
    ],
    sorts: commonSorts
  },
  anime: {
    placeholder: '搜索动漫名称、年份或标签',
    groups: [
      group('type', '动漫分类', [['all', '全部'], ['2d', '2D 动画'], ['bangumi', '里番'], ['ai', 'AI 生成'], ['live2d', '泡面番'], ['3d', '3D 动画']]),
      group('year', '年份', [['all', '全部'], ['2026', '2026'], ['2025', '2025'], ['2024', '2024'], ['2023', '2023'], ['earlier', '更早']])
    ],
    switches: [{ key: 'completed', label: '仅显示已完结' }],
    sorts: commonSorts
  },
  article: {
    placeholder: '搜索文章标题、作者或关键词',
    groups: [
      group('topic', '内容分类', [['all', '全部'], ['tutorial', '教程'], ['news', '资讯'], ['experience', '经验'], ['download', '资源分享']])
    ],
    switches: [],
    sorts: commonSorts
  },
  forum: {
    placeholder: '搜索帖子标题、作者或内容',
    groups: [
      group('section', '帖子版块', [['all', '全部'], ['share', '资源分享'], ['question', '问题求助'], ['experience', '经验交流'], ['notice', '站务公告']])
    ],
    switches: [
      { key: 'featured', label: '只看精华' },
      { key: 'unanswered', label: '只看未回复' }
    ],
    sorts: [
      { label: '最后回复', value: 'latest' },
      { label: '发布时间', value: 'created' },
      { label: '浏览量', value: 'popular' },
      { label: '回复数', value: 'comments' }
    ]
  },
  text: {
    placeholder: '搜索公告、规则或帮助内容',
    groups: [
      group('type', '内容类型', [['all', '全部'], ['notice', '公告'], ['rule', '规则'], ['help', '帮助'], ['update', '更新记录']])
    ],
    switches: [{ key: 'pinned', label: '只看置顶内容' }],
    sorts: [
      { label: '发布时间', value: 'latest' },
      { label: '浏览量', value: 'popular' },
      { label: '回复数', value: 'comments' }
    ]
  },
  marketplace: {
    placeholder: '搜索资源名称或标签',
    groups: [
      group('license', '资源类型', [['all', '全部'], ['free', '免费'], ['member', '会员'], ['paid', '付费']])
    ],
    switches: [],
    sorts: commonSorts
  }
})

const clonePreset = preset => ({
  ...preset,
  groups: preset.groups.map(item => ({
    ...item,
    options: item.options.map(option => ({ ...option }))
  })),
  switches: preset.switches.map(item => ({ ...item })),
  sorts: preset.sorts.map(item => ({ ...item }))
})

export function resolveCategorySearchConfig(config, listTemplate) {
  const requestedPreset =
    config.listConfig?.filterPreset
    || ({
      book: 'novel',
      image: 'gallery'
    }[config.icon] || config.icon)

  const presetKey =
    (requestedPreset && CATEGORY_SEARCH_PRESETS[requestedPreset] ? requestedPreset : null)
    || ({
      media: 'article',
      forum: 'forum',
      text: 'text',
      gallery: 'gallery'
    }[listTemplate])
    || listTemplate
    || 'marketplace'

  const preset = CATEGORY_SEARCH_PRESETS[presetKey]
    || CATEGORY_SEARCH_PRESETS.marketplace

  const resolved = clonePreset(preset)
  const overrides = config.listConfig?.search || {}
  const sortMap = Object.fromEntries(commonSorts.concat([
    { label: '最早发布', value: 'oldest' },
    { label: '推荐优先', value: 'featured' },
    { label: '价格从低到高', value: 'price_asc' },
    { label: '价格从高到低', value: 'price_desc' }
  ]).map(item => [item.value, item]))
  const overrideSorts = Array.isArray(overrides.sorts)
    ? overrides.sorts.map(item => typeof item === 'string' ? sortMap[item] : item).filter(Boolean)
    : null

  return {
    ...resolved,
    ...overrides,
    enabled: overrides.enabled !== false,
    fields: Array.isArray(overrides.fields) ? overrides.fields : ['title', 'summary'],
    includeChildren: Boolean(overrides.include_children ?? overrides.includeChildren),
    defaultSort: overrides.default_sort || overrides.defaultSort || resolved.sorts[0]?.value || 'latest',
    groups: overrides.groups || resolved.groups,
    switches: overrides.switches || resolved.switches,
    sorts: overrideSorts || resolved.sorts
  }
}
