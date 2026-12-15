import { useApiClient } from '~/composables/useApiClient'

export function useNavigationApi() {
  const { request } = useApiClient()

  const fetchNavigations = (location = 'header') => request('/navigations', {
    unwrap: true,
    query: { location }
  })

  return { fetchNavigations }
}
