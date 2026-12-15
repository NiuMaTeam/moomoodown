<script setup>
import { PhMoonStars, PhSparkle, PhStarFour } from '@phosphor-icons/vue'

const { transition } = useThemeMode()
const icons = [PhStarFour, PhSparkle, PhMoonStars]
const particles = Array.from({ length: 46 }, (_, index) => {
  const angle = (Math.PI * 2 * index) / 46 + (index % 3) * 0.08
  const distance = 130 + (index % 9) * 88
  return {
    icon: icons[index % icons.length],
    x: Math.cos(angle) * distance,
    y: Math.sin(angle) * distance,
    size: 7 + (index % 6) * 3,
    delay: (index % 10) * 14
  }
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="transition.active"
      :key="transition.id"
      class="theme-burst"
      :class="transition.direction"
      :style="{ '--origin-x': `${transition.x}px`, '--origin-y': `${transition.y}px` }"
      aria-hidden="true"
    >
      <span class="theme-burst-core" />
      <span class="theme-burst-ring ring-one" />
      <span class="theme-burst-ring ring-two" />
      <span
        v-for="(particle,index) in particles"
        :key="index"
        class="theme-particle"
        :style="{
          '--particle-x': `${particle.x}px`,
          '--particle-y': `${particle.y}px`,
          '--particle-size': `${particle.size}px`,
          '--particle-delay': `${particle.delay}ms`
        }"
      >
        <component :is="particle.icon" weight="fill" />
      </span>
    </div>
  </Teleport>
</template>

<style scoped>
.theme-burst {
  position: fixed;
  z-index: 9999;
  inset: 0;
  overflow: hidden;
  pointer-events: none;
}

.theme-burst-core,
.theme-burst-ring,
.theme-particle {
  position: absolute;
  top: var(--origin-y);
  left: var(--origin-x);
}

.theme-burst-core {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #f8c84b;
  box-shadow: 0 0 18px 6px rgba(248, 200, 75, .46);
}

.theme-burst-ring {
  width: 28px;
  height: 28px;
  border: 2px solid rgba(248, 200, 75, .7);
  border-radius: 50%;
}

.ring-two {
  border-color: rgba(111, 181, 255, .55);
}

.theme-particle {
  width: var(--particle-size);
  height: var(--particle-size);
  color: #f8c84b;
  filter: drop-shadow(0 0 7px rgba(248, 200, 75, .55));
}

.theme-particle:nth-child(3n) { color: #8bc7ff; }
.theme-particle:nth-child(4n) { color: #d5e9ff; }
.theme-particle:nth-child(7n) { color: #82e0cf; }
.theme-particle svg { display: block; width: 100%; height: 100%; }

.scatter .theme-burst-core { animation: core-scatter 620ms ease-out both; }
.gather .theme-burst-core { animation: core-gather 660ms ease-in both; }
.scatter .ring-one { animation: ring-scatter 720ms ease-out both; }
.scatter .ring-two { animation: ring-scatter 820ms 70ms ease-out both; }
.gather .ring-one { animation: ring-gather 720ms ease-in both; }
.gather .ring-two { animation: ring-gather 820ms ease-in both; }

.scatter .theme-particle {
  animation: scatter 820ms cubic-bezier(.16, .72, .27, 1) var(--particle-delay) both;
}

.gather .theme-particle {
  animation: gather 780ms cubic-bezier(.65, .05, .32, 1) var(--particle-delay) both;
}

@keyframes core-scatter {
  0% { opacity: 0; transform: translate(-50%, -50%) scale(.2); }
  28% { opacity: 1; transform: translate(-50%, -50%) scale(1.35); }
  100% { opacity: 0; transform: translate(-50%, -50%) scale(.5); }
}

@keyframes core-gather {
  0% { opacity: 0; transform: translate(-50%, -50%) scale(2); }
  72% { opacity: 1; }
  100% { opacity: 0; transform: translate(-50%, -50%) scale(.15); }
}

@keyframes ring-scatter {
  0% { opacity: .9; transform: translate(-50%, -50%) scale(.2); }
  100% { opacity: 0; transform: translate(-50%, -50%) scale(8); }
}

@keyframes ring-gather {
  0% { opacity: 0; transform: translate(-50%, -50%) scale(8); }
  55% { opacity: .75; }
  100% { opacity: 0; transform: translate(-50%, -50%) scale(.2); }
}

@keyframes scatter {
  0% { opacity: 0; transform: translate(-50%, -50%) scale(.1) rotate(0); }
  18% { opacity: 1; }
  72% {
    opacity: .95;
    transform: translate(calc(-50% + var(--particle-x)), calc(-50% + var(--particle-y))) scale(1) rotate(180deg);
  }
  100% {
    opacity: 0;
    transform: translate(calc(-50% + var(--particle-x)), calc(-50% + var(--particle-y))) scale(.6) rotate(230deg);
  }
}

@keyframes gather {
  0% {
    opacity: 0;
    transform: translate(calc(-50% + var(--particle-x)), calc(-50% + var(--particle-y))) scale(.6) rotate(-180deg);
  }
  18% { opacity: .95; }
  78% { opacity: 1; }
  100% { opacity: 0; transform: translate(-50%, -50%) scale(.05) rotate(0); }
}

@media (prefers-reduced-motion: reduce) {
  .theme-burst { display: none; }
}
</style>
