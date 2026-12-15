export function useSignInDialog() {
  const signInOpen = useState('sign-in-dialog-open', () => false)
  return { signInOpen, openSignIn: () => { signInOpen.value = true }, closeSignIn: () => { signInOpen.value = false } }
}
