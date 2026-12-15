import { useApiClient } from '~/composables/useApiClient'

export function useTagApi() {
  const { request } = useApiClient()
  const fetchTag = slug => request(`/tags/${encodeURIComponent(slug)}`, { unwrap: true })
  const fetchTagResources = (slug, params = {}) => request(`/tags/${encodeURIComponent(slug)}/resources`, {
    unwrap: true,
    query: { page: params.page || 1, page_size: params.pageSize || 20, sort: params.sort || 'latest' }
  })
  return { fetchTag, fetchTagResources }
}
