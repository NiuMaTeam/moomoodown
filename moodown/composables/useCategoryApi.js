import { useApiClient } from '~/composables/useApiClient'

export function useCategoryApi() {
  const { request } = useApiClient()

  const fetchCategories = () => request('/categories', { unwrap: true })

  const fetchCategory = slug => request(`/categories/${encodeURIComponent(slug)}`, {
    unwrap: true
  })

  const fetchCategoryResources = (slug, params = {}) => request(
    `/categories/${encodeURIComponent(slug)}/resources`,
    {
      unwrap: true,
      query: {
        page: params.page || 1,
        page_size: params.pageSize || params.page_size || 20,
        keyword: params.keyword || undefined,
        sort: params.sort || undefined
      }
    }
  )

  return { fetchCategories, fetchCategory, fetchCategoryResources }
}
