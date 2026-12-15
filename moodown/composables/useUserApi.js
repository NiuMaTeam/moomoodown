import { useApiClient } from '~/composables/useApiClient'

export function useUserApi() {
  const { request } = useApiClient()

  const fetchOverview = () => request('/user/overview', {
    auth: true,
    unwrap: true
  })

  const fetchAssets = (type, { page = 1, pageSize = 10 } = {}) => request('/user/assets', {
    auth: true,
    unwrap: true,
    query: {
      type,
      page,
      page_size: pageSize
    }
  })

  const updateProfile = (payload) => request('/user/profile', {
    method: 'PUT',
    auth: true,
    unwrap: true,
    body: payload
  })

  const fetchOrders = ({ status = 'all', page = 1, pageSize = 10 } = {}) => request('/user/orders', {
    auth: true,
    unwrap: true,
    query: { status, page, page_size: pageSize }
  })

  const fetchVerification = () => request('/user/verification', { auth: true, unwrap: true })
  const applyVerification = payload => request('/user/verification', { method: 'POST', auth: true, unwrap: true, body: payload })
  const cancelVerification = () => request('/user/verification', { method: 'DELETE', auth: true, unwrap: true })
  const fetchPublicProfile = (id, { page = 1, pageSize = 12 } = {}) => request(`/users/${id}`, { unwrap: true, query: { page, page_size: pageSize } })
  const toggleFollow = id => request(`/users/${id}/follow`, { method: 'POST', auth: true, unwrap: true })

  /** 评论 @提及 候选用户搜索 */
  const searchUsers = (keyword, { limit = 8 } = {}) => request('/users/search', {
    unwrap: true,
    query: { keyword, limit }
  })

  return {
    fetchOverview,
    fetchAssets,
    fetchOrders,
    updateProfile,
    fetchVerification,
    applyVerification,
    cancelVerification,
    fetchPublicProfile,
    toggleFollow,
    searchUsers
  }
}
