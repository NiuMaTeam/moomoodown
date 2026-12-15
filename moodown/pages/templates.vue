<script setup>
import {
  PhBookOpenText,
  PhCards,
  PhImageSquare,
  PhNewspaper,
  PhRows,
  PhTextAlignLeft
} from '@phosphor-icons/vue'

const templates = [
  { key: 'marketplace', title: '商城卡片', description: '游戏、源码、应用与付费下载资源', route: '/category/games', icon: PhCards, color: '#3b82f6', load: '分页 · 每页 20 项' },
  { key: 'gallery', title: '图片瀑布流', description: '壁纸、插画、摄影与视觉素材', route: '/category/wallpapers', icon: PhImageSquare, color: '#14b8a6', load: '无限滚动 · 每批 24 项' },
  { key: 'serial', title: '连载图文', description: '小说、漫画、动漫和章节内容', route: '/category/novels', icon: PhBookOpenText, color: '#f59e0b', load: '分页 · 每页 15 项' },
  { key: 'media', title: '图文列表', description: '教程、资讯以及带封面的资源分享', route: '/category/articles', icon: PhNewspaper, color: '#0ea5e9', load: '加载更多 · 每批 4 项' },
  { key: 'forum', title: '论坛帖子', description: '附件预览、作者信息与互动统计', route: '/category/forum', icon: PhRows, color: '#ef6c78', load: '分页 · 每页 10 项' },
  { key: 'text', title: '纯文字列表', description: '公告、帮助、规则与更新记录', route: '/category/notices', icon: PhTextAlignLeft, color: '#64748b', load: '分页 · 每页 10 项' }
]

useSeoMeta({
  title: '列表模板预览 - Moodown',
  description: 'Moodown 分类列表模板与加载方式预览'
})
</script>

<template>
  <main class="template-page">
    <VContainer>
      <section class="template-heading">
        <span>LIST TEMPLATES</span>
        <h1>列表模板预览</h1>
        <p>每种分类可以在后台独立选择列表模板、详情模板、加载方式和每页数量。</p>
      </section>

      <div class="template-grid">
        <VCard
          v-for="item in templates"
          :key="item.key"
          :to="item.route"
          class="template-card"
          rounded="lg"
          elevation="0"
          v-ripple
        >
          <div class="template-icon" :style="{ '--template-color': item.color }">
            <component :is="item.icon" :size="25" weight="duotone" />
          </div>
          <div class="template-copy">
            <h2>{{ item.title }}</h2>
            <p>{{ item.description }}</p>
            <VChip size="x-small" variant="tonal" color="primary">{{ item.load }}</VChip>
          </div>
          <span class="preview-action">查看效果 →</span>
        </VCard>
      </div>
    </VContainer>
  </main>
</template>

<style scoped lang="scss">
.template-page { padding: 34px 0 70px; }
.template-heading { max-width: 680px; margin-bottom: 26px; }
.template-heading > span { color: rgb(var(--v-theme-primary)); font-size: 10px; font-weight: 800; letter-spacing: .16em; }
.template-heading h1 { margin: 7px 0 8px; color: #20242c; font-size: 27px; }
.template-heading p { margin: 0; color: #76808d; font-size: 12px; line-height: 1.7; }
.template-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.template-card { position:relative; display:flex; min-height:170px; padding:20px; flex-direction:column; border:1px solid #e2e7ee; background:rgba(255,255,255,.92); transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease; }
.template-card:hover { transform:translateY(-3px); border-color:#b9d2fc; box-shadow:0 12px 28px rgba(38,52,75,.1)!important; }
.template-icon { display:grid; width:43px; height:43px; place-items:center; border-radius:11px; background:color-mix(in srgb,var(--template-color) 12%,white); color:var(--template-color); }
.template-copy h2 { margin:13px 0 5px; color:#232831; font-size:16px; }
.template-copy p { min-height:34px; margin:0 0 10px; color:#7b8491; font-size:11px; line-height:1.55; }
.preview-action { position:absolute; right:18px; bottom:20px; color:#687384; font-size:10px; font-weight:650; }
@media(max-width:900px){.template-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.template-page{padding:20px 0 50px}.template-heading h1{font-size:22px}.template-grid{grid-template-columns:1fr}.template-card{min-height:150px;padding:16px}}
</style>
