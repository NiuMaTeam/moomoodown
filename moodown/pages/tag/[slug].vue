<script setup>
import { PhHash, PhPackage } from '@phosphor-icons/vue'
import { mapResourceCard } from '~/utils/apiMappers'

const route = useRoute()
const router = useRouter()
const { fetchTagResources } = useTagApi()
const slug = computed(() => String(route.params.slug || ''))
const page = computed(() => Math.max(1, Number(route.query.page || 1)))
const sort = computed(() => String(route.query.sort || 'latest'))

const { data, pending, error } = await useAsyncData(
  () => `tag-${slug.value}-${page.value}-${sort.value}`,
  () => fetchTagResources(slug.value, { page: page.value, pageSize: 20, sort: sort.value }),
  freshAsyncDataOptions({ watch: [slug, page, sort] })
)
if (error.value) throwPageError(error.value, '标签不存在')

const tag = computed(() => data.value?.tag || {})
const items = computed(() => (data.value?.items || []).map(mapResourceCard).filter(Boolean))
const pagination = computed(() => data.value?.pagination || { total: 0, total_pages: 1 })
const updateQuery = patch => router.push({ query: { ...route.query, ...patch, page: patch.page || undefined } })
useSeoMeta({ title: () => `#${tag.value.name || slug.value} - 标签` })
</script>

<template>
  <main class="tag-page"><VContainer>
    <header class="tag-hero">
      <div class="tag-icon" :style="tag.color ? { backgroundColor: tag.color } : {}"><PhHash weight="bold" /></div>
      <div><p>内容标签</p><h1># {{ tag.name || slug }}</h1><span>{{ tag.description || `共收录 ${pagination.total || 0} 个相关内容` }}</span></div>
      <VSelect :model-value="sort" :items="[{title:'最新发布',value:'latest'},{title:'最早发布',value:'oldest'},{title:'推荐优先',value:'featured'}]" density="compact" variant="outlined" hide-details @update:model-value="updateQuery({ sort: $event === 'latest' ? undefined : $event })" />
    </header>
    <div v-if="pending" class="tag-state"><VProgressCircular indeterminate color="primary" /></div>
    <div v-else-if="!items.length" class="tag-state"><PhPackage weight="duotone" /><span>该标签下暂时没有内容</span></div>
    <section v-else class="tag-grid"><ResourceCard v-for="item in items" :key="item.id" :resource="item" :detail-to="item.detailTo" /></section>
    <CategoryPagination v-if="Number(pagination.total_pages || 1) > 1" :page="page" :pages="Number(pagination.total_pages)" @update:page="updateQuery({ page: $event })" />
  </VContainer></main>
</template>

<style scoped>.tag-page{min-height:calc(100vh - 220px);padding:24px 0 48px}.tag-hero{display:grid;margin-bottom:22px;padding:22px 24px;grid-template-columns:auto minmax(0,1fr) 180px;align-items:center;gap:15px;border:1px solid rgba(var(--v-theme-on-surface),.09);border-radius:14px;background:rgb(var(--v-theme-surface));box-shadow:0 8px 24px rgba(30,45,68,.05)}.tag-icon{display:grid;width:52px;height:52px;place-items:center;border-radius:14px;background:rgb(var(--v-theme-primary));color:#fff}.tag-icon svg{width:25px}.tag-hero p,.tag-hero h1{margin:0}.tag-hero p{color:rgba(var(--v-theme-on-surface),.42);font-size:10px}.tag-hero h1{font-size:22px}.tag-hero span{color:rgba(var(--v-theme-on-surface),.52);font-size:11px}.tag-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.tag-state{display:grid;min-height:360px;place-items:center;align-content:center;color:rgba(var(--v-theme-on-surface),.45);gap:10px}.tag-state>svg{width:70px;height:70px}@media(max-width:900px){.tag-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:650px){.tag-hero{grid-template-columns:auto 1fr}.tag-hero>.v-input{grid-column:1/-1}.tag-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}}</style>
