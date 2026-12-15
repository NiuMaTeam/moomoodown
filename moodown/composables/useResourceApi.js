import { useApiClient } from '~/composables/useApiClient'

export function useResourceApi() {
  const { request } = useApiClient()

  const fetchResources = (params = {}) => request('/resources', {
    unwrap: true,
    query: {
      page: params.page || 1,
      page_size: params.pageSize || params.page_size || 20,
      keyword: params.keyword || undefined,
      content_type: params.contentType || params.content_type || undefined,
      primary_category_id: params.primaryCategoryId || params.primary_category_id || undefined,
      featured: params.featured,
      sort: params.sort || undefined
    }
  })

  const fetchResource = id => request(`/resources/${id}`, { unwrap: true })

  const fetchChapters = id => request(`/resources/${id}/chapters`, { unwrap: true })
  const fetchChapter = id => request(`/chapters/${id}`, { unwrap: true })

  const fetchAccess = id => request(`/resources/${id}/access`, { unwrap: true })

  const issueDownloadLinks = (id, body = {}) => request(`/resources/${id}/download-links`, {
    method: 'POST',
    unwrap: true,
    body
  })

  const purchaseResource = (id, clientType = 'pc', payMethod = 'alipay') => request(`/resources/${id}/purchase`, {
    method: 'POST',
    auth: true,
    unwrap: true,
    body: { client_type: clientType, pay_method: payMethod }
  })

  const fetchHiddenContent = (id, blockId) => request(`/resources/${id}/hidden-content/${encodeURIComponent(blockId)}`, {
    auth: true,
    unwrap: true
  })

  const recordView = (id, visitorKey = '') => request(`/resources/${id}/view`, {
    method: 'POST',
    unwrap: true,
    body: visitorKey ? { visitor_key: visitorKey } : {}
  })

  const toggleLike = id => request(`/resources/${id}/like`, {
    method: 'POST',
    auth: true,
    unwrap: true
  })

  const toggleFavorite = id => request(`/resources/${id}/favorite`, {
    method: 'POST',
    auth: true,
    unwrap: true
  })

  const recordShare = (id, channel = 'share') => request(`/resources/${id}/share`, {
    method: 'POST',
    unwrap: true,
    body: { channel }
  })

  return {
    fetchResources,
    fetchResource,
    fetchChapters,
    fetchChapter,
    fetchAccess,
    issueDownloadLinks,
    purchaseResource,
    fetchHiddenContent,
    recordView,
    toggleLike,
    toggleFavorite,
    recordShare
  }
}
