<script setup>
const props = defineProps({
  slides: {
    type: Array,
    default: () => []
  }
})

const activeSlide = ref(0)
let autoplayTimer

const list = computed(() => props.slides.filter(slide => slide?.image))

const goTo = (index) => {
  if (!list.value.length) return
  activeSlide.value = (index + list.value.length) % list.value.length
}

const stopAutoplay = () => {
  if (autoplayTimer) {
    window.clearInterval(autoplayTimer)
    autoplayTimer = undefined
  }
}

const startAutoplay = () => {
  stopAutoplay()
  if (list.value.length <= 1) return
  autoplayTimer = window.setInterval(() => goTo(activeSlide.value + 1), 5500)
}

watch(list, () => {
  activeSlide.value = 0
  startAutoplay()
})

onMounted(startAutoplay)
onBeforeUnmount(stopAutoplay)
</script>

<template>
  <section v-if="list.length" class="carousel-section">
    <VContainer>
      <div
        class="carousel"
        :class="{ 'is-single': list.length === 1 }"
        @mouseenter="stopAutoplay"
        @mouseleave="startAutoplay"
      >
        <TransitionGroup name="slide-fade">
          <NuxtLink
            v-for="(slide, index) in list"
            v-show="activeSlide === index"
            :key="slide.id || slide.title"
            class="carousel-slide"
            :to="slide.to || '/'"
            :external="slide.external"
            :target="slide.openTarget === '_blank' ? '_blank' : undefined"
            :rel="slide.openTarget === '_blank' ? 'noopener noreferrer' : undefined"
          >
            <img :src="slide.image" :alt="slide.title">
          </NuxtLink>
        </TransitionGroup>

        <div v-if="list.length > 1" class="carousel-dots">
          <button
            v-for="(_, index) in list"
            :key="index"
            type="button"
            :class="{ active: activeSlide === index }"
            :aria-label="`切换到第 ${index + 1} 张`"
            @click="goTo(index)"
          />
        </div>
      </div>
    </VContainer>
  </section>
</template>

<style scoped lang="scss">
.carousel-section {
  padding: 24px 0 0;
}

.carousel {
  position: relative;
  height: clamp(300px, 32vw, 370px);
  overflow: hidden;
  border-radius: 28px;
  background: #242422;
}

.carousel-slide {
  position: absolute;
  inset: 0;
}

.carousel-slide img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  animation: gentle-zoom 5.8s ease-out both;
}

.carousel-dots {
  position: absolute;
  z-index: 2;
  bottom: 28px;
  left: clamp(28px, 6vw, 78px);
  display: flex;
  gap: 7px;
}

.carousel-dots button {
  width: 8px;
  height: 8px;
  padding: 0;
  border: 0;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.42);
  cursor: pointer;
  transition: width 180ms ease, background 180ms ease;
}

.carousel-dots button.active {
  width: 28px;
  background: #3b82f6;
}

.slide-fade-enter-active,
.slide-fade-leave-active {
  transition: opacity 420ms ease;
}

.slide-fade-enter-from,
.slide-fade-leave-to {
  opacity: 0;
}

@keyframes gentle-zoom {
  from { transform: scale(1.025); }
  to { transform: scale(1); }
}

.carousel.is-single .carousel-slide img {
  animation: none;
}

@media (max-width: 600px) {
  .carousel-section { padding-top: 12px; }
  .carousel {
    height: 112px;
    border-radius: 16px;
  }
  .carousel-dots { bottom: 9px; left: 50%; transform: translateX(-50%); }
  .carousel-dots button { width: 6px; height: 6px; }
  .carousel-dots button.active { width: 20px; }
}
</style>
