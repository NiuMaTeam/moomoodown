export default {
  scrollBehavior(to, from, savedPosition) {
    if (import.meta.client && sessionStorage.getItem('moodown-scroll-top-on-next-route') === '1') {
      sessionStorage.removeItem('moodown-scroll-top-on-next-route')
      return { top: 0, left: 0, behavior: 'auto' }
    }
    if (savedPosition) return savedPosition
    if (to.hash) return { el: to.hash, top: 76, behavior: 'smooth' }
    const isUserWorkspace = path => path === '/user' || path.startsWith('/user/')
    if (isUserWorkspace(to.path) && isUserWorkspace(from.path)) return false
    return { top: 0, left: 0, behavior: 'auto' }
  }
}
