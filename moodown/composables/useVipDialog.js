export function useVipDialog() {
  const vipOpen = useState('vip-dialog-open', () => false)
  return {
    vipOpen,
    openVip: () => { vipOpen.value = true },
    closeVip: () => { vipOpen.value = false }
  }
}
