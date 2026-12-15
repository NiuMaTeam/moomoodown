<script setup>
import { computed } from 'vue'
import { PhBookOpen, PhClock, PhDownloadSimple, PhEye, PhHeart, PhPackage, PhTag, PhUser } from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, default: () => ({}) },
  category: { type: Object, default: () => ({}) },
  variant: { type: String, default: 'resource' },
  coverRatio: { type: String, default: '' },
})

const categoryTitle = computed(() =>
  props.category.title || props.category.name || '资源'
)
const tags = computed(() =>
  props.item.tags?.length
    ? props.item.tags
    : [categoryTitle.value].filter(Boolean)
)
const resolvedRatio = computed(() =>
  props.coverRatio || props.item.coverRatio || props.category.coverRatio || '2 / 3'
)
const isLandscape = computed(() => {
  const [width, height] = String(resolvedRatio.value).split('/').map(value => Number(value.trim()))
  return Number.isFinite(width) && Number.isFinite(height) && width > height
})
const isSerial = computed(() => props.variant === 'serial')
const chipTone = ['primary', 'info', 'warning', 'success']
const tagTarget = tag => props.item.tagItems?.find(item => item.name === tag)?.slug
</script>

<template>
  <article
    class="resource-basic-card"
    :class="{ 'is-landscape': isLandscape, 'is-serial': isSerial }"
  >
    <div class="cover-stage">
      <div class="cover-shadow" />
      <div class="cover-frame">
        <img v-if="item.image" :src="item.image" :alt="item.title || ''">
        <PhPackage v-else weight="duotone" />
      </div>
    </div>

    <div class="resource-copy">
      <div class="eyebrow">
        <PhBookOpen v-if="isSerial" weight="duotone" />
        <PhPackage v-else weight="duotone" />
        {{ item.genre || `${categoryTitle}资源` }}
      </div>
      <h1>{{ item.title || 'MOODOWN 数字资源标题' }}</h1>
      <div class="resource-meta">
        <span><PhClock />更新于 {{ item.updatedAt || '最近' }}</span>
        <span v-if="isSerial"><PhBookOpen />{{ item.progress }}</span>
        <span><PhEye />{{ item.views ?? 0 }} 浏览</span>
        <span><PhHeart />{{ item.favorites ?? 0 }} 收藏</span>
        <span v-if="!isSerial"><PhDownloadSimple />{{ item.sales ?? 0 }} 下载</span>
      </div>
      <hr class="resource-divider">
      <div class="resource-facts">
        <div>
          <small><PhUser v-if="isSerial" /><PhTag v-else />{{ isSerial ? '作者' : '分类' }}</small>
          <strong>{{ isSerial ? (item.author || '未知') : categoryTitle }}</strong>
        </div>
        <div>
          <small><PhBookOpen v-if="isSerial" /><PhPackage v-else />{{ isSerial ? '类型' : '资源类型' }}</small>
          <strong>{{ isSerial ? categoryTitle : tags[0] }}</strong>
        </div>
        <div>
          <small><PhClock />状态</small>
          <strong>{{ item.status || '持续更新' }}</strong>
        </div>
      </div>
      <div class="tag-row">
        <component
          :is="tagTarget(tag) ? resolveComponent('NuxtLink') : 'span'"
          v-for="(tag, index) in tags"
          :key="`${tag}-${index}`"
          :to="tagTarget(tag) ? `/tag/${tagTarget(tag)}` : undefined"
          class="tag-chip"
          :data-tone="chipTone[index % 4]"
        >
          # {{ tag }}
        </component>
      </div>
      <h3>{{ isSerial ? '作品简介' : '资源简介' }}</h3>
      <p>{{ item.description || `这里展示${categoryTitle}资源的版本说明、运行环境、核心功能与使用提示。` }}</p>
    </div>
  </article>
</template>

<style scoped>
.resource-basic-card {
  display: grid;
  position: relative;
  box-sizing: border-box;
  min-height: 300px;
  margin-top: 24px;
  padding: 29px 30px 27px 286px;
  grid-template-columns: minmax(0, 1fr);
  overflow: visible !important;
  border: 1px solid rgba(var(--v-theme-on-surface), .12);
  border-radius: 16px;
  background: linear-gradient(
    135deg,
    rgb(var(--v-theme-surface)) 0%,
    rgb(var(--v-theme-surface)) 64%,
    rgba(var(--v-theme-primary), .045) 100%
  );
  color: rgb(var(--v-theme-on-surface));
  box-shadow: 0 8px 24px rgba(0, 0, 0, .08) !important;
}

.cover-stage {
  position: absolute;
  top: -24px;
  bottom: auto;
  left: 28px;
  width: 224px;
  height: 306px;
}

.cover-shadow {
  position: absolute;
  inset: 24px 8px -8px -8px;
  border-radius: 23px;
  background: linear-gradient(145deg, rgba(var(--v-theme-primary), .16), rgba(var(--v-theme-primary), .035));
  transform: rotate(-2.3deg);
}

