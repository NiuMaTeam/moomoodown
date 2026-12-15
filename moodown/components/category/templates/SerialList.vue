<script setup>
import { PhBookOpen, PhClock, PhUser } from '@phosphor-icons/vue'
defineProps({ items: { type: Array, required: true }, coverRatio: { type: String, default: '2 / 3' }, categorySlug: { type: String, required: true } })
const openItem = (categorySlug, id) => navigateTo(`/resource/${categorySlug}/${id}`)
</script>

<template>
  <div class="serial-list">
    <article
      v-for="item in items"
      :key="item.id"
      class="serial-card"
      role="link"
      tabindex="0"
      @click="openItem(categorySlug, item.id)"
      @keydown.enter="openItem(categorySlug, item.id)"
      @keydown.space.prevent="openItem(categorySlug, item.id)"
    >
      <NuxtLink :to="`/resource/${categorySlug}/${item.id}`" class="serial-cover" :style="{ aspectRatio: coverRatio }">
        <img :src="item.image" :alt="item.title" loading="lazy">
        <span :class="{ finished: item.status === '已完结' }">{{ item.status }}</span>
      </NuxtLink>
      <div class="serial-content">
        <div class="serial-main">
          <span class="genre">{{ item.genre }}</span>
          <NuxtLink :to="`/resource/${categorySlug}/${item.id}`"><h2>{{ item.title }}</h2></NuxtLink>
          <p>{{ item.description }}</p>
        </div>
        <div class="serial-meta">
          <span><PhUser :size="14" />{{ item.author }}</span>
          <span><PhBookOpen :size="14" />{{ item.progress }}</span>
          <span><PhClock :size="14" />{{ item.updatedAt }}</span>
        </div>
        <VBtn color="primary" variant="tonal" :to="`/resource/${categorySlug}/${item.id}`">查看详情</VBtn>
      </div>
    </article>
  </div>
</template>

<style scoped lang="scss">
.serial-list { display: grid; gap: 16px; }
.serial-card { display: flex; min-height: 218px; padding: 20px; gap: 24px; border: 1px solid #e7e8eb; border-radius: 16px; background: #fff; box-shadow: 0 3px 9px rgba(28,35,48,.08); cursor:pointer; transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease; }
.serial-card:hover{border-color:rgba(var(--v-theme-primary),.3);box-shadow:0 10px 26px rgba(28,35,48,.12);transform:translateY(-1px)}.serial-card:focus-visible{outline:3px solid rgba(var(--v-theme-primary),.22);outline-offset:2px}
.serial-cover { position: relative; display: block; width: 122px; flex: none; overflow: hidden; border-radius: 10px; background: #e9ecf1; }
.serial-cover img { width: 100%; height: 100%; object-fit: cover; }
.serial-cover span { position: absolute; top: 8px; left: 8px; padding: 3px 7px; border-radius: 7px; background: #3b82f6; color: #fff; font-size: 9px; font-weight: 700; }
.serial-cover span.finished { background: #19a974; }
.serial-content { display: grid; min-width: 0; flex: 1; grid-template-columns: minmax(0,1fr) auto; grid-template-rows: 1fr auto; align-items: start; gap: 14px 30px; }
.serial-main { min-width: 0; flex: 1; }.genre { color: #3b82f6; font-size: 10px; font-weight: 700; }
h2 { margin: 6px 0 8px; font-size: 16px; font-weight: 600; }p { display:-webkit-box; overflow:hidden; margin:0; color:#555e6e; font-size:12px; line-height:1.8; -webkit-box-orient:vertical; -webkit-line-clamp:3; }
.serial-meta { display: flex; grid-column: 1; gap: 16px; color: #687181; font-size: 10px; }
.serial-meta span { display: flex; align-items: center; gap: 5px; }
.serial-content > .v-btn { align-self: center; grid-column: 2; grid-row: 1 / 3; border-radius: 7px !important; }
@media(max-width:650px){
  .serial-card{min-height:132px;padding:9px;gap:11px;border-radius:10px}.serial-cover{width:76px;border-radius:7px}
  .serial-content{display:block}.genre{font-size:9px}h2{margin:4px 0;font-size:14px}p{font-size:10px}
  .serial-meta{display:flex;min-width:0;margin-top:10px;gap:9px;font-size:9px}.serial-content>.v-btn{display:none}
}
</style>
