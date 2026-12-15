export function useNoticeApi() {
  const { request } = useApiClient()
  return { fetchActiveNotices: () => request('/notices/active', { auth: false, unwrap: true }) }
}
