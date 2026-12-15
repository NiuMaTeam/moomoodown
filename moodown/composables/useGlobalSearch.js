export const useGlobalSearch = () => {
  const isOpen = useState('global-search-open', () => false)
  const context = useState('global-search-context', () => ({ category: '', label: '', placeholder: '' }))

  const openSearch = (options = {}) => {
    context.value = {
      category: options.category || '',
      label: options.label || '',
      placeholder: options.placeholder || ''
    }
    isOpen.value = true
  }

  const closeSearch = () => {
    isOpen.value = false
  }

  return { isOpen, context, openSearch, closeSearch }
}
