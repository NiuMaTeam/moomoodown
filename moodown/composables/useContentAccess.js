export const useContentAccess = () => {
  const purchases = useState('content-purchases', () => [])
  const initialized = useState('content-purchases-initialized', () => false)

  const initPurchases = () => {
    if (!import.meta.client || initialized.value) return
    initialized.value = true
    try {
      purchases.value = JSON.parse(localStorage.getItem('moodown-content-purchases') || '[]')
    } catch {
      purchases.value = []
    }
  }

  const contentKey = (category, resourceId, contentIndex) => `${category}:${resourceId}:${contentIndex}`
  const bundleKey = (category, resourceId) => `${category}:${resourceId}:all`

  const hasPurchased = (category, resourceId, contentIndex) => {
    return purchases.value.includes(contentKey(category, resourceId, contentIndex))
      || purchases.value.includes(bundleKey(category, resourceId))
  }

  const purchase = (category, resourceId, contentIndex, mode = 'single') => {
    const key = mode === 'bundle'
      ? bundleKey(category, resourceId)
      : contentKey(category, resourceId, contentIndex)
    if (!purchases.value.includes(key)) purchases.value.push(key)
    if (import.meta.client) {
      localStorage.setItem('moodown-content-purchases', JSON.stringify(purchases.value))
    }
  }

  return { purchases, initPurchases, hasPurchased, purchase }
}
