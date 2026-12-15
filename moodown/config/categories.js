import { defineCategory } from './resource-templates'

const galleryItems = [
  ['山间晨雾极简桌面壁纸', 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=900&q=82', '3840×2160', 'JPG'],
  ['霓虹城市夜景壁纸', 'https://images.unsplash.com/photo-1519608487953-e999c86e7455?auto=format&fit=crop&w=900&q=82', '2560×1600', 'JPG'],
  ['蓝色海岸治愈风景', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=900&q=82', '3840×2160', 'WEBP'],
  ['森林光影手机壁纸', 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=900&q=82', '1440×2560', 'JPG'],
  ['抽象渐变艺术背景', 'https://images.unsplash.com/photo-1557682250-33bd709cbe85?auto=format&fit=crop&w=900&q=82', '2880×1800', 'PNG'],
  ['雪山湖泊高清摄影', 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=82', '5120×2880', 'JPG']
].map(([title, image, size, format], index) => ({
  id: `gallery-${index + 1}`, title, image, size, format,
  downloads: `${1.2 + index * 0.7}k`, likes: 86 + index * 23
}))

const serialItems = [
  ['星海旅人', '在遥远星域寻找失落文明的冒险故事', '科幻冒险', '连载中', '第 128 章', 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=600&q=82'],
  ['长夜书屋', '一家只在午夜营业的神秘书店', '都市奇幻', '连载中', '第 76 章', 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=600&q=82'],
  ['风起云庭', '少年剑客踏入江湖后的成长之路', '武侠', '已完结', '共 246 章', 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=600&q=82'],
  ['夏日回声', '关于青春、友情和重逢的温柔故事', '青春', '连载中', '第 54 章', 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&w=600&q=82'],
  ['机械之心', '人工智能觉醒之后的未来世界', '未来科幻', '已完结', '共 198 章', 'https://images.unsplash.com/photo-1532012197267-da84d127e765?auto=format&fit=crop&w=600&q=82']
].map(([title, description, genre, status, progress, image], index) => ({
  id: `serial-${index + 1}`, title, description, genre, status, progress, image,
  author: ['林默', '青屿', '云中客', '小满', 'Zero'][index],
  updatedAt: `${index + 1}小时前`
}))

const animeCoverImages = [
  'https://images.unsplash.com/photo-1519608487953-e999c86e7455?auto=format&fit=crop&w=900&h=560&q=82',
  'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=900&h=560&q=82',
  'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=900&h=560&q=82',
  'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=900&h=560&q=82',
  'https://images.unsplash.com/photo-1532012197267-da84d127e765?auto=format&fit=crop&w=900&h=560&q=82'
]
const animeItems = serialItems.map((item, index) => ({ ...item, image: animeCoverImages[index], coverRatio: '16 / 10' }))

const marketplaceItems = [
  ['开放世界冒险游戏完整中文版', 'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?auto=format&fit=crop&w=900&q=82', ['PC', '中文', '角色扮演'], 38],
  ['Nuxt 3 商业资源下载站源码', 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=900&q=82', ['Nuxt', 'Vue 3', '响应式'], 88],
  ['Windows 效率工具高级版合集', 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=82', ['Windows', '效率', '中文版'], 26],
  ['独立游戏像素素材资源包', 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?auto=format&fit=crop&w=900&q=82', ['Unity', '像素风', '商用'], 32],
  ['企业级后台管理系统模板', 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=900&q=82', ['管理后台', '源码', '企业版'], 68],
  ['跨平台桌面应用开发套件', 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=900&q=82', ['桌面端', '跨平台', '开发'], 49]
].map(([title, image, tags, price], index) => ({
  id: `market-${index + 1}`, title, image, tags, price,
  views: `${2.1 + index * 0.6}k`, sales: 38 + index * 17, rating: (4.6 + index * 0.05).toFixed(1)
}))

const articleItems = marketplaceItems.map((item, index) => ({
  ...item,
  id: `article-${index + 1}`,
  title: ['从零搭建 Nuxt 资源下载站的完整实践', '对象存储与文件下载权限配置指南', '前端项目商业化部署的常见问题', 'Vuetify 响应式页面设计经验', '会员资源与订单系统实现思路', '网站性能优化与图片加载方案'][index],
  description: '结合实际项目整理的开发经验与配置步骤，包含关键代码、常见问题和可直接复用的解决方案。',
  author: ['木子', '浅川', '北屿', '阿七', '云舟', '林深'][index],
  updatedAt: `${index + 1}小时前`,
  comments: 4 + index * 3
}))

const attachmentImages = marketplaceItems.map(item => item.image)
const forumItems = Array.from({ length: 8 }, (_, index) => ({
  id: `thread-${index + 1}`,
  title: ['2026 最新短剧系统源码，支持会员、广告与支付功能', '分享一套适合资源下载站的 Nuxt 前端模板', '对象存储直链下载和防盗链应该如何配置？', '网站移动端列表布局优化记录', '开源项目部署过程中遇到的几个问题', '会员积分和付费资源权限设计思路', '资源详情页应该如何兼顾 SEO 与体验', '求推荐一套稳定的图片压缩方案'][index],
  description: '整理了项目介绍、功能说明和部署注意事项，并附带相关截图供大家参考交流。',
  badge: index === 0 ? '置顶' : index === 1 ? '精华' : '',
  isNew: index < 2,
  attachments: index < 3 ? attachmentImages.slice(index, index + 5) : [],
  author: ['sf71752224', '南风', '小林开发', '北岛', '青山', 'CodeCat', '言川', '墨白'][index],
  category: index % 2 ? '经验分享' : '网站源码',
  updatedAt: index === 0 ? '前天 11:52' : `${index + 1}小时前`,
  views: 27 + index * 43,
  comments: index * 2
}))

const textItems = Array.from({ length: 12 }, (_, index) => ({
  id: `text-${index + 1}`,
  title: ['Moodown 网站使用说明与资源发布规范', '新版分类模板系统更新公告', '付费资源下载失败的处理方法', '如何申请成为资源发布者', '站内积分、余额与会员权益说明', '资源失效反馈与补档流程', '移动端访问与浏览器兼容说明', '关于资源版权投诉的处理规则', '网站近期功能更新计划', '新用户常见问题整理', '资源审核标准与发布时间', '社区交流与评论管理规范'][index],
  description: '查看完整说明、注意事项以及相关操作流程。',
  badge: index === 0 ? '置顶' : index === 1 ? '公告' : '',
  author: index < 2 ? '管理员' : ['木子', '南风', '北屿'][index % 3],
  updatedAt: `${index + 1}小时前`,
  views: 1260 - index * 63,
  comments: 18 - index
}))

export const categoryMap = {
  games: defineCategory({ title: '游戏', description: '精选 PC、主机与移动端游戏资源', listConfig: { template: 'marketplace', pageSize: 20 }, detailConfig: { template: 'marketplace' }, icon: 'game', items: marketplaceItems }),
  code: defineCategory({ title: '源码', description: '商业项目、网站模板与开发组件', listConfig: { template: 'marketplace', pageSize: 20 }, detailConfig: { template: 'marketplace' }, icon: 'code', items: marketplaceItems }),
  apps: defineCategory({ title: '应用', description: '实用软件、效率工具与移动应用', listConfig: { template: 'marketplace', pageSize: 20 }, detailConfig: { template: 'marketplace' }, icon: 'app', items: marketplaceItems }),
  wallpapers: defineCategory({ title: '壁纸', description: '高清桌面、手机壁纸与视觉素材', listConfig: { template: 'gallery', loadMode: 'infinite', pageSize: 24 }, detailConfig: { template: 'gallery' }, icon: 'image', items: galleryItems }),
  novels: defineCategory({ title: '小说', description: '发现值得沉浸阅读的优质故事', listConfig: { template: 'serial', pageSize: 15 }, detailConfig: { template: 'serial', contentMode: 'chapters', readerMode: 'novel' }, icon: 'book', coverRatio: '2 / 3', items: serialItems }),
  comics: defineCategory({ title: '漫画', description: '热门漫画、精品短篇与连载作品', listConfig: { template: 'serial', pageSize: 15 }, detailConfig: { template: 'serial', contentMode: 'chapters', readerMode: 'comic' }, icon: 'comic', coverRatio: '3 / 4', items: serialItems }),
  anime: defineCategory({ title: '动漫', description: '动画剧集、剧场版与专题合集', listConfig: { template: 'serial', pageSize: 15 }, detailConfig: { template: 'serial', contentMode: 'episodes', readerMode: 'video' }, icon: 'anime', coverRatio: '16 / 10', items: animeItems }),
  articles: defineCategory({ title: '图文资源', description: '教程、资讯与带封面的资源分享', listConfig: { template: 'media', loadMode: 'loadMore', pageSize: 4 }, detailConfig: { template: 'article' }, items: articleItems }),
  forum: defineCategory({ title: '社区帖子', description: '资源分享、问题求助与开发交流', listConfig: { template: 'forum', pageSize: 10 }, detailConfig: { template: 'article' }, items: forumItems }),
  notices: defineCategory({ title: '文字列表', description: '公告、规则、帮助与更新记录', listConfig: { template: 'text', pageSize: 10 }, detailConfig: { template: 'article' }, items: textItems })
}

export const categorySlugs = Object.keys(categoryMap)
