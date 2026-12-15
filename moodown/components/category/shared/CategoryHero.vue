<script setup>
import { PhFunnel, PhMagnifyingGlass } from '@phosphor-icons/vue'
import gameCharUrl from '~/assets/game-char.png'

const props = defineProps({
  category: { type: Object, required: true },
  count: { type: Number, default: 0 }
})

const emit = defineEmits(['openFilters'])
const { openSearch } = useGlobalSearch()

const breadcrumbs = computed(() => [
  { title: '首页', to: '/' },
  { title: '资源分类', disabled: true },
  { title: props.category.title, disabled: true }
])

const showCategorySearch = () => openSearch({
  category: props.category.slug,
  label: props.category.title,
  placeholder: searchConfig.value.placeholder
})
const searchConfig = computed(() => props.category?.listConfig?.search || {})
</script>

<template>
  <section class="category-banner">
    <div class="banner-copy">
      <VBreadcrumbs :items="breadcrumbs" class="category-breadcrumbs" density="compact" />

      <div class="heading-main">
        <h1>{{ category.title }}列表</h1>
        <span class="result-count">共找到 {{ count }} 项资源</span>
      </div>

      <div class="banner-search">
        <VBtn v-if="searchConfig.enabled !== false" type="button" variant="tonal" color="primary" class="search-action" @click="showCategorySearch">
          <PhMagnifyingGlass :size="17" />
          <span>搜索{{ category.title }}</span>
        </VBtn>
        <VBtn type="button" variant="text" class="filter-action" @click="emit('openFilters')">
          <PhFunnel :size="17" />
          <span>筛选</span>
        </VBtn>
      </div>
    </div>

    <div class="banner-decoration" aria-hidden="true">
      <span class="star star-one">✦</span>
      <span class="star star-two">✦</span>
      <img :src="gameCharUrl" alt="">
    </div>
  </section>
</template>

<style scoped lang="scss">
.category-banner {
  position: relative;
  min-height: 142px;
  padding: 16px 24px 10px;
  background: transparent;
}

.banner-copy {
  position: relative;
  z-index: 2;
  width: calc(100% - 145px);
  max-width: 860px;
}

.category-breadcrumbs {
  min-height: auto;
  margin-bottom: 7px;
  padding: 0;
  font-size: 10px;
}

.category-breadcrumbs :deep(.v-breadcrumbs-item) {
  padding: 0;
  color: #7d8694;
}

.heading-main {
  display: flex;
  align-items: baseline;
  gap: 12px;
}

h1 {
  margin: 0;
  color: #20242c;
  font-size: 21px;
  font-weight: 750;
}

.result-count {
  color: #89919d;
  font-size: 11px;
}

.banner-search {
  display: flex;
  width: max-content;
  height: 38px;
  margin-top: 12px;
  align-items: center;
  gap: 5px;
}

.banner-search :deep(.v-field) {
  height: 36px;
  background: transparent;
  box-shadow: none;
}

.banner-search :deep(.v-field__input) {
  min-height: 36px;
  padding-top: 0;
  padding-bottom: 0;
  font-size: 12px;
}

.banner-search :deep(.v-field__prepend-inner) {
  padding-top: 9px;
  color: #858d99;
}

.banner-search .v-btn {
  height: 36px;
  min-width: auto;
  padding: 0 13px;
  border-radius: 9px;
  font-size: 12px;
  font-weight: 650;
}

.filter-action {
  margin-right: 4px;
  color: #515a68;
}

.filter-action :deep(.v-btn__content) {
  gap: 4px;
}

.banner-decoration {
  position: absolute;
  z-index: 1;
  right: 24px;
  bottom: -34px;
  width: 168px;
  height: 154px;
  pointer-events: none;
}

.banner-decoration img {
  position: absolute;
  right: 0;
  bottom: 0;
  width: 152px;
  height: 148px;
  object-fit: contain;
  opacity: .76;
}

.star {
  position: absolute;
  z-index: 1;
  color: #ff83b6;
}

.star-one { top: 20px; left: 2px; font-size: 15px; }
.star-two { top: 42px; left: 21px; color: #43cfd7; font-size: 10px; }

@media (max-width: 600px) {
  .category-banner {
    min-height: 132px;
    padding: 12px 13px 8px;
  }

  .banner-copy {
    width: 100%;
    max-width: none;
  }

  .category-breadcrumbs {
    margin-bottom: 5px;
    font-size: 9px;
  }

  h1 { font-size: 17px; }
  .result-count { font-size: 10px; }

  .banner-search {
    position: relative;
    z-index: 2;
    width: max-content;
    margin-top: 12px;
  }

  .banner-decoration {
    right: 8px;
    bottom: 33px;
    width: 88px;
    height: 82px;
    opacity: .42;
  }

  .banner-decoration img {
    width: 84px;
    height: 82px;
  }

  .star { display: none; }
  .filter-action span { display: none; }
  .banner-search .filter-action { padding: 0 8px; }
}
</style>
