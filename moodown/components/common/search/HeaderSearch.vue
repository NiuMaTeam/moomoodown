<script setup>
import {
  PhClockCounterClockwise,
  PhMagnifyingGlass,
  PhTrash,
  PhTrendUp,
  PhX
} from '@phosphor-icons/vue'
import { mapResourceCard } from '~/utils/apiMappers'

const keyword = ref('')
const searchInput = ref(null)
const suggestions = ref([])
const suggestionLoading = ref(false)
const recentSearches = ref([])
const { isOpen: searchOpen, context, openSearch: showSearch, closeSearch } = useGlobalSearch()
const { fetchResources } = useResourceApi()
const { fetchCategoryResources } = useCategoryApi()

const hotSearches = ['独立游戏', '商业源码', '视频素材', '效率软件', '3D 模型', '网站模板', '壁纸', '轻小说']
const categories = ['游戏', '小说', '漫画', '动漫', '源码', '应用', '图片']

const openSearch = async () => {
  showSearch()
  await nextTick()
  window.setTimeout(() => searchInput.value?.focus(), 180)
}

const submitSearch = (value = keyword.value) => {
  const query = value.trim()
  if (!query) return
  recentSearches.value = [query, ...recentSearches.value.filter(item => item !== query)].slice(0, 8)
  if (import.meta.client) localStorage.setItem('moodown-search-history', JSON.stringify(recentSearches.value))
  closeSearch()
  const categoryQuery = context.value.category
    ? `&category=${encodeURIComponent(context.value.category)}`
    : ''
  navigateTo(`/search?q=${encodeURIComponent(query)}${categoryQuery}`)
}

const clearHistory = () => {
  recentSearches.value = []
  if (import.meta.client) localStorage.removeItem('moodown-search-history')
}

let suggestionTimer
watch(keyword, (value) => {
  clearTimeout(suggestionTimer)
  const query = value.trim()
  if (query.length < 2) { suggestions.value = []; return }
  suggestionTimer = setTimeout(async () => {
    suggestionLoading.value = true
    try {
      const data = context.value.category
        ? await fetchCategoryResources(context.value.category, { keyword: query, pageSize: 6 })
        : await fetchResources({ keyword: query, pageSize: 6 })
      suggestions.value = (data?.items || []).map(mapResourceCard).filter(Boolean)
    } catch { suggestions.value = [] }
    finally { suggestionLoading.value = false }
  }, 260)
})

onMounted(() => {
  try { recentSearches.value = JSON.parse(localStorage.getItem('moodown-search-history') || '[]') } catch { recentSearches.value = [] }
})

const chooseKeyword = (value) => {
  keyword.value = value
  submitSearch(value)
}
</script>

