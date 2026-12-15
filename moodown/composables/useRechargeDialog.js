export function useRechargeDialog() {
  const rechargeOpen = useState('recharge-dialog-open', () => false)
  return { rechargeOpen, openRecharge: () => { rechargeOpen.value = true }, closeRecharge: () => { rechargeOpen.value = false } }
}
