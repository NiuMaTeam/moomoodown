const VISITOR_KEY = 'moodown-visitor-key'

function createKey() {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID().replace(/-/g, '')
  }
  return `v${Date.now().toString(36)}${Math.random().toString(36).slice(2, 12)}`
}

/** 游客浏览去重用的本地标识 */
export function useVisitorKey() {
  const getVisitorKey = () => {
    if (!import.meta.client) return ''
    let key = localStorage.getItem(VISITOR_KEY) || ''
    if (!key) {
      key = createKey().slice(0, 64)
      localStorage.setItem(VISITOR_KEY, key)
    }
    return key
  }

  return { getVisitorKey }
}
