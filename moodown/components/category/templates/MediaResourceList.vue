<script setup>
import { PhChatCircle, PhClock, PhEye, PhUser } from '@phosphor-icons/vue'

defineProps({ items: { type: Array, required: true }, categorySlug: { type: String, required: true } })
</script>

<template>
  <div class="media-list">
    <VCard v-for="item in items" :key="item.id" class="media-item" rounded="lg" elevation="0">
      <NuxtLink :to="`/resource/${categorySlug}/${item.id}`" class="media-cover">
        <VImg :src="item.image" :alt="item.title" cover />
      </NuxtLink>

      <div class="media-body">
        <div class="media-tags">
          <VChip v-for="tag in item.tags?.slice(0, 3)" :key="tag" :to="item.tagItems?.find(entry => entry.name === tag)?.slug ? `/tag/${item.tagItems.find(entry => entry.name === tag).slug}` : undefined" size="x-small" variant="tonal" color="primary">
            {{ tag }}
          </VChip>
        </div>
        <NuxtLink :to="`/resource/${categorySlug}/${item.id}`" class="media-title">{{ item.title }}</NuxtLink>
        <p>{{ item.description }}</p>
        <div class="media-meta">
          <span class="publisher-meta"><UserAvatarBadge :user="item.publisher" :avatar="item.authorAvatar" :name="item.author" :size="20" /><UserIdentityLine :user="item.publisher" :name="item.author" size="sm" /></span>
          <span><PhClock :size="14" />{{ item.updatedAt }}</span>
          <span><PhEye :size="14" />{{ item.views }}</span>
          <span><PhChatCircle :size="14" />{{ item.comments }}</span>
        </div>
      </div>
    </VCard>
  </div>
</template>

<style scoped lang="scss">
.media-list { display: grid; gap: 12px; }
.media-item { display: grid; padding: 14px; grid-template-columns: 210px minmax(0, 1fr); gap: 18px; border: 1px solid #e5e9ef; background: rgba(255,255,255,.94); transition: transform .2s ease, box-shadow .2s ease; }
.media-item:hover { transform: translateY(-2px); box-shadow: 0 9px 24px rgba(38,51,72,.09) !important; }
.media-cover { display: block; overflow: hidden; aspect-ratio: 16 / 9; border-radius: 8px; background: #edf0f4; }
.media-cover .v-img { height: 100%; transition: transform .35s ease; }
.media-item:hover .media-cover .v-img { transform: scale(1.035); }
.media-body { display: flex; min-width: 0; padding: 2px 0; flex-direction: column; }
.media-tags { display: flex; min-height: 20px; gap: 5px; }
.media-title { overflow: hidden; margin: 8px 0 6px; color: #20242c; font-size: 16px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
p { display: -webkit-box; overflow: hidden; margin: 0; color: #687181; font-size: 12px; line-height: 1.75; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.media-meta { display: flex; margin-top: auto; padding-top: 12px; gap: 17px; color: #8a929e; font-size: 10px; }
.media-meta span { display: flex; align-items: center; gap: 4px; }
.media-meta .publisher-meta{gap:6px}.publisher-meta :deep(.identity-name){max-width:92px}
.publisher-avatar{overflow:hidden;background:rgba(var(--v-theme-on-surface),.07)!important;color:rgba(var(--v-theme-on-surface),.55)!important}
@media(max-width:650px){
  .media-item{padding:9px;grid-template-columns:105px minmax(0,1fr);gap:10px}.media-cover{aspect-ratio:4/3}.media-tags{display:none}.media-title{margin:2px 0 5px;font-size:13px}p{font-size:10px;line-height:1.55;-webkit-line-clamp:2}.media-meta{padding-top:7px;gap:9px}.media-meta span:nth-child(1),.media-meta span:nth-child(2){display:none}
}
</style>
