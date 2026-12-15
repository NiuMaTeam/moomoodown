import { useApiClient } from '~/composables/useApiClient'

export function useHomeApi() {
  const { request } = useApiClient()

  const fetchHome = (position = 'home') => request('/home', {
    unwrap: true,
    query: { position }
  })

  return { fetchHome }
}
