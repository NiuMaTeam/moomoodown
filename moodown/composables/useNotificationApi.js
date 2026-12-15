import { useApiClient } from '~/composables/useApiClient'

export function useNotificationApi() {
  const { request } = useApiClient()

  const fetchList = ({ page = 1, pageSize = 20, unread = 0, type } = {}) => request('/notifications', {
    auth: true,
    unwrap: true,
    query: {
      page,
      page_size: pageSize,
      unread: unread ? 1 : 0,
      ...(type ? { type } : {})
    }
  })

  const fetchUnreadCount = () => request('/notifications/unread-count', {
    auth: true,
    unwrap: true
  })

  const markRead = (payload = { all: 1 }) => request('/notifications/read', {
    method: 'POST',
    auth: true,
    unwrap: true,
    body: payload
  })

  const remove = (id) => request(`/notifications/${id}`, {
    method: 'DELETE',
    auth: true,
    unwrap: true
  })

  return {
    fetchList,
    fetchUnreadCount,
    markRead,
    remove
  }
}