<template>
  <div class="header-search">
    <VBtn icon variant="text" aria-label="搜索资源" @click="openSearch">
      <PhMagnifyingGlass :size="22" weight="bold" />
    </VBtn>
  </div>

  <VDialog
    v-model="searchOpen"
    class="top-search-dialog"
    content-class="top-search-overlay"
    max-width="none"
    :scrim="false"
    transition="search-sheet-transition"
  >
    <VCard class="search-sheet" rounded="0" elevation="0">
      <div class="search-sheet-inner">
        <VBtn class="close-search" icon size="small" variant="tonal" aria-label="关闭搜索" @click="closeSearch">
          <PhX :size="17" />
        </VBtn>

        <p class="search-tip">{{ context.label ? `在${context.label}中搜索` : '在全部数字资源中搜索' }}</p>
        <form class="main-search-form" @submit.prevent="submitSearch()">
          <VTextField
            ref="searchInput"
            v-model="keyword"
            type="search"
            :placeholder="context.placeholder || '搜索游戏、小说、源码、图片……'"
            variant="underlined"
            density="comfortable"
            color="primary"
            clearable
            hide-details
            prepend-inner-icon="mdi-magnify"
          >
            <template #append-inner><VBtn type="submit" icon size="small" color="primary" variant="flat" aria-label="提交搜索"><PhMagnifyingGlass :size="18" weight="bold" /></VBtn></template>
          </VTextField>
        </form>

        <section v-if="keyword.trim().length >= 2" class="search-suggestions">
          <VProgressLinear v-if="suggestionLoading" indeterminate color="primary" />
          <NuxtLink v-for="item in suggestions" :key="item.id" :to="item.detailTo" @click="closeSearch">
            <VImg :src="item.image" width="42" height="42" cover rounded="lg" />
            <span><strong>{{ item.title }}</strong><small>{{ item.category || '资源' }} · {{ item.description || '查看资源详情' }}</small></span>
          </NuxtLink>
          <button v-if="!suggestionLoading" type="button" class="all-results" @click="submitSearch()">查看“{{ keyword }}”的全部结果</button>
        </section>

        <section class="search-section">
          <h2><span><PhTrendUp />热门搜索</span></h2>
          <div class="search-chips">
            <VChip
              v-for="item in hotSearches"
              :key="item"
              size="small"
              variant="flat"
              v-ripple
              @click="chooseKeyword(item)"
            >
              {{ item }}
            </VChip>
          </div>
        </section>

        <section class="search-section">
          <h2>
            <span><PhClockCounterClockwise />历史搜索</span>
            <button type="button" aria-label="清空历史" @click="clearHistory"><PhTrash :size="15" /></button>
          </h2>
          <div class="search-chips">
            <VChip
              v-for="item in recentSearches"
              :key="item"
              size="small"
              variant="flat"
              @click="chooseKeyword(item)"
            >
              {{ item }}
            </VChip>
          </div>
        </section>

        <section class="search-section category-section">
          <h2><span>推荐分类</span></h2>
          <div class="search-chips">
            <VChip
              v-for="item in categories"
              :key="item"
              size="small"
              color="primary"
              variant="tonal"
              @click="chooseKeyword(item)"
            >
              {{ item }}
            </VChip>
          </div>
        </section>
      </div>
    </VCard>
  </VDialog>
</template>

