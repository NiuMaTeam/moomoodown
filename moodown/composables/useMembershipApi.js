import { useApiClient } from '~/composables/useApiClient'

export function useMembershipApi() {
  const { request } = useApiClient()
  const fetchLevels = () => request('/membership-levels', { auth: false, unwrap: true })
  const purchase = (membershipLevelId, clientType = 'pc', payMethod = 'alipay') => request('/membership-orders', {
    method: 'POST', auth: true, unwrap: true,
    body: { membership_level_id: membershipLevelId, client_type: clientType, pay_method: payMethod }
  })
  const recharge = (amount, clientType = 'pc') => request('/payment/recharge', { method: 'POST', auth: true, unwrap: true, body: { amount, client_type: clientType } })
  const fetchPaymentStatus = orderNo => request(`/payment/orders/${orderNo}`, { auth: true, unwrap: true })
  const fetchAccount = (query = {}) => request('/payment/account', { auth: true, unwrap: true, query })
  const bindWithdrawAccount = body => request('/payment/withdraw-account', { method: 'PUT', auth: true, unwrap: true, body })
  const withdraw = body => request('/payment/withdrawals', { method: 'POST', auth: true, unwrap: true, body })
  return { fetchLevels, purchase, recharge, fetchPaymentStatus, fetchAccount, bindWithdrawAccount, withdraw }
}
