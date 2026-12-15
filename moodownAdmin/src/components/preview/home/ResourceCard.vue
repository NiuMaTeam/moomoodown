<script setup>
import {
  PhChatCircle,
  PhEye,
  PhHeart,
  PhShoppingCartSimple
} from '@phosphor-icons/vue'

defineProps({
  resource: {
    type: Object,
    required: true
  },
  detailTo: { type: String, default: '' },
  highlight: { type: String, default: '' },
  showDescription: { type: Boolean, default: false },
  publisherMode: { type: String, default: 'identity' }
})
const placeholder = '/images/resource-placeholder.svg'
const usePlaceholder = (event) => {
  if (event.currentTarget.src.endsWith(placeholder)) return
  event.currentTarget.src = placeholder
}
</script>

<template>
  <article class="resource-card">
    <NuxtLink :to="detailTo || `/resource/${resource.slug}`" class="resource-cover">
      <img :src="resource.image || placeholder" :alt="resource.title" loading="lazy" @error="usePlaceholder">
      <span v-if="resource.badge" class="resource-badge">{{ resource.badge }}</span>
    </NuxtLink>

    <div class="resource-body">
      <NuxtLink :to="detailTo || `/resource/${resource.slug}`" :title="resource.title">
        <h3><HighlightText :text="resource.title" :keyword="highlight" /></h3>
      </NuxtLink>

      <p v-if="showDescription && resource.description" class="resource-description"><HighlightText :text="resource.description" :keyword="highlight" /></p>

      <div class="resource-tags">
        <NuxtLink
          v-for="(tag, index) in resource.tags"
          :key="tag"
          :to="resource.tagItems?.find(item => item.name === tag)?.slug ? `/tag/${resource.tagItems.find(item => item.name === tag).slug}` : (resource.categorySlug ? `/category/${resource.categorySlug}` : '/search')"
          :class="`tag-${index % 5}`"
        >
          {{ tag }}
        </NuxtLink>
      </div>

      <div v-if="publisherMode !== 'avatar' && (resource.publisher || resource.author)" class="resource-author" :class="`publisher-${publisherMode}`">
        <UserAvatarBadge :user="resource.publisher" :avatar="resource.authorAvatar" :name="resource.author" :size="20" />
        <UserIdentityLine v-if="publisherMode === 'identity'" :user="resource.publisher" :name="resource.author" size="sm" />
      </div>

      <div class="resource-footer">
        <div v-if="publisherMode === 'avatar'" class="compact-publisher">
          <UserAvatarBadge :user="resource.publisher" :avatar="resource.authorAvatar" :name="resource.author" :size="20" />
          <time>{{ resource.updatedAt }}</time>
        </div>
        <div class="resource-stats" :class="{ 'stats-right': publisherMode === 'avatar' }">
          <span title="预览"><PhEye :size="13" weight="bold" />{{ resource.views }}</span>
          <span title="评论"><PhChatCircle :size="13" weight="bold" />{{ resource.comments }}</span>
          <span title="喜欢"><PhHeart :size="13" weight="bold" />{{ resource.likes }}</span>
          <span title="购买"><PhShoppingCartSimple :size="13" weight="bold" />{{ resource.sales }}</span>
        </div>
        <time v-if="publisherMode !== 'avatar'">{{ resource.updatedAt }}</time>
      </div>
    </div>
  </article>
</template>

<style scoped lang="scss">
.resource-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid rgba(45, 51, 61, 0.07);
  border-radius: 10px;
  background: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
  box-shadow: 0 2px 8px rgba(38, 45, 57, 0.08);
  transition: transform 180ms ease, box-shadow 180ms ease;
}

.resource-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 7px 16px rgba(38, 45, 57, 0.12);
}

.resource-cover {
  position: relative;
  display: block;
  aspect-ratio: 16 / 10;
  overflow: hidden;
  background: rgba(var(--v-theme-on-surface), 0.055);
}

.resource-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 320ms ease;
}

.resource-card:hover .resource-cover img {
  transform: scale(1.04);
}

.resource-badge {
  position: absolute;
  top: 9px;
  left: 9px;
  padding: 4px 9px;
  border-radius: 10px;
  background: #3b82f6;
  color: #fff;
  font-size: 10px;
  font-weight: 800;
}

.resource-body {
  padding: 11px 12px 12px;
}

