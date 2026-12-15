<script setup>
import gameCharUrl from '~/assets/game-char.png'

const nuxtLink = resolveComponent('NuxtLink')

defineProps({
  features: {
    type: Array,
    default: () => []
  }
})
</script>

<template>
  <section v-if="features.length" class="feature-section">
    <VContainer>
      <div class="feature-grid">
        <component
          v-for="feature in features"
          :key="feature.id || feature.title"
          :is="feature.to ? nuxtLink : 'div'"
          v-ripple="feature.to ? { class: 'text-white' } : false"
          :to="feature.to || undefined"
          class="feature-card"
          :class="{ 'is-static': !feature.to }"
          :style="{ backgroundColor: feature.color }"
        >
          <div class="feature-copy">
            <h2>{{ feature.title }}</h2>
            <p>{{ feature.subtitle }}</p>
          </div>

          <span class="sparkle sparkle-one" aria-hidden="true" />
          <span class="sparkle sparkle-two" aria-hidden="true" />
          <img :src="gameCharUrl" alt="" aria-hidden="true">
        </component>
      </div>
    </VContainer>
  </section>
</template>

<style scoped lang="scss">
.feature-section {
  padding: 16px 0 72px;
}

.feature-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
}

.feature-card {
  position: relative;
  height: 160px;
  overflow: hidden;
  border-radius: 16px;
  color: #fff;
  box-shadow: 0 8px 18px rgba(35, 50, 80, 0.14);
  transition: transform 200ms ease, box-shadow 200ms ease;
}

.feature-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 14px 26px rgba(35, 50, 80, 0.2);
}
.feature-card.is-static{cursor:default}.feature-card.is-static:hover{transform:none;box-shadow:0 8px 18px rgba(35,50,80,.14)}

.feature-copy {
  position: relative;
  z-index: 2;
  max-width: 64%;
  padding: 28px 0 0 24px;
  text-shadow: 0 2px 8px rgba(22, 32, 50, 0.12);
}

.feature-copy h2 {
  margin: 0;
  font-size: clamp(18px, 1.45vw, 22px);
  font-weight: 850;
  letter-spacing: -0.04em;
  white-space: nowrap;
}

.feature-copy p {
  margin: 6px 0 0;
  color: rgba(255, 255, 255, 0.9);
  font-size: 12px;
  white-space: nowrap;
}

.feature-card img {
  position: absolute;
  z-index: 1;
  right: -4px;
  bottom: -8px;
  width: 148px;
  height: 142px;
  object-fit: contain;
  object-position: right bottom;
  filter: drop-shadow(0 7px 8px rgba(24, 31, 46, 0.2));
  transition: transform 240ms ease;
}

.feature-card:hover img {
  transform: translateY(-3px) scale(1.035);
}

.sparkle {
  position: absolute;
  z-index: 2;
  display: block;
  width: 20px;
  height: 20px;
  background: rgba(255, 255, 255, 0.9);
  clip-path: polygon(50% 0,61% 39%,100% 50%,61% 61%,50% 100%,39% 61%,0 50%,39% 39%);
  filter: drop-shadow(0 1px 3px rgba(25, 35, 55, 0.14));
  pointer-events: none;
  animation: sparkle-pulse 2.2s ease-in-out infinite;
}

.sparkle-one {
  top: 31px;
  right: 132px;
}

.sparkle-two {
  top: 54px;
  right: 119px;
  width: 9px;
  height: 9px;
  animation-delay: 0.45s;
}

@keyframes sparkle-pulse {
  0%,
  100% {
    transform: scale(0.8) rotate(0deg);
    opacity: 0.55;
  }

  50% {
    transform: scale(1.15) rotate(12deg);
    opacity: 1;
  }
}

@media (max-width: 1000px) {
  .feature-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .feature-section { padding: 4px 0 46px; }
  .feature-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  .feature-card { height: 92px; border-radius: 13px; }
  .feature-copy { max-width: 70%; padding: 14px 0 0 12px; }
  .feature-copy h2 { font-size: 15px; }
  .feature-copy p {
    display: -webkit-box; overflow: hidden; margin-top: 5px; font-size: 10px;
    line-height: 1.5; white-space: normal; -webkit-box-orient: vertical; -webkit-line-clamp: 2;
  }
  .feature-card img { right: -9px; bottom: -5px; width: 88px; height: 84px; }
  .sparkle-one { top: 16px; right: 67px; width: 13px; height: 13px; }
  .sparkle-two { top: 34px; right: 61px; width: 7px; height: 7px; }
}

:global(html.moodown-dark) .sparkle {
  background: rgba(255, 255, 255, 0.82);
  filter: drop-shadow(0 0 5px rgba(255, 255, 255, 0.18));
}

@media (prefers-reduced-motion: reduce) {
  .sparkle {
    animation: none;
  }
}
</style>
