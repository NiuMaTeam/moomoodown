<script setup>
import { PhChatCircle, PhEye, PhFolderOpen, PhThumbsUp } from '@phosphor-icons/vue'

defineProps({
  title: { type: String, default: '精选内容' },
  subtitle: { type: String, default: '' },
  moreLink: { type: String, default: '/' },
  resources: { type: Array, default: () => [] }
})

const accessLabel = item => {
  if (item.access_type === 'member') return '会员免费'
  if (item.access_type === 'paid') return item.pointsPrice > 0 ? `付费资源 ${item.pointsPrice}积分` : `付费资源 ¥${item.price.toFixed(2)}`
  return '免费资源'
}

const visibleTags = item => {
  const category = String(item.category || '').trim().toLowerCase()
  const accessWords = new Set(['付费', '付费资源', '免费', '免费资源', '会员', '会员免费', '会员专属'])

  return [...new Set((Array.isArray(item.tags) ? item.tags : []).map(tag => String(tag).trim()).filter(Boolean))]
    .filter(tag => tag.toLowerCase() !== category && !accessWords.has(tag.toLowerCase()))
    .slice(0, 2)
}
</script>

<template>
  <section class="media-list-section">
    <VContainer>
      <header class="section-heading">
        <div><h2>{{ title }}</h2><p v-if="subtitle">{{ subtitle }}</p></div>
        <NuxtLink v-if="moreLink" :to="moreLink">查看更多 →</NuxtLink>
      </header>
      <div v-if="resources.length" class="media-grid">
        <NuxtLink v-for="item in resources" :key="item.id" :to="item.detailTo" class="media-item">
          <div class="media-cover">
            <img v-if="item.image" :src="item.image" :alt="item.title" loading="lazy">
            <div v-else class="cover-placeholder"><span>{{ item.title.slice(0, 1) }}</span><small>MOODOWN</small></div>
          </div>
          <div class="media-body">
            <h3>{{ item.title }}</h3>
            <p>{{ item.description || '暂无内容摘要' }}</p>
            <div class="meta-tags">
              <span class="access-tag" :class="item.access_type">{{ accessLabel(item) }}</span>
              <span v-if="item.category" class="category-tag"><PhFolderOpen />{{ item.category }}</span>
              <span v-for="tag in visibleTags(item)" :key="tag" class="plain-tag"># {{ tag }}</span>
            </div>
            <footer>
              <div class="author"><UserAvatarBadge :user="item.publisher" :avatar="item.authorAvatar" :name="item.author" :size="21" /><UserIdentityLine :user="item.publisher" :name="item.author" size="sm" :show-level="false" :show-vip="false" /><i /> <time>{{ item.updatedAt }}</time></div>
              <div class="stats"><span><PhChatCircle />{{ item.comments }}</span><span><PhEye />{{ item.views }}</span><span><PhThumbsUp />{{ item.likes }}</span></div>
            </footer>
          </div>
        </NuxtLink>
      </div>
      <div v-else class="empty-hint">暂无可展示内容</div>
    </VContainer>
  </section>
</template>

<style scoped>
.media-list-section{padding:0 0 68px;color:rgb(var(--v-theme-on-background))}.section-heading{display:flex;margin-bottom:17px;align-items:flex-end;justify-content:space-between}.section-heading h2{margin:0;font-size:24px;letter-spacing:-.03em}.section-heading p{margin:6px 0 0;color:rgba(var(--v-theme-on-background),.56);font-size:13px}.section-heading>a{color:rgb(var(--v-theme-primary));font-size:13px;font-weight:650}.media-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.media-item{position:relative;display:grid;min-width:0;padding:17px;grid-template-columns:190px minmax(0,1fr);gap:18px;border:1px solid rgba(var(--v-theme-on-surface),.09);border-radius:14px;background:rgb(var(--v-theme-surface));box-shadow:0 5px 18px rgba(25,35,55,.045);color:rgb(var(--v-theme-on-surface))!important;transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}.media-item:hover{border-color:rgba(var(--v-theme-primary),.24);box-shadow:0 10px 25px rgba(25,35,55,.09);transform:translateY(-2px)}.media-cover{height:132px;overflow:hidden;border-radius:9px;background:rgba(var(--v-theme-on-surface),.055)}.media-cover img{width:100%;height:100%;object-fit:cover}.cover-placeholder{display:grid;height:100%;place-items:center;align-content:center;background:linear-gradient(135deg,rgba(var(--v-theme-primary),.12),rgba(var(--v-theme-primary),.035));color:rgb(var(--v-theme-primary))}.cover-placeholder span{font-size:34px;font-weight:800}.cover-placeholder small{margin-top:3px;font-size:8px;letter-spacing:.18em;opacity:.55}.media-body{display:flex;min-width:0;flex-direction:column}.media-body h3{overflow:hidden;margin:0;color:rgb(var(--v-theme-on-surface));font-size:16px;font-weight:720;text-overflow:ellipsis;white-space:nowrap}.media-body>p{display:-webkit-box;min-height:38px;margin:10px 0 9px;overflow:hidden;color:rgba(var(--v-theme-on-surface),.58);font-size:12px;line-height:1.65;-webkit-box-orient:vertical;-webkit-line-clamp:2}.meta-tags{display:flex;min-width:0;align-items:center;gap:6px;overflow:hidden}.meta-tags span{display:inline-flex;height:22px;padding:0 6px;align-items:center;gap:3px;border-radius:5px;font-size:9px;white-space:nowrap}.access-tag{background:#eef7ff;color:#3689e6;font-weight:700}.access-tag.paid{background:#e8fbfb;color:#00a5a5}.access-tag.member{background:#fff3db;color:#e29218}.category-tag{background:#edf6ff;color:#3189e9}.category-tag svg{width:12px}.plain-tag{background:rgba(var(--v-theme-on-surface),.055);color:rgba(var(--v-theme-on-surface),.52)}.media-body footer{display:flex;margin-top:auto;padding-top:10px;align-items:center;justify-content:space-between;gap:8px;color:rgba(var(--v-theme-on-surface),.48);font-size:10px}.author,.stats,.stats span{display:flex;align-items:center}.author{min-width:0;gap:6px}.publisher-avatar{overflow:hidden;background:rgba(var(--v-theme-on-surface),.07)!important;color:rgba(var(--v-theme-on-surface),.55)!important}.author-name{overflow:hidden;max-width:78px;color:rgba(var(--v-theme-on-surface),.66);font-size:10px;font-weight:500;text-overflow:ellipsis;white-space:nowrap}.author i{width:4px;height:4px;border-radius:50%;background:#21c78a}.stats{gap:9px}.stats span{gap:3px}.stats svg{width:12px;height:12px}.empty-hint{padding:45px;border-radius:14px;background:rgb(var(--v-theme-surface));color:rgba(var(--v-theme-on-surface),.5);text-align:center}@media(max-width:1050px){.media-item{grid-template-columns:145px minmax(0,1fr)}.media-cover{height:118px}}@media(max-width:820px){.media-grid{grid-template-columns:1fr}.media-item{grid-template-columns:180px minmax(0,1fr)}}@media(max-width:560px){.media-list-section{padding-bottom:46px}.section-heading h2{font-size:19px}.section-heading p{display:none}.media-item{padding:11px;grid-template-columns:112px minmax(0,1fr);gap:11px}.media-cover{height:96px}.media-body h3{font-size:14px}.media-body>p{min-height:32px;margin:6px 0;font-size:10px}.plain-tag{display:none!important}.stats span:first-child{display:none}.author time{display:none}}
</style>