.resource-body h3 {
  display: -webkit-box;
  overflow: hidden;
  margin: 0;
  color: rgb(var(--v-theme-on-surface));
  min-height: 42px;
  font-size: 13px;
  font-weight: 750;
  letter-spacing: -0.02em;
  line-height: 1.5;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.resource-tags {
  display: flex;
  overflow: hidden;
  margin-top: 8px;
  gap: 4px;
  white-space: nowrap;
}

.resource-tags a {
  padding: 2px 6px;
  border: 1px solid #bed5ff;
  border-radius: 10px;
  background: #f3f7ff;
  color: #3976df;
  font-size: 9px;
  line-height: 1.35;
  text-decoration: none;
}

.resource-description{display:-webkit-box;min-height:34px;margin:5px 0 0;overflow:hidden;color:rgba(var(--v-theme-on-surface),.56);font-size:10px;line-height:1.65;-webkit-box-orient:vertical;-webkit-line-clamp:2}
.resource-author{display:flex;min-width:0;margin-top:9px;align-items:center;gap:6px;color:rgba(var(--v-theme-on-surface),.7);font-size:10px}.resource-author :deep(.identity-line){min-width:0}.resource-author :deep(.identity-name){max-width:72px}
.publisher-name{overflow:hidden;max-width:72px;font-size:10px;font-weight:600;text-overflow:ellipsis;white-space:nowrap}

.resource-tags .tag-1 {
  border-color: #a8e2dd;
  background: #effbf9;
  color: #159b91;
}

.resource-tags .tag-2 {
  border-color: #ffc5cf;
  background: #fff3f5;
  color: #e5546a;
}

.resource-tags .tag-3 {
  border-color: #d2c0ff;
  background: #f7f2ff;
  color: #8658d8;
}

.resource-tags .tag-4 {
  border-color: #bce7c8;
  background: #f1fbf4;
  color: #2f9c52;
}

.resource-footer {
  display: flex;
  margin-top: 10px;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  color: rgba(var(--v-theme-on-surface), .48);
}

.resource-stats {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 8px;
  color: rgba(var(--v-theme-on-surface), .52);
}

.resource-stats span {
  display: flex;
  align-items: center;
  gap: 2px;
  font-size: 9px;
}

.resource-footer time {
  flex: none;
  font-size: 9px;
  white-space: nowrap;
}
.compact-publisher{display:flex;min-width:0;align-items:center;gap:6px}.compact-publisher time{font-size:9px}.resource-stats.stats-right{margin-left:auto;justify-content:flex-end}

:global(html.moodown-dark) .resource-card {
  border-color: rgba(148, 163, 184, .2);
  background: #151d28;
}

:global(html.moodown-dark) .resource-body h3 {
  color: #f1f5f9;
}

:global(html.moodown-dark) .resource-footer,
:global(html.moodown-dark) .resource-stats,
:global(html.moodown-dark) .resource-stats span,
:global(html.moodown-dark) .resource-footer time {
  color: #94a3b8 !important;
  opacity: 1 !important;
}

:global(html.moodown-dark) .resource-stats svg {
  color: #8fa3bd !important;
  opacity: 1 !important;
}

:global(html.moodown-dark) .resource-tags a,
:global(.v-theme--dark) .resource-tags a {
  border-color: rgba(96, 165, 250, .38);
  background: rgba(59, 130, 246, .16);
  color: #93c5fd;
}

:global(html.moodown-dark) .resource-tags .tag-1,
:global(.v-theme--dark) .resource-tags .tag-1 {
  border-color: rgba(45, 212, 191, .34);
  background: rgba(20, 184, 166, .14);
  color: #5eead4;
}

:global(html.moodown-dark) .resource-tags .tag-2,
:global(.v-theme--dark) .resource-tags .tag-2 {
  border-color: rgba(251, 113, 133, .34);
  background: rgba(244, 63, 94, .14);
  color: #fda4af;
}

:global(html.moodown-dark) .resource-tags .tag-3,
:global(.v-theme--dark) .resource-tags .tag-3 {
  border-color: rgba(167, 139, 250, .36);
  background: rgba(139, 92, 246, .14);
  color: #c4b5fd;
}

:global(html.moodown-dark) .resource-tags .tag-4,
:global(.v-theme--dark) .resource-tags .tag-4 {
  border-color: rgba(74, 222, 128, .32);
  background: rgba(34, 197, 94, .13);
  color: #86efac;
}

:global(.v-theme--dark) .resource-card {
  border-color: rgba(148, 163, 184, .2);
  background: #151d28;
}

:global(.v-theme--dark) .resource-body h3 { color: #f1f5f9; }

:global(.v-theme--dark) .resource-footer,
:global(.v-theme--dark) .resource-stats,
:global(.v-theme--dark) .resource-stats span,
:global(.v-theme--dark) .resource-footer time {
  color: #94a3b8 !important;
  opacity: 1 !important;
}

:global(.v-theme--dark) .resource-stats svg {
  color: #8fa3bd !important;
  opacity: 1 !important;
}

@media (max-width: 620px) {
  .resource-card { border-radius: 11px; }
  .resource-body { padding: 8px 8px 9px; }
  .resource-body h3 {
    min-height: 34px;
    font-size: 11px;
    line-height: 1.5;
  }
  .resource-tags { margin-top: 6px; gap: 3px; }
  .resource-tags a { padding: 1px 4px; font-size: 8px; }
  .resource-footer { margin-top: 7px; gap: 4px; }
  .resource-author{margin-top:7px;font-size:9px}.resource-author :deep(.v-avatar){width:18px!important;height:18px!important}
  .resource-stats { gap: 4px; }
  .resource-stats span,
  .resource-footer time { font-size: 8px; }
  .resource-stats svg { width: 11px; height: 11px; }
  .resource-badge { top: 6px; left: 6px; padding: 3px 7px; font-size: 8px; }
}
</style>
