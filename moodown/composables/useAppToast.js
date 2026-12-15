export function useAppToast() {
  const state = useState('app-toast', () => ({ open: false, message: '', type: 'info', id: 0 }))
  const show = (message, type = 'info') => { state.value = { open: true, message: String(message || ''), type, id: Date.now() } }
  return { toastState: readonly(state), showToast: show, toastSuccess: message => show(message, 'success'), toastError: message => show(message, 'error'), toastInfo: message => show(message, 'info'), closeToast: () => { state.value.open = false } }
}
