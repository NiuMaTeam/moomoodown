/**
 * 后台画布的数据适配层：把「后台首页模块配置 + 真实接口预览数据」
 * 转换成前台真实组件需要的 props，保证画布与 3000 端渲染结果一致。
 * 这里的映射规则与前台 pages/index.vue 保持一致。
 */
import { mapBannerSlide, mapFeatureSection, mapResourceCard } from './apiMappers'

export const LAYOUT_LABEL = {
  carousel: '轮播模块',
  feature_grid: '首页入口板块',
  feature_card: '首页入口板块',
  resource_grid: '资源卡片列表',
  media_list: '横向图文列表',
  text_list: '文字列表'
}

export function layoutOf(section) {
  if (!section) return 'resource_grid'
  return section.config?.layout || (section.section_type === 'categories' ? 'feature_card' : 'resource_grid')
}

function itemListFor(module, previewSections) {
  const own = (previewSections || []).find(item => String(item.id) === String(module.id))
  if (own?.items?.length) return own.items
  const layout = layoutOf(module)
  const sameLayout = (previewSections || []).find(item => layoutOf(item) === layout && item.items?.length)
  return sameLayout?.items || (previewSections || []).find(item => item.items?.length)?.items || []
}

function propsOf(block, previewSections, banners) {
  const module = block.entries[0]
  switch (block.layout) {
    case 'carousel':
      return { slides: (banners || []).map(mapBannerSlide).filter(Boolean) }
    case 'feature_grid':
      return { features: block.entries.map((entry, index) => mapFeatureSection(entry, index)).filter(Boolean) }
    case 'text_list':
      return { section: { ...module, items: itemListFor(module, previewSections) } }
    default: {
      const items = itemListFor(module, previewSections)
      return {
        title: module.title || '精选内容',
        subtitle: module.subtitle || '',
        moreLink: module.more_link || '/',
        resources: items.map(item => mapResourceCard(item.resource)).filter(Boolean)
      }
    }
  }
}

/** feature_card 相邻合并为一个四宫格板块，与前台首页分组规则一致 */
export function buildHomeBlocks(modules = [], preview = {}) {
  const previewSections = preview?.sections || []
  const banners = preview?.banners || []
  const blocks = []
  for (const module of modules) {
    const layout = layoutOf(module)
    if (layout === 'feature_card') {
      const previous = blocks[blocks.length - 1]
      if (previous?.layout === 'feature_grid') previous.entries.push(module)
      else blocks.push({ key: `feature-grid-${module.id}`, layout: 'feature_grid', entries: [module] })
    } else {
      blocks.push({ key: String(module.id), layout, entries: [module] })
    }
  }
  return blocks.map(block => ({
    ...block,
    label: LAYOUT_LABEL[block.layout] || '内容模块',
    title: block.entries[0]?.title || '',
    props: propsOf(block, previewSections, banners)
  }))
}

/** 画布用的空态示例，保证新增到草稿的模块也有内容可看 */
export const EMPTY_HINT = {
  carousel: '还没有轮播图，去后台内容里添加',
  feature_grid: '这里会显示首页入口卡片',
  text_list: '这里会显示文字列表',
  media_list: '这里会显示横向图文列表',
  resource_grid: '这里会显示资源卡片'
}
