import { useApiClient } from '~/composables/useApiClient'

export function useFriendLinkApi() {
  const { request } = useApiClient()
  const fetchFriendLinks = () => request('/friend-links', { unwrap: true })
  return { fetchFriendLinks }
}
