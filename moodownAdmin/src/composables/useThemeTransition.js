import { nextTick } from 'vue'
import { useSettingsStore } from '@/stores/settings'

let activeThemeAnimation = null

export function useThemeTransition() {
  const settings = useSettingsStore()

  async function toggleThemeWithAnimation(event) {
    if (activeThemeAnimation) {
      activeThemeAnimation.cancel()
      activeThemeAnimation = null
    }

    const x = event?.clientX || window.innerWidth / 2
    const y = event?.clientY || window.innerHeight / 2
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y))
    const root = document.documentElement
    const goingDark = !settings.isDark

    root.style.setProperty('--theme-x', `${x}px`)
    root.style.setProperty('--theme-y', `${y}px`)
    root.style.setProperty('--theme-radius', `${radius}px`)

    if (!document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      settings.toggleTheme()
      return
    }

    root.classList.add('theme-switching')
    root.classList.add(goingDark ? 'theme-to-dark' : 'theme-to-light')
    const transition = document.startViewTransition(async () => {
      settings.toggleTheme()
      await nextTick()
    })

    try {
      await transition.ready
      const clipPath = [
        `circle(0 at ${x}px ${y}px)`,
        `circle(${radius}px at ${x}px ${y}px)`,
      ]
      const animation = root.animate(
        { clipPath: goingDark ? clipPath : [...clipPath].reverse() },
        {
          duration: 480,
          easing: 'ease-in-out',
          fill: 'forwards',
          pseudoElement: goingDark
            ? '::view-transition-new(root)'
            : '::view-transition-old(root)',
        },
      )
      activeThemeAnimation = animation
      await animation.finished
      await transition.finished
    } finally {
      if (activeThemeAnimation) {
        activeThemeAnimation.cancel()
        activeThemeAnimation = null
      }
      root.classList.remove('theme-switching', 'theme-to-dark', 'theme-to-light')
    }
  }

  return { toggleThemeWithAnimation }
}