<style scoped lang="scss">
.header-search{display:flex;width:40px;height:40px;flex:0 0 40px;align-items:center;justify-content:center}.header-search :deep(.v-btn){width:40px;height:40px;min-width:40px;border-radius:10px}
.search-sheet{width:100vw;height:500px;overflow-y:auto;border:0;background:rgba(255,255,255,.88)!important;box-shadow:0 18px 34px rgba(35,48,67,.1)!important;backdrop-filter:blur(20px) saturate(1.25)}
.search-suggestions{display:grid;margin-top:10px;overflow:hidden;border:1px solid rgba(var(--v-theme-on-surface),.08);border-radius:10px;background:rgb(var(--v-theme-surface))}.search-suggestions>a{display:grid;min-height:58px;padding:8px 10px;grid-template-columns:42px minmax(0,1fr);align-items:center;gap:10px;border-bottom:1px solid rgba(var(--v-theme-on-surface),.06)}.search-suggestions>a:hover{background:rgba(var(--v-theme-primary),.05)}.search-suggestions>a>span{display:grid;min-width:0;gap:3px}.search-suggestions strong,.search-suggestions small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.search-suggestions strong{font-size:12px}.search-suggestions small{color:rgba(var(--v-theme-on-surface),.5);font-size:10px}.all-results{height:38px;border:0;background:transparent;color:rgb(var(--v-theme-primary));cursor:pointer;font-size:11px}
.search-sheet-inner{position:relative;width:min(650px,calc(100% - 36px));margin:0 auto;padding:52px 0 38px}.close-search{position:absolute;top:16px;right:-44px}.search-tip{margin:0 0 7px;color:rgb(var(--v-theme-primary));font-size:11px;text-align:center}.main-search-form{display:flex;height:48px;align-items:center;border-bottom:2px solid rgb(var(--v-theme-primary));color:#66707d;box-shadow:0 3px 0 rgba(var(--v-theme-primary),.08)}.main-search-form>span{padding-right:12px;font-size:13px}.main-search-form input{min-width:0;flex:1;border:0;outline:0;background:transparent;color:#242a33;font-size:14px}.main-search-form button,.search-section h2 button{display:grid;padding:7px;border:0;place-items:center;background:transparent;color:#717a86;cursor:pointer}.main-search-form button[type="submit"],.search-section h2 svg{color:rgb(var(--v-theme-primary))}.search-section{margin-top:24px}.search-section h2{display:flex;margin:0 0 10px;align-items:center;justify-content:space-between;color:#7c8490;font-size:13px;font-weight:500}.search-section h2 span{display:flex;align-items:center;gap:6px}.search-section h2 svg{width:16px;height:16px}.search-chips{display:flex;flex-wrap:wrap;gap:7px}.search-chips :deep(.v-chip){background:rgba(238,242,247,.92);color:#626a75}.category-section{padding-bottom:8px}
:global(.top-search-overlay){position:fixed!important;top:72px!important;right:0!important;left:0!important;width:100vw!important;max-width:none!important;margin:0!important}
:global(.top-search-dialog .v-overlay__scrim){top:72px!important;background:rgba(22,28,38,.2)!important;opacity:1!important}
:global(.search-sheet-transition-enter-active),:global(.search-sheet-transition-leave-active){transform-origin:top center;transition:transform .28s cubic-bezier(.22,.8,.28,1),opacity .2s ease}
:global(.search-sheet-transition-enter-from),:global(.search-sheet-transition-leave-to){opacity:0;transform:translateY(-22px) scaleY(.94)}
@media(max-width:1024px){.search-sheet{height:min(560px,72dvh)}.search-sheet-inner{width:calc(100% - 30px);padding-top:48px}.close-search{top:12px;right:0}.search-tip{padding-right:38px;text-align:left}.main-search-form{height:46px;padding-right:0}.search-section{margin-top:20px}.category-section{padding-bottom:22px}:global(.top-search-overlay){top:60px!important}:global(.top-search-dialog .v-overlay__scrim){top:60px!important}}
@media(max-width:1024px){.header-search{width:38px;height:38px;flex-basis:38px}.header-search :deep(.v-btn){width:38px;height:38px;min-width:38px}}
.main-search-form{height:auto;border:0;box-shadow:none;animation:search-field-in .34s cubic-bezier(.2,.8,.2,1) both}.main-search-form :deep(.v-input){width:100%}.main-search-form :deep(.v-field){min-height:52px;background:rgba(var(--v-theme-surface),.84);box-shadow:0 8px 24px rgba(40,78,135,.08);transition:box-shadow .2s ease,transform .2s ease}.main-search-form :deep(.v-field--focused){box-shadow:0 10px 30px rgba(var(--v-theme-primary),.17);transform:translateY(-1px)}.main-search-form :deep(.v-field__input){font-size:14px}.main-search-form :deep(.v-field__append-inner){padding-top:7px}@keyframes search-field-in{from{opacity:0;transform:scaleX(.88) translateY(-5px)}to{opacity:1;transform:scaleX(1) translateY(0)}}
.main-search-form :deep(.v-field__append-inner .v-btn){background:transparent!important;color:rgb(var(--v-theme-primary))!important}
.main-search-form :deep(.v-field){border-radius:0;background:transparent;box-shadow:none}.main-search-form :deep(.v-field--focused){box-shadow:none;transform:none}.main-search-form :deep(.v-field__input){min-height:46px}.main-search-form :deep(.v-field__prepend-inner),.main-search-form :deep(.v-field__append-inner){height:46px;padding-top:0;align-items:center}
:global(html.moodown-dark) .search-sheet{background:rgba(16,22,31,.92)!important;box-shadow:0 18px 38px rgba(0,0,0,.34)!important;color:rgb(var(--v-theme-on-surface))}
:global(html.moodown-dark) .main-search-form input{color:rgb(var(--v-theme-on-surface))}
:global(html.moodown-dark) .main-search-form,:global(html.moodown-dark) .main-search-form button,:global(html.moodown-dark) .search-section h2{color:rgba(var(--v-theme-on-surface),.62)}
:global(html.moodown-dark) .search-chips :deep(.v-chip){background:rgba(255,255,255,.07);color:rgba(var(--v-theme-on-surface),.74)}
:global(html.moodown-dark .top-search-dialog .v-overlay__scrim){background:rgba(0,0,0,.46)!important}
</style>
