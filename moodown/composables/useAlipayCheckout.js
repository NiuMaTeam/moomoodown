import QRCode from 'qrcode'

export function useAlipayCheckout() {
  const dialog = useState('alipay-qr-dialog', () => ({
    open: false, qrImage: '', orderNo: '', subject: '', amount: 0,
    status: 'pending', error: ''
  }))
  const { fetchPaymentStatus, fetchAccount } = useMembershipApi()
  const { updateProfile } = useAuthState()
  const accountRefreshVersion = useState('payment-account-refresh-version', () => 0)
  let pollTimer

  const clientType = () => /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) ? 'mobile' : 'pc'

  function submitH5(html) {
    const holder = document.createElement('div')
    holder.style.display = 'none'
    holder.innerHTML = html
    document.body.appendChild(holder)
    const form = holder.querySelector('form')
    if (!form) throw new Error('支付宝支付表单生成失败')
    form.removeAttribute('target')
    form.submit()
  }

  function stopPolling() {
    if (pollTimer) window.clearTimeout(pollTimer)
    pollTimer = undefined
  }

  async function poll(orderNo) {
    stopPolling()
    const check = async () => {
      if (!dialog.value.open || dialog.value.orderNo !== orderNo) return
      try {
        const order = await fetchPaymentStatus(orderNo)
        if (Number(order?.status) === 1) {
          try {
            const account = await fetchAccount()
            const balance = Number(account?.wallet?.balance)
            if (Number.isFinite(balance)) updateProfile({ balance })
            accountRefreshVersion.value += 1
          } catch {
            // 支付已确认时，即使账户摘要刷新失败，也继续显示成功结果。
          }
          dialog.value.status = 'paid'
          stopPolling()
          return
        }
      } catch {}
      pollTimer = window.setTimeout(check, 2000)
    }
    pollTimer = window.setTimeout(check, 1500)
  }

  async function showCheckout(result, meta = {}) {
    if (result?.mode === 'h5') {
      submitH5(result.payment_html || '')
      return
    }
    if (result?.mode !== 'qr' || !result?.qr_code) throw new Error('未获取到支付宝付款二维码')
    const qrImage = await QRCode.toDataURL(result.qr_code, {
      width: 260, margin: 1, errorCorrectionLevel: 'M',
      color: { dark: '#111827', light: '#ffffff' }
    })
    dialog.value = {
      open: true, qrImage, orderNo: result.order_no,
      subject: meta.subject || '支付宝付款', amount: Number(meta.amount || result.amount || 0),
      status: 'pending', error: ''
    }
    poll(result.order_no)
  }

  function closeCheckout() {
    stopPolling()
    dialog.value.open = false
  }

  return { dialog, clientType, showCheckout, closeCheckout }
}
