<script setup>
import { PhChatCircle, PhClock, PhEye } from '@phosphor-icons/vue'

defineProps({
  items: { type: Array, required: true },
  categorySlug: { type: String, required: true }
})
</script>

<template>
  <VCard class="text-list" rounded="lg" elevation="0">
    <div class="text-list-head">
      <span>主题</span>
      <span>作者 / 时间</span>
      <span>浏览 / 回复</span>
    </div>

    <article v-for="item in items" :key="item.id" class="text-row">
      <div class="text-subject">
        <VChip
          v-if="item.badge"
          size="x-small"
          :color="item.badge === '置顶' ? 'warning' : 'primary'"
          variant="tonal"
        >
          {{ item.badge }}
        </VChip>
        <div>
          <NuxtLink :to="item.detailTo || `/resource/${categorySlug}/${item.id}`">
            {{ item.title }}
          </NuxtLink>
          <p v-if="item.description">{{ item.description }}</p>
        </div>
      </div>

      <div class="text-author">
        <div class="text-author-name"><UserAvatarBadge :user="item.publisher" :avatar="item.authorAvatar" :name="item.author" :size="20" /><UserIdentityLine :user="item.publisher" :name="item.author" size="sm" /></div>
        <span><PhClock :size="12" />{{ item.updatedAt }}</span>
      </div>

      <div class="text-stats">
        <span><PhEye :size="13" />{{ item.views }}</span>
        <span><PhChatCircle :size="13" />{{ item.comments }}</span>
      </div>
    </article>
  </VCard>
</template>

<style scoped lang="scss">
.text-list {
  border: 1px solid #e4e8ee;
  background: rgba(255, 255, 255, .96);
}

.text-list-head,
.text-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 150px 105px;
  align-items: center;
}

.text-list-head {
  min-height: 42px;
  padding: 0 20px;
  border-bottom: 1px solid #e5e9ef;
  background: #f8f9fb;
  color: #858e9b;
  font-size: 12px;
}

.text-list-head span:last-child { text-align: right; }

.text-row {
  min-height: 76px;
  padding: 12px 20px;
  border-bottom: 1px solid #edf0f4;
  transition: background-color .18s ease, transform .18s ease;
}

.text-row:last-child { border-bottom: 0; }

.text-row:hover {
  background: #f4f8ff;
}

.text-subject {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 9px;
}

.text-subject > div { min-width: 0; }

.text-subject a {
  display: block;
  overflow: hidden;
  color: #252a32;
  font-size: 15px;
  font-weight: 650;
  line-height: 1.5;
  text-overflow: ellipsis;
  white-space: nowrap;
  transition: color .18s ease;
}

.text-subject a:hover { color: rgb(var(--v-theme-primary)); }

p {
  overflow: hidden;
  margin: 5px 0 0;
  color: #89929f;
  font-size: 12px;
  line-height: 1.5;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.text-author {
  display: flex;
  flex-direction: column;
  gap: 5px;
  font-size: 12px;
}

.text-author-name{display:flex;min-width:0;align-items:center;gap:6px;color:#586274;font-size:11px}.text-author-name :deep(.identity-name){max-width:88px}
.publisher-avatar{overflow:hidden;background:rgba(var(--v-theme-on-surface),.07)!important;color:rgba(var(--v-theme-on-surface),.55)!important}

.text-author span,
.text-stats span {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #969da7;
}

.text-stats {
  display: flex;
  justify-content: flex-end;
  gap: 14px;
  font-size: 12px;
}

@media (max-width: 650px) {
  .text-list-head { display: none; }

  .text-row {
    min-height: 68px;
    padding: 11px 13px;
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .text-author { display: none; }
  .text-subject a { font-size: 14px; }

  .text-stats {
    margin-left: 10px;
    flex-direction: column;
    gap: 4px;
    font-size: 11px;
  }

  p {
    max-width: 230px;
    font-size: 11px;
  }
}
</style>