.cover-frame {
  position: absolute;
  inset: 0;
  z-index: 1;
  overflow: hidden;
  border: 3px solid rgba(var(--v-theme-surface), .92);
  border-radius: 20px;
  background: rgba(var(--v-theme-on-surface), .06);
  box-shadow: 0 24px 48px rgba(0, 0, 0, .24), 0 5px 13px rgba(0, 0, 0, .12);
  transform: rotate(.45deg);
}

.cover-frame > img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cover-frame > svg {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 42px;
  height: 42px;
  color: rgb(var(--v-theme-primary));
  transform: translate(-50%, -50%);
}

.resource-copy {
  min-width: 0;
  align-self: center;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 6px;
  color: rgb(var(--v-theme-primary));
  font-size: 11px;
  font-weight: 750;
}

.eyebrow svg {
  width: 16px;
  height: 16px;
}

.resource-copy h1 {
  margin: 8px 0 10px;
  font-size: 25px;
  line-height: 1.38;
}

.resource-meta {
  display: flex;
  margin-bottom: 15px;
  flex-wrap: wrap;
  gap: 14px;
  color: rgba(var(--v-theme-on-surface), .56);
  font-size: 12px;
}

.resource-meta span,
.resource-facts small {
  display: flex;
  align-items: center;
  gap: 4px;
}

.resource-meta svg,
.resource-facts svg {
  width: 14px;
  height: 14px;
}

.resource-divider {
  margin: 0 0 2px;
  border: 0;
  border-top: 1px solid rgba(var(--v-theme-on-surface), .12);
}

.resource-facts {
  display: grid;
  margin: 14px 0 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.resource-facts > div {
  display: grid;
  padding: 4px 9px;
  gap: 3px;
  border-left: 2px solid rgba(var(--v-theme-primary), .25);
}

.resource-facts small {
  color: rgba(var(--v-theme-on-surface), .5);
  font-size: 10px;
}

.resource-facts strong {
  font-size: 13px;
}

.tag-row {
  display: flex;
  margin-bottom: 12px;
  flex-wrap: wrap;
  gap: 6px;
}

.tag-chip {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 12px;
  line-height: 1.6;
  background: rgba(var(--v-theme-primary), .12);
  color: rgb(var(--v-theme-primary));
}

.tag-chip[data-tone='info'] {
  background: rgba(var(--v-theme-info), .14);
  color: rgb(var(--v-theme-info));
}

.tag-chip[data-tone='warning'] {
  background: rgba(var(--v-theme-warning), .16);
  color: rgb(var(--v-theme-warning));
}

.tag-chip[data-tone='success'] {
  background: rgba(var(--v-theme-success), .14);
  color: rgb(var(--v-theme-success));
}

.resource-copy h3 {
  margin: 0 0 5px;
  font-size: 13px;
}

.resource-copy p {
  display: -webkit-box;
  overflow: hidden;
  margin: 0;
  color: rgba(var(--v-theme-on-surface), .7);
  font-size: 13px;
  line-height: 1.75;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.resource-basic-card.is-landscape {
  padding-left: 310px;
}

.is-landscape .cover-stage {
  top: 50%;
  bottom: auto;
  width: 250px;
  height: 172px;
  transform: translateY(-50%);
}

.is-landscape .cover-frame {
  inset: 0;
}

.is-landscape .cover-shadow {
  inset: 13px 7px -8px -7px;
}

.is-landscape .resource-copy p {
  -webkit-line-clamp: 2;
}

@media (max-width: 1024px) and (min-width: 701px) {
  .resource-basic-card.is-landscape {
    padding-left: 270px;
  }

  .is-landscape .cover-stage {
    width: 218px;
    height: 150px;
  }
}

@media (max-width: 700px) {
  .resource-basic-card,
  .resource-basic-card.is-landscape {
    height: auto;
    min-height: 190px;
    margin-top: 12px;
    padding: 14px 14px 16px 132px;
  }

  .cover-stage {
    top: 14px;
    bottom: auto;
    left: 14px;
    width: 100px;
    height: 142px;
    transform: none;
  }

  .cover-shadow {
    inset: 9px 2px -5px -4px;
    border-radius: 13px;
  }

  .cover-frame {
    border-width: 1px;
    border-radius: 12px;
  }

  .resource-copy h1 {
    font-size: 18px;
  }

  .resource-meta {
    gap: 7px;
    font-size: 10px;
  }

  .resource-meta span:nth-child(n + 3) {
    display: none;
  }

  .resource-facts {
    grid-template-columns: repeat(2, 1fr);
    margin: 9px 0;
  }

  .resource-facts > div:nth-child(3) {
    display: none;
  }

  .tag-row {
    margin-top: 10px;
  }

  .resource-copy p {
    font-size: 11px;
    -webkit-line-clamp: 2;
  }

  .resource-basic-card.is-landscape {
    padding-left: 132px;
  }

  .is-landscape .cover-stage {
    height: 72px;
  }

  .is-landscape .cover-shadow {
    inset: 7px 2px -4px -3px;
  }

  .is-landscape .tag-row {
    margin-top: 8px;
  }
}
</style>
