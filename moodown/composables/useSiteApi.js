import { useApiClient } from '~/composables/useApiClient'

export function useSiteApi() {
  const { request } = useApiClient()

  const fetchSite = () => request('/site', { unwrap: true })

  return { fetchSite }
}
