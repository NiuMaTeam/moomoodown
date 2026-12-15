export default defineNuxtPlugin(() => {
  const mode = useState('site-theme-mode', () => 'light')
  const saved = localStorage.getItem('moodown-theme')
  const dark = saved === 'dark'
    || (saved !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches)

  mode.value = dark ? 'dark' : 'light'
  document.documentElement.classList.toggle('moodown-dark', dark)
  document.documentElement.style.colorScheme = dark ? 'dark' : 'light'
})
