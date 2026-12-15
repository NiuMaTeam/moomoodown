<script setup>
const { site } = useSiteState()
const { fetchHome } = useHomeApi()
const { data: home } = await useAsyncData('home-page', () => fetchHome('home').catch(() => ({ banners: [], sections: [] })), freshAsyncDataOptions())

const slides = computed(() => (home.value?.banners || []).map(mapBannerSlide).filter(Boolean))
const modules = computed(() => {
  const sections = [...(home.value?.sections || [])]
  const hasCarousel = sections.some(section => section.config?.layout === 'carousel')
  const source = hasCarousel ? sections : [{ id: 'default-carousel', config: { layout: 'carousel' }, sort: 999999 }, ...sections]
  const grouped = []
  for (const section of source) {
    if (layoutOf(section) === 'feature_card') {
      const previous = grouped[grouped.length - 1]
      if (previous?.config?.layout === 'feature_grid') previous.sections.push(section)
      else grouped.push({ id: `feature-grid-${section.id}`, config: { layout: 'feature_grid' }, sections: [section] })
    } else grouped.push(section)
  }
  return grouped
})
const layoutOf = section => section.config?.layout
  || (section.section_type === 'categories' ? 'feature_card' : 'resource_grid')
const resourcesOf = section => (section.items || []).map(item => mapResourceCard(item.resource)).filter(Boolean)
const featuresOf = section => [mapFeatureSection(section)].filter(Boolean)
const featureGroupOf = section => (section.sections || []).map(mapFeatureSection).filter(Boolean)
const moreLinkOf = section => section.more_link || (section.category?.slug ? `/category/${section.category.slug}` : '/')

useSeoMeta({
  title: () => site.value?.seo?.title || 'Moodown',
  description: () => site.value?.seo?.description || '',
  ogTitle: () => site.value?.seo?.title || 'Moodown',
  ogDescription: () => site.value?.seo?.description || '',
  ogType: 'website'
})
</script>

<template>
  <div class="home-page">
    <template v-for="section in modules" :key="section.id">
      <HomeCarousel v-if="layoutOf(section) === 'carousel'" :slides="slides" />
      <HomeFeatureGrid v-else-if="layoutOf(section) === 'feature_grid'" :features="featureGroupOf(section)" />
      <HomeFeatureGrid v-else-if="layoutOf(section) === 'feature_card'" :features="featuresOf(section)" />
      <HomeTextList v-else-if="layoutOf(section) === 'text_list'" :section="section" />
      <HomeMediaList v-else-if="layoutOf(section) === 'media_list'" :title="section.title" :subtitle="section.subtitle" :more-link="moreLinkOf(section)" :resources="resourcesOf(section)" />
      <HomeLatest v-else :title="section.title" :subtitle="section.subtitle" :more-link="moreLinkOf(section)" :resources="resourcesOf(section)" />
    </template>
  </div>
</template>
