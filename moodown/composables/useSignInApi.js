import { useApiClient } from '~/composables/useApiClient'

export function useSignInApi() {
  const { request } = useApiClient()

  const fetchStatus = () => request('/signin/status', {
    auth: true,
    unwrap: true
  })

  const fetchCalendar = (year, month) => request('/signin/calendar', {
    auth: true,
    unwrap: true,
    query: { year, month }
  })

  const checkIn = () => request('/signin', {
    method: 'POST',
    auth: true,
    unwrap: true
  })

  return {
    fetchStatus,
    fetchCalendar,
    checkIn
  }
}
