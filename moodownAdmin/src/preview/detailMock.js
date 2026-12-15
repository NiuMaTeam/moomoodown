import shot from '@/assets/preview/future-city.png'
import cover from '@/assets/preview/resource-placeholder.svg'

/**
 * 详情画布的示例内容：与前台详情页同一套 widget 组件渲染，
 * 这里只负责提供一份结构完整的资源数据，让画布和真实页面长得一样。
 */
export function createMockDetail() {
  const item = {
    id: 0,
    title: 'Moodown 商业资源下载站完整源码',
    image: cover,
    images: [shot, shot, shot],
    gallery: [shot, shot, shot],
    description: '完整资源包、文件目录与部署说明均已整理，画布与前台使用同一套真实组件。',
    tags: ['Vue3', 'Nuxt', '响应式'],
    views: 2400,
    favorites: 128,
    likes: 86,
    shares: 32,
    sales: 62,
    comments: 8,
    updatedAt: '今天',
    status: '持续更新',
    price: 20,
    points_price: 50,
    access_type: 'paid',
    allow_download: 1,
    download_links_count: 1,
    publisher: { id: 1, name: 'Moodown 编辑', nickname: 'Moodown 编辑', avatar_url: '' },
    content: {
      content: '<h2>资源介绍</h2><p>这是由前台真实详情组件渲染的预览正文，排版、间距、颜色和响应式行为与用户最终看到的页面一致。</p><h2>安装说明</h2><pre><code class="language-shell">npm run build</code></pre>',
      content_blocks: []
    },
    fileTree: [{
      name: 'moodown-resource',
      type: 'folder',
      children: [
        { name: 'src', type: 'folder', children: [{ name: 'main.js', type: 'code' }, { name: 'App.vue', type: 'code' }] },
        { name: 'package.json', type: 'code' }
      ]
    }],
    fileTreeFileCount: 3,
    fileTreeDirCount: 2,
    chapters: [
      { id: 1, title: '第 1 章 · 内容预览', access_type: 'free' },
      { id: 2, title: '第 2 章 · 完整内容', access_type: 'paid' }
    ],
    serial: { author: 'Moodown 编辑', serial_status: 'ongoing', total_chapters: 2 }
  }
  const category = {
    id: 0,
    title: '源码',
    name: '源码',
    slug: 'preview',
    coverRatio: '',
    items: []
  }
  return { item, category }
}
