<script setup>
import { PhArrowRight, PhEye, PhHeart, PhSparkle } from '@phosphor-icons/vue'

defineProps({
  items: { type: Array, default: () => [] },
  category: { type: Object, required: true },
  categorySlug: { type: String, required: true }
})
const openTag = (resource, tag) => {
  const slug = resource.tagItems?.find(item => item.name === tag)?.slug
  if (slug) navigateTo(`/tag/${slug}`)
}
</script>

<template>
  <VCard v-if="items.length" class="related-panel" rounded="xl" elevation="0">
    <div class="related-heading">
      <div><PhSparkle weight="duotone" /><strong>相关推荐</strong></div>
      <NuxtLink :to="`/category/${categorySlug}`">更多 <PhArrowRight /></NuxtLink>
    </div>

    <div class="related-list">
      <NuxtLink
        v-for="resource in items"
        :key="resource.id"
        :to="resource.detailTo || `/resource/${resource.categorySlug || categorySlug}/${resource.id}`"
        class="related-item"
      >
        <VImg :src="resource.image || '/images/resource-placeholder.svg'" :alt="resource.title" cover class="related-image" />
        <div>
          <h3>{{ resource.title }}</h3>
          <div class="related-tags">
            <span v-for="tag in (resource.tags || []).slice(0, 2)" :key="tag" role="link" tabindex="0" @click.prevent.stop="openTag(resource, tag)" @keydown.enter.prevent.stop="openTag(resource, tag)">#{{ tag }}</span>
          </div>
          <p><span><PhEye />{{ resource.views }}</span><span><PhHeart />{{ resource.sales || 0 }}</span></p>
        </div>
      </NuxtLink>
    </div>
  </VCard>
</template>

<style scoped>
.related-panel{padding:17px;border:1px solid rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.related-heading,.related-heading>div,.related-heading a,.related-item,.related-item p,.related-item p span{display:flex;align-items:center}.related-heading{justify-content:space-between}.related-heading>div{gap:7px}.related-heading>div svg{color:rgb(var(--v-theme-primary))}.related-heading strong{font-size:15px}.related-heading a{gap:3px;color:rgba(var(--v-theme-on-surface),.56);font-size:11px;text-decoration:none}.related-list{display:grid;margin-top:13px;gap:6px}.related-item{padding:8px;gap:10px;border-radius:10px;color:inherit;text-decoration:none;transition:background .18s,transform .18s}.related-item:hover{transform:translateX(2px);background:rgba(var(--v-theme-on-surface),.045)}.related-image{width:86px;height:64px;flex:none;border-radius:8px;background:rgba(var(--v-theme-on-surface),.06)}.related-item>div{min-width:0}.related-item h3{display:-webkit-box;margin:0;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;color:rgb(var(--v-theme-on-surface));font-size:12px;line-height:1.5}.related-tags{display:flex;margin-top:5px;gap:6px;overflow:hidden}.related-tags span{color:rgb(var(--v-theme-primary));font-size:9px;white-space:nowrap}.related-item p{margin:6px 0 0;gap:10px;color:rgba(var(--v-theme-on-surface),.5);font-size:9px}.related-item p span{gap:3px}.related-item p svg{width:11px}
</style>
