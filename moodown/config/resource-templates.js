import { resolveCategorySearchConfig } from './category-search'

export const LIST_TEMPLATES = Object.freeze({
  marketplace: {
    label: '商城卡片',
    component: 'MarketplaceGrid',
    defaultPageSize: 20
  },
  gallery: {
    label: '图片瀑布流',
    component: 'GalleryGrid',
    defaultPageSize: 24
  },
  serial: {
    label: '连载图文',
    component: 'SerialList',
    defaultPageSize: 15
  },
  media: {
    label: '图文列表',
    component: 'MediaResourceList',
    defaultPageSize: 15
  },
  forum: {
    label: '论坛帖子',
    component: 'ForumThreadList',
    defaultPageSize: 20
  },
  text: {
    label: '纯文字列表',
    component: 'TextResourceList',
    defaultPageSize: 30
  }
})

export const DETAIL_TEMPLATES = Object.freeze({
  marketplace: { label: '购买下载详情', component: 'MarketplaceDetail' },
  serial: { label: '章节/剧集详情', component: 'SerialDetail' },
  gallery: { label: '图片预览详情', component: 'GalleryDetail' },
  article: { label: '文章内容详情', component: 'ArticleDetail' }
})

export const READER_TEMPLATES = Object.freeze({
  novel: { label: '文字阅读器', component: 'NovelReader' },
  comic: { label: '漫画阅读器', component: 'ComicReader' },
  video: { label: '视频播放器', component: 'AnimePlayer' }
})

export const LOAD_MODES = Object.freeze({
  pagination: { label: '分页' },
  loadMore: { label: '点击加载更多' },
  infinite: { label: '无限滚动' }
})

export const PAGE_SIZE_OPTIONS = Object.freeze([10, 15, 20, 24, 30, 40, 50])

export function defineCategory(config) {
  const legacyTemplate = config.template || 'marketplace'
  const listTemplate = config.listConfig?.template || legacyTemplate
  const templateDefinition = LIST_TEMPLATES[listTemplate] || LIST_TEMPLATES.marketplace
  const detailTemplate = config.detailConfig?.template || 'marketplace'
  const defaultMainModules = detailTemplate === 'serial'
    ? ['pricing', 'serialDirectory']
    : ['screenshots', 'fileTree', 'intro', 'install']
  const defaultSidebar = detailTemplate === 'serial'
    ? ['toc', 'actions', 'plainList', 'textNumberList', 'related']
    : ['toc', 'actions', 'purchase', 'seller', 'plainList', 'textNumberList', 'related']

  return {
    ...config,
    template: listTemplate,
    listConfig: {
      template: listTemplate,
      loadMode: 'pagination',
      pageSize: templateDefinition.defaultPageSize,
      ...config.listConfig,
      search: resolveCategorySearchConfig(config, listTemplate)
    },
    detailConfig: {
      template: 'marketplace',
      contentMode: 'chapters',
      readerMode: null,
      sections: ['summary', 'comments', 'related'],
      mainModules: defaultMainModules,
      sidebar: defaultSidebar,
      ...config.detailConfig
    }
  }
}
