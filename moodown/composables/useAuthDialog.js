export function useAuthDialog() {
  const authDialogOpen = useState('auth-dialog-open', () => false)
  const authDialogMode = useState('auth-dialog-mode', () => 'login')
  const authRedirect = useState('auth-dialog-redirect', () => null)

  const openAuth = (mode = 'login', options = {}) => {
    authDialogMode.value = mode
    authRedirect.value = typeof options?.redirect === 'string' ? options.redirect : null
    authDialogOpen.value = true
  }

  return {
    authDialogOpen,
    authDialogMode,
    authRedirect,
    openLogin: options => openAuth('login', options),
    openRegister: options => openAuth('register', options),
    openResetPassword: options => openAuth('reset', options)
  }
}
