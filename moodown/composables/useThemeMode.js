import { nextTick } from 'vue'

let activeThemeAnimation = null

export function useThemeMode() {
  const mode = useState('site-theme-mode', () => 'light')
  // SSR 注入的状态默认是 light，但首屏脚本可能已根据 localStorage 切到 dark。
  // 在组件创建阶段立即同步，不能等 onMounted，否则懒加载页面会先拿到浅色 Vuetify 变量。
  if (import.meta.client) {
    const saved = localStorage.getItem('moodown-theme')
    const dark = saved === 'dark'
      || (saved !== 'light' && document.documentElement.classList.contains('moodown-dark'))
    mode.value = dark ? 'dark' : 'light'
  }
  const transition = useState('site-theme-transition', () => ({
    active: false,
    direction: 'scatter',
    x: 0,
    y: 0,
    id: 0
  }))

  const isDark = computed(() => mode.value === 'dark')
  const vuetifyTheme = computed(() => isDark.value ? 'moodownDark' : 'moodownLight')

  const applyBodyClass = () => {
    if (!import.meta.client) return
    document.documentElement.classList.toggle('moodown-dark', isDark.value)
    document.documentElement.style.colorScheme = isDark.value ? 'dark' : 'light'
  }

  const disableTransitions = () => {
    document.getElementById('moodown-disable-theme-transitions')?.remove()
    const style = document.createElement('style')
    style.id = 'moodown-disable-theme-transitions'
    style.textContent = `
      *, *::before, *::after {
        transition: none !important;
      }
    `
    document.head.appendChild(style)
  }

  const enableTransitions = () => {
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        document.getElementById('moodown-disable-theme-transitions')?.remove()
      })
    })
  }

  const commitTheme = (nextDark, suppressTransitions = true) => {
    if (suppressTransitions) disableTransitions()
    mode.value = nextDark ? 'dark' : 'light'
    localStorage.setItem('moodown-theme', mode.value)
    applyBodyClass()
    if (suppressTransitions) enableTransitions()
  }

  const toggleTheme = async (event) => {
    if (!import.meta.client || transition.value.active) return
    const rect = event?.currentTarget?.getBoundingClientRect?.()
    const nextDark = !isDark.value
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    const x = event?.clientX || (rect ? rect.left + rect.width / 2 : window.innerWidth - 80)
    const y = event?.clientY || (rect ? rect.top + rect.height / 2 : 36)
    const radius = Math.hypot(
      Math.max(x, window.innerWidth - x),
      Math.max(y, window.innerHeight - y)
    )

    if (reduceMotion) {
      commitTheme(nextDark)
      return
    }

    transition.value = {
      active: true,
      direction: nextDark ? 'scatter' : 'gather',
      x,
      y,
      id: Date.now()
    }

    window.setTimeout(() => {
      transition.value = { ...transition.value, active: false }
    }, 920)

    if (!document.startViewTransition) {
      window.setTimeout(() => commitTheme(nextDark), nextDark ? 380 : 480)
      return
    }

    if (activeThemeAnimation) {
      activeThemeAnimation.cancel()
      activeThemeAnimation = null
    }

    const root = document.documentElement
    root.style.setProperty('--theme-x', `${x}px`)
    root.style.setProperty('--theme-y', `${y}px`)
    root.style.setProperty('--theme-radius', `${radius}px`)
    root.classList.add('theme-switching', nextDark ? 'theme-to-dark' : 'theme-to-light')

    const viewTransition = document.startViewTransition(async () => {
      commitTheme(nextDark, false)
      await nextTick()
    })

    try {
      await viewTransition.ready
      const clipPath = [`circle(0 at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`]
      activeThemeAnimation = root.animate(
        { clipPath: nextDark ? clipPath : [...clipPath].reverse() },
        {
          duration: 480,
          easing: 'ease-in-out',
          fill: 'forwards',
          pseudoElement: nextDark ? '::view-transition-new(root)' : '::view-transition-old(root)'
        }
      )
      await activeThemeAnimation.finished
      await viewTransition.finished
    } finally {
      activeThemeAnimation?.cancel()
      activeThemeAnimation = null
      root.classList.remove('theme-switching', 'theme-to-dark', 'theme-to-light')
    }
  }

  onMounted(() => {
    const saved = localStorage.getItem('moodown-theme')
    if (saved === 'dark' || saved === 'light') mode.value = saved
    else if (window.matchMedia('(prefers-color-scheme: dark)').matches) mode.value = 'dark'
    applyBodyClass()
  })

  return { mode, isDark, vuetifyTheme, transition, toggleTheme }
}
