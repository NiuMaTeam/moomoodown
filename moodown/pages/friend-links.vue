<script setup>
import { PhArrowSquareOut, PhLinkSimple, PhUsersThree } from '@phosphor-icons/vue'
import { useFriendLinkApi } from '~/composables/useFriendLinkApi'
import { freshAsyncDataOptions } from '~/utils/freshAsyncData'

const { fetchFriendLinks } = useFriendLinkApi()
const { data, pending } = await useAsyncData('friend-links-page', async () => {
  try { return await fetchFriendLinks() } catch { return { items: [] } }
}, freshAsyncDataOptions())
const links = computed(() => data.value?.items || [])

useSeoMeta({ title: '友情链接', description: 'Moodown 的合作伙伴与推荐站点' })
</script>

<template>
  <main class="links-page">
    <VContainer>
      <section class="links-hero">
        <div class="hero-icon"><PhUsersThree :size="28" weight="duotone" /></div>
        <div><span>FRIEND LINKS</span><h1>友情链接</h1><p>发现值得访问的合作伙伴与优质站点。</p></div>
      </section>

      <div v-if="pending" class="loading"><VProgressCircular indeterminate color="primary" size="28" /></div>
      <section v-else-if="links.length" class="link-grid">
        <a v-for="link in links" :key="link.id" class="link-card" :href="link.url" :target="link.target || '_blank'" :rel="`${link.target === '_blank' ? 'noopener noreferrer ' : ''}${link.nofollow ? 'nofollow' : ''}`.trim()">
          <div class="link-logo"><img v-if="link.logo_url" :src="link.logo_url" alt=""><span v-else>{{ link.name.slice(0, 1) }}</span></div>
          <div class="link-copy"><strong>{{ link.name }}</strong><p>{{ link.description || '访问该站点了解更多内容' }}</p><small>{{ link.url.replace(/^https?:\/\//, '').replace(/\/$/, '') }}</small></div>
          <PhArrowSquareOut v-if="link.target === '_blank'" class="external" :size="17" />
          <PhLinkSimple v-else class="external" :size="17" />
        </a>
      </section>
      <VEmptyState v-else icon="mdi-link-variant-off" title="暂无友情链接" text="合作站点整理中，稍后再来看看吧。" />
    </VContainer>
  </main>
</template>

<style scoped lang="scss">
.links-page{min-height:60vh;padding:34px 0 68px}.links-hero{display:flex;margin-bottom:24px;padding:24px;border:1px solid rgba(var(--v-theme-primary),.12);border-radius:18px;align-items:center;gap:16px;background:linear-gradient(135deg,rgba(var(--v-theme-primary),.09),rgba(var(--v-theme-surface),.94) 58%)}.hero-icon{display:grid;width:54px;height:54px;flex:0 0 54px;border-radius:15px;background:rgba(var(--v-theme-primary),.13);color:rgb(var(--v-theme-primary));place-items:center}.links-hero span{color:rgb(var(--v-theme-primary));font-size:10px;font-weight:800;letter-spacing:.16em}.links-hero h1{margin:3px 0 4px;color:rgb(var(--v-theme-on-surface));font-size:25px}.links-hero p{margin:0;color:rgba(var(--v-theme-on-surface),.58);font-size:12px}.link-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.link-card{position:relative;display:flex;min-height:112px;padding:17px;border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));border-radius:15px;align-items:center;gap:13px;background:rgb(var(--v-theme-surface));color:inherit;transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}.link-card:hover{transform:translateY(-2px);border-color:rgba(var(--v-theme-primary),.34);box-shadow:0 12px 28px rgba(20,34,55,.08)}.link-logo{display:grid;width:50px;height:50px;flex:0 0 50px;overflow:hidden;border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));border-radius:13px;background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary));font-size:18px;font-weight:700;place-items:center}.link-logo img{width:100%;height:100%;padding:5px;object-fit:contain}.link-copy{display:grid;min-width:0;gap:4px}.link-copy strong{overflow:hidden;color:rgb(var(--v-theme-on-surface));font-size:14px;text-overflow:ellipsis;white-space:nowrap}.link-copy p{display:-webkit-box;overflow:hidden;margin:0;color:rgba(var(--v-theme-on-surface),.57);font-size:11px;line-height:1.5;-webkit-box-orient:vertical;-webkit-line-clamp:2}.link-copy small{overflow:hidden;color:rgba(var(--v-theme-on-surface),.4);font-size:10px;text-overflow:ellipsis;white-space:nowrap}.external{position:absolute;top:13px;right:13px;color:rgba(var(--v-theme-on-surface),.28)}.loading{display:grid;min-height:260px;place-items:center}@media(max-width:900px){.link-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.links-page{padding:20px 0 48px}.links-hero{padding:18px}.link-grid{grid-template-columns:1fr}.link-card{min-height:100px}}
</style>
