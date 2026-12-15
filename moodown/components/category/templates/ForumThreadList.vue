<script setup>
import { PhChatCircle, PhClock, PhEye } from '@phosphor-icons/vue'

defineProps({ items: { type: Array, required: true }, categorySlug: { type: String, required: true } })
</script>

<template>
  <VCard class="thread-list" rounded="lg" elevation="0">
    <article v-for="item in items" :key="item.id" class="thread-item">
      <div class="thread-content">
        <div class="thread-heading">
          <VChip v-if="item.badge" size="x-small" :color="item.badge === '置顶' ? 'warning' : 'primary'" variant="tonal">
            {{ item.badge }}
          </VChip>
          <NuxtLink :to="`/resource/${categorySlug}/${item.id}`">{{ item.title }}</NuxtLink>
          <span v-if="item.isNew" class="new-label">New</span>
        </div>

        <p>{{ item.description }}</p>

        <div v-if="item.attachments?.length" class="attachment-grid">
          <NuxtLink v-for="(image, index) in item.attachments.slice(0, 6)" :key="index" :to="`/resource/${categorySlug}/${item.id}`">
            <VImg :src="image" cover />
          </NuxtLink>
        </div>

        <div class="thread-footer">
          <UserAvatarBadge :user="item.publisher" :avatar="item.authorAvatar" :name="item.author" :size="22" />
          <UserIdentityLine :user="item.publisher" :name="item.author" size="sm" />
          <PhClock :size="13" />
          <span>{{ item.updatedAt }}</span>
          <VChip size="x-small" variant="outlined">{{ item.category }}</VChip>
        </div>
      </div>

      <div class="thread-stats">
        <span><PhEye :size="16" />{{ item.views }}</span>
        <span><PhChatCircle :size="16" />{{ item.comments }}</span>
      </div>
    </article>
  </VCard>
</template>

<style scoped lang="scss">
.thread-list { border: 1px solid #e4e8ee; background: rgba(255,255,255,.95); }
.thread-item { display: grid; padding: 20px 22px; grid-template-columns: minmax(0,1fr) auto; gap: 32px; border-bottom: 1px solid #edf0f4; }
.thread-item:last-child { border-bottom: 0; }
.thread-heading { display: flex; min-width: 0; align-items: center; gap: 8px; }
.thread-heading a { overflow: hidden; color: #20242c; font-size: 17px; font-weight: 650; line-height: 1.45; text-overflow: ellipsis; white-space: nowrap; }
.thread-heading a:hover { color: rgb(var(--v-theme-primary)); }
.new-label { color: #f05252; font-size: 11px; }
p { display:-webkit-box; overflow:hidden; margin:8px 0 0; color:#727c8a; font-size:13px; line-height:1.75; -webkit-box-orient:vertical; -webkit-line-clamp:2; }
.attachment-grid { display: flex; margin-top: 13px; gap: 6px; }
.attachment-grid a { display:block; width:104px; overflow:hidden; aspect-ratio:4/3; border-radius:6px; background:#edf0f4; }
.attachment-grid .v-img { height:100%; }
.thread-footer { display:flex; margin-top:14px; align-items:center; gap:7px; color:#89919d; font-size:12px; }
.thread-footer strong { color:#4e73b8; font-weight:600; }
.publisher-avatar{overflow:hidden;background:rgba(var(--v-theme-on-surface),.07)!important;color:rgba(var(--v-theme-on-surface),.55)!important}
.thread-stats { display:flex; min-width:112px; align-items:center; justify-content:flex-end; gap:18px; color:#89919d; font-size:12px; }
.thread-stats span { display:flex; align-items:center; gap:4px; }
@media(max-width:650px){
  .thread-item{padding:15px 13px;display:block}.thread-heading a{font-size:15px;line-height:1.4}p{font-size:12px;line-height:1.65;-webkit-line-clamp:2}.attachment-grid{overflow:hidden}.attachment-grid a{width:82px;flex:none}.thread-footer{font-size:11px}.thread-stats{margin-top:10px;justify-content:flex-start;font-size:11px}.thread-footer .v-chip{display:none}
}
</style>
