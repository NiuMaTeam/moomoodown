import { useAuthStore } from '@/stores/auth'

const routeCapabilities = [
  [/^\/dashboard\//, 'dashboard.view'],
  [/^\/resources\/publish$/, 'resource.create'],
  [/^\/resources\/review$/, 'resource.review'],
  [/^\/resources\/[^/]+\/chapters$/, 'resource.chapter.manage'],
  [/^\/resources\/[^/]+\/edit$/, 'resource.edit'],
  [/^\/resources(?:\/|$)/, 'resource.view'],
  [/^\/categories(?:\/|$)/, 'category.manage'], [/^\/files(?:\/|$)/, 'file.manage'],
  [/^\/templates\//, 'template.manage'], [/^\/orders(?:\/|$)/, 'order.view'],
  [/^\/comments\/settings$/, 'comment.settings'], [/^\/comments(?:\/|$)/, 'comment.manage'],
  [/^\/banners(?:\/|$)/, 'banner.manage'], [/^\/home-sections(?:\/|$)/, 'home.manage'],
  [/^\/friend-links(?:\/|$)/, 'home.manage'], [/^\/notices(?:\/|$)/, 'home.manage'],
  [/^\/page-builder\/home$/, 'home.manage'], [/^\/users(?:\/|$)/, 'user.view'],
  [/^\/membership\//, 'membership.manage'], [/^\/settings\/payment$/, 'setting.payment'],
  [/^\/settings\/items$/, 'setting.system'], [/^\/settings\/account-bind$/, 'setting.system'],
  [/^\/settings\/roles$/, 'role.manage'],
  [/^\/settings$/, 'setting.site'], [/^\/navigations(?:\/|$)/, 'navigation.manage'],
]

const capabilityForPath = path => routeCapabilities.find(([pattern]) => pattern.test(path))?.[1]

export function setupRouterGuards(router) {
  router.beforeEach((to) => {
    const auth = useAuthStore()
    document.title = `${to.meta?.title || '管理后台'} · MOODOWN`

    if (to.meta?.guest) {
      if (auth.isAuthenticated && to.name === 'login') return { name: 'dashboard' }
      return true
    }

    if (to.meta?.requiresAuth && !auth.isAuthenticated) {
      return {
        name: 'login',
        query: { redirect: to.fullPath },
      }
    }

    const capability = capabilityForPath(to.path)
    if (to.meta?.requiresAuth && capability && !auth.can(capability)) {
      if (auth.can('dashboard.view')) return { name: 'dashboard', query: { denied: capability } }
      return false
    }

    return true
  })
}
