<script setup>
import {
  PhArchive,
  PhBookOpenText,
  PhBracketsCurly,
  PhCloudArrowDown,
  PhCode,
  PhCube,
  PhFile,
  PhFileImage,
  PhFilmSlate,
  PhGameController,
  PhHeadphones,
  PhImages,
  PhPackage,
  PhPuzzlePiece,
  PhRocketLaunch,
  PhTerminalWindow
} from '@phosphor-icons/vue'
import logoUrl from '~/assets/logo.png'

const icons = [
  PhGameController,
  PhBookOpenText,
  PhFilmSlate,
  PhCode,
  PhArchive,
  PhHeadphones,
  PhFileImage,
  PhCube,
  PhPuzzlePiece,
  PhTerminalWindow,
  PhImages,
  PhPackage,
  PhBracketsCurly,
  PhFile,
  PhCloudArrowDown,
  PhRocketLaunch
]

const makeLane = (offset, step) => {
  const ordered = Array.from(
    { length: icons.length },
    (_, index) => icons[(offset + index * step) % icons.length]
  )
  return [...ordered, ...ordered]
}

const lanes = [
  makeLane(0, 5),
  makeLane(7, 3),
  makeLane(11, 7),
  makeLane(2, 9),
  makeLane(13, 11),
  makeLane(5, 13),
  makeLane(9, 15)
]
</script>

<template>
  <div class="global-loader" role="status" aria-label="页面加载中" aria-live="polite">
    <div class="icon-field" aria-hidden="true">
      <div
        v-for="(lane, laneIndex) in lanes"
        :key="laneIndex"
        class="icon-lane"
        :class="`icon-lane--${laneIndex + 1}`"
      >
        <div v-for="copy in 2" :key="copy" class="icon-sequence">
          <div
            v-for="(icon, iconIndex) in lane"
            :key="`${copy}-${iconIndex}`"
            class="resource-icon"
          >
            <component :is="icon" :size="48" weight="bold" />
          </div>
        </div>
      </div>
    </div>

    <div class="loader-shade" aria-hidden="true" />

    <div class="loader-center">
      <img class="loading-logo" :src="logoUrl" alt="Moodown">
      <VProgressLinear
        color="primary"
        bg-color="secondary"
        :bg-opacity="0.2"
        height="4"
        indeterminate
        rounded
      />
    </div>
  </div>
</template>

<style scoped lang="scss">
.global-loader {
  --loader-background: 246, 247, 251;
  --loader-foreground: 32, 39, 51;
  position: fixed;
  z-index: 9999;
  inset: 0;
  display: grid;
  overflow: hidden;
  place-items: center;
  isolation: isolate;
  background: rgb(var(--loader-background));
}

:global(html.moodown-dark .global-loader) {
  --loader-background: 13, 17, 24;
  --loader-foreground: 232, 237, 244;
}

.icon-field {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 190vmax;
  height: 150vmax;
  transform: translate(-50%, -50%) rotate(-28deg);
  opacity: 0.78;
}

.icon-lane {
  position: absolute;
  left: -10%;
  display: flex;
  width: max-content;
  transform: translateX(-50%);
  animation: icon-flow 38s linear infinite;
  will-change: transform;
}

.icon-lane--1 { top: 19%; }
.icon-lane--2 { top: 29.5%; animation-duration: 46s; animation-delay: -17s; }
.icon-lane--3 { top: 39%; animation-duration: 42s; animation-delay: -31s; }
.icon-lane--4 { top: 50.5%; animation-duration: 50s; animation-delay: -8s; }
.icon-lane--5 { top: 59.5%; animation-duration: 44s; animation-delay: -26s; }
.icon-lane--6 { top: 71%; animation-duration: 48s; animation-delay: -38s; }
.icon-lane--7 { top: 81%; animation-duration: 40s; animation-delay: -13s; }

.icon-sequence {
  display: flex;
  flex: none;
}

.resource-icon {
  display: grid;
  width: clamp(58px, 5vw, 76px);
  aspect-ratio: 1;
  flex: none;
  margin-right: 18px;
  place-items: center;
  color: rgba(var(--loader-foreground), 0.62);
}

.resource-icon:nth-child(5n + 1) { margin-right: 30px; }
.resource-icon:nth-child(7n + 2) { margin-right: 12px; }
.resource-icon:nth-child(9n + 4) { margin-right: 38px; }
.resource-icon:nth-child(11n + 7) { margin-right: 24px; }

.loader-shade {
  position: absolute;
  z-index: 1;
  inset: 0;
  background:
    radial-gradient(circle at center, rgba(var(--loader-background), 0.99) 0 13%, rgba(var(--loader-background), 0.84) 25%, rgba(var(--loader-background), 0.1) 58%),
    linear-gradient(90deg, rgba(var(--loader-background), 0.58), transparent 22% 78%, rgba(var(--loader-background), 0.58));
}

.loader-center {
  position: relative;
  z-index: 2;
  display: flex;
  width: min(64vw, 240px);
  flex-direction: column;
  align-items: center;
  gap: 24px;
}

.loading-logo {
  display: block;
  width: clamp(72px, 9vw, 104px);
  height: clamp(72px, 9vw, 104px);
  object-fit: contain;
}

@keyframes icon-flow {
  to { transform: translateX(0); }
}

@media (max-width: 600px) {
  .icon-field {
    width: 250vmax;
    height: 190vmax;
  }

  .resource-icon {
    width: 58px;
    margin-right: 14px;
  }

  .resource-icon:nth-child(5n + 1) { margin-right: 24px; }
  .resource-icon:nth-child(7n + 2) { margin-right: 8px; }
  .resource-icon:nth-child(9n + 4) { margin-right: 30px; }
  .resource-icon:nth-child(11n + 7) { margin-right: 18px; }

  .resource-icon :deep(svg) {
    width: 36px;
    height: 36px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .icon-lane {
    animation-play-state: paused;
  }
}
</style>
