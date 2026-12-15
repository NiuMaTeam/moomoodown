import { defineStore } from 'pinia'

const dashboardTab = { title: '工作台', path: '/dashboard/workbench', fixed: true }
const storageKey = 'moodown_admin_worktabs'

function restoreOpenedTabs() {
  if (typeof window === 'undefined') return [dashboardTab]
  try {
    const saved = JSON.parse(window.localStorage.getItem(storageKey) || '{}')
    const opened = Array.isArray(saved.opened) ? saved.opened : []
    const valid = opened.filter(item => item?.path && item?.title && item.path !== '/')
    const dashboard = valid.find(item => item.path === dashboardTab.path)
    if (dashboard) Object.assign(dashboard, dashboardTab)
    else valid.unshift(dashboardTab)
    return valid.length ? valid : [dashboardTab]
  } catch {
    return [dashboardTab]
  }
}

export const useWorktabsStore = defineStore('worktabs', {
  state: () => ({ opened: restoreOpenedTabs(), refreshKey: 0 }),
  actions: {
    persistOpened() {
      if (typeof window === 'undefined') return
      window.localStorage.setItem(storageKey, JSON.stringify({ opened: this.opened }))
    },
    add(route) {
      if (!route.meta?.title || route.meta.guest) return
      const tab = { title: route.meta.title, path: route.path, fixed: route.path === dashboardTab.path }
      const index = this.opened.findIndex(item => item.path === tab.path)
      if (index === -1) this.opened.push(tab)
      else this.opened[index] = { ...this.opened[index], ...tab }
      this.persistOpened()
    },
    remove(path) { this.opened = this.opened.filter(item => item.fixed || item.path !== path); this.persistOpened() },
    removeLeft(path) {
      const index = this.opened.findIndex(item => item.path === path)
      this.opened = this.opened.filter((item, itemIndex) => item.fixed || itemIndex >= index)
      this.persistOpened()
    },
    removeRight(path) {
      const index = this.opened.findIndex(item => item.path === path)
      this.opened = this.opened.filter((item, itemIndex) => item.fixed || itemIndex <= index)
      this.persistOpened()
    },
    removeOthers(path) { this.opened = this.opened.filter(item => item.fixed || item.path === path); this.persistOpened() },
    removeAll() { this.opened = [dashboardTab]; this.persistOpened() },
    refresh() { this.refreshKey += 1 },
  },
})
