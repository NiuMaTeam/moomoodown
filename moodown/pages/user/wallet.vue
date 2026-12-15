<script setup>
import { PhCoins, PhListBullets, PhMoney, PhShieldCheck, PhWallet } from '@phosphor-icons/vue'

definePageMeta({ layout: 'user-center' })

const route = useRoute()
const { fetchAccount, bindWithdrawAccount, withdraw } = useMembershipApi()
const { user, isLoggedIn, initAuth, updateProfile } = useAuthState()
const { openLogin } = useAuthDialog()
const { openRecharge } = useRechargeDialog()
const { toastSuccess, toastError } = useAppToast()
const { openSignIn } = useSignInDialog()

const data = ref(null)
const loading = ref(false)
const saving = ref(false)
const accountRefreshVersion = useState('payment-account-refresh-version', () => 0)
const allowedTabs = ['wallet', 'points', 'withdrawals', 'withdraw']
const tab = ref(allowedTabs.includes(String(route.query.tab)) ? String(route.query.tab) : 'wallet')
const currentPage = ref(1)
const pageSize = 10
const form = reactive({ account_name: '', account_no: '', amount: null, remark: '' })

const fee = computed(() => {
  const amount = Number(form.amount || 0)
  const rate = Number(data.value?.withdraw?.fee_rate || 0)
  const minimum = Number(data.value?.withdraw?.min_fee || 0)
  return amount ? Math.max(minimum, Math.round(amount * rate) / 100) : 0
})
const received = computed(() => Math.max(0, Number(form.amount || 0) - fee.value))
const walletLogs = computed(() => {
  const logs = Array.isArray(data.value?.wallet_logs) ? data.value.wallet_logs : []
  if (logs.length) return logs
  return (data.value?.payment_orders || [])
    .filter(item => item.business_type === 'recharge' || item.type === 'recharge')
    .map(item => ({
      transaction_no: item.order_no,
      business_type: 'recharge',
      change_type: Number(item.status) === 1 ? 1 : 0,
      amount: Number(item.amount || 0),
      balance_after: null,
      remark: item.subject || '支付宝充值',
      created_at: item.created_at,
      payment_status: Number(item.status)
    }))
})
const pointLogs = computed(() => data.value?.point_logs || [])
const withdrawalOrders = computed(() => data.value?.withdrawal_orders || [])
const pointBalance = computed(() => Number(data.value?.points?.balance ?? user.value?.points ?? 0))
const paginationKey = computed(() => ({ wallet: 'wallet', points: 'points', withdrawals: 'withdrawals' }[tab.value] || 'wallet'))
const pageMeta = computed(() => data.value?.pagination?.[paginationKey.value] || { page: 1, total_pages: 1, total: 0 })

const withdrawStatus = status => ({ 0: '待审核', 1: '已通过', 2: '已拒绝', 3: '已打款', 4: '已取消' }[status] || '未知')
const withdrawColor = status => ({ 0: 'warning', 1: 'info', 2: 'error', 3: 'success', 4: 'secondary' }[status] || 'secondary')
const signedAmount = item => `${Number(item.change_type) === 1 ? '+' : '-'}¥${Number(item.amount || 0).toFixed(2)}`
const signedPoints = item => `${Number(item.change_type) === 1 ? '+' : '-'}${Number(item.points || 0)}`

async function load(requestedPage = currentPage.value) {
  loading.value = true
  try {
    currentPage.value = Math.max(1, Number(requestedPage || 1))
    data.value = await fetchAccount({ page: currentPage.value, page_size: pageSize })
    if (data.value?.alipay_account) Object.assign(form, data.value.alipay_account)
    updateProfile({ balance: Number(data.value?.wallet?.balance || 0), points: pointBalance.value })
  } catch (error) {
    toastError(error?.message || '账户信息加载失败')
  } finally {
    loading.value = false
  }
}

async function changeTab(value) {
  const scrollTop = import.meta.client ? window.scrollY : 0
  tab.value = value
  currentPage.value = 1
  if (import.meta.client) {
    const url = new URL(window.location.href)
    url.searchParams.set('tab', value)
    window.history.replaceState(window.history.state, '', url)
  }
  if (value !== 'withdraw') await load(1)
  if (import.meta.client) nextTick(() => window.scrollTo({ top: scrollTop, behavior: 'auto' }))
}

async function changePage(value) {
  const scrollTop = import.meta.client ? window.scrollY : 0
  await load(value)
  if (import.meta.client) nextTick(() => window.scrollTo({ top: scrollTop, behavior: 'auto' }))
}

async function saveAccount() {
  saving.value = true
  try {
    await bindWithdrawAccount({ account_name: form.account_name, account_no: form.account_no })
    toastSuccess('支付宝账户已保存')
    await load()
  } catch (error) {
    toastError(error?.message || '保存失败')
  } finally {
    saving.value = false
  }
}

async function submitWithdraw() {
  saving.value = true
  try {
    const result = await withdraw({ amount: Number(form.amount), remark: form.remark })
    toastSuccess(`提现申请已提交，预计到账 ¥${Number(result.received_amount).toFixed(2)}`)
    form.amount = null
    form.remark = ''
    await load()
    changeTab('withdrawals')
  } catch (error) {
    toastError(error?.message || '提现申请失败')
  } finally {
    saving.value = false
  }
}

watch(() => route.query.tab, value => {
  if (allowedTabs.includes(String(value))) tab.value = String(value)
})
watch(accountRefreshVersion, value => { if (value > 0 && isLoggedIn.value) load() })
onMounted(async () => {
  initAuth()
  if (!isLoggedIn.value) return openLogin({ redirect: '/user/wallet' })
  await load()
})
useSeoMeta({ title: '账户资产' })
</script>

<template>
  <main class="asset-page">
    <VProgressLinear v-if="loading" class="loading" indeterminate rounded color="primary" />

    <section v-if="data" class="asset-cards">
      <VCard class="asset-card balance-card" rounded="xl" elevation="0" @click="changeTab('wallet')">
        <div class="asset-heading"><PhWallet weight="fill" /><span>余额</span></div>
        <div class="asset-value"><small>¥</small>{{ Number(data.wallet.balance || 0).toFixed(2) }}</div>
        <p>冻结金额 ¥{{ Number(data.wallet.frozen_balance || 0).toFixed(2) }}</p>
        <div class="asset-actions" @click.stop>
          <VBtn color="primary" variant="outlined" size="small" @click="changeTab('withdraw')">提现</VBtn>
          <VBtn color="primary" size="small" @click="openRecharge">充值</VBtn>
        </div>
      </VCard>

      <VCard class="asset-card points-card" rounded="xl" elevation="0" @click="changeTab('points')">
        <div class="asset-heading"><PhCoins weight="fill" /><span>积分</span></div>
        <div class="asset-value">{{ pointBalance }}</div>
        <p>积分可用于兑换内容与参与站内活动</p>
        <div class="asset-actions" @click.stop>
          <VBtn color="success" variant="outlined" size="small" @click="openSignIn">签到赚积分</VBtn>
          <VBtn color="success" size="small" @click="changeTab('points')">积分明细</VBtn>
        </div>
      </VCard>
    </section>

    <template v-if="data">
      <VTabs :model-value="tab" class="asset-tabs user-section-tabs" density="comfortable" show-arrows @update:model-value="changeTab">
        <VTab value="wallet"><i class="tab-icon wallet"><PhMoney /></i>余额记录</VTab>
        <VTab value="points"><i class="tab-icon points"><PhCoins /></i>积分记录</VTab>
        <VTab value="withdrawals"><i class="tab-icon records"><PhListBullets /></i>提现记录</VTab>
        <VTab value="withdraw"><i class="tab-icon withdraw"><PhShieldCheck /></i>申请提现</VTab>
      </VTabs>
      <VCard class="record-panel" rounded="xl" elevation="0">
      <VWindow :model-value="tab">
        <VWindowItem value="wallet">
          <div class="record-list">
            <div v-for="item in walletLogs" :key="item.transaction_no" class="record-row">
              <span class="record-icon wallet"><PhWallet /></span>
              <div><strong>{{ item.remark || '余额变动' }}</strong><small>{{ item.transaction_no }} · {{ item.created_at }}</small></div>
              <span class="after">{{ item.balance_after == null ? (item.payment_status === 1 ? '充值成功' : '等待支付') : `余额 ¥${Number(item.balance_after).toFixed(2)}` }}</span>
              <b :class="Number(item.change_type) === 1 ? 'income' : 'expense'">{{ item.payment_status === 0 ? `¥${Number(item.amount || 0).toFixed(2)}` : signedAmount(item) }}</b>
            </div>
            <div v-if="!walletLogs.length" class="empty-state"><PhWallet /><strong>暂无余额记录</strong><span>充值、消费或退款后会在这里生成明细</span></div>
          </div>
        </VWindowItem>

        <VWindowItem value="points">
          <div class="record-list">
            <div v-for="item in pointLogs" :key="item.transaction_no" class="record-row">
              <span class="record-icon points"><PhCoins /></span>
              <div><strong>{{ item.remark || '积分变动' }}</strong><small>{{ item.transaction_no }} · {{ item.created_at }}</small></div>
              <span class="after">剩余 {{ item.points_after }}</span>
              <b :class="Number(item.change_type) === 1 ? 'income' : 'expense'">{{ signedPoints(item) }}</b>
            </div>
            <div v-if="!pointLogs.length" class="empty-state"><PhCoins /><strong>暂无积分记录</strong><span>完成签到等任务后会在这里生成明细</span><VBtn color="success" variant="tonal" size="small" @click="openSignIn">去签到</VBtn></div>
          </div>
        </VWindowItem>

        <VWindowItem value="withdrawals">
          <div class="record-list">
            <div v-for="item in withdrawalOrders" :key="item.order_no" class="record-row">
              <span class="record-icon withdraw"><PhMoney /></span>
              <div><strong>支付宝提现</strong><small>{{ item.order_no }} · {{ item.created_at }}</small></div>
              <span class="after">到账 ¥{{ Number(item.received_amount || 0).toFixed(2) }}</span>
              <b>¥{{ Number(item.amount || 0).toFixed(2) }}</b>
              <VChip :color="withdrawColor(item.status)" variant="tonal" size="x-small">{{ withdrawStatus(item.status) }}</VChip>
            </div>
            <div v-if="!withdrawalOrders.length" class="empty-state"><PhListBullets /><strong>暂无提现记录</strong><span>提交提现申请后可在这里查看进度</span></div>
          </div>
        </VWindowItem>

        <VWindowItem value="withdraw">
          <section class="withdraw-form">
            <div v-if="!data.withdraw.enabled" class="withdraw-notice"><VIcon icon="mdi-information-outline" size="16" /><span>提现功能暂未开放，账户与收款信息仍可正常查看</span></div>
            <div class="form-heading"><div><h2>支付宝提现</h2><p>款项将发放至绑定的支付宝账户</p></div><span>可提现 ¥{{ Number(data.wallet.balance || 0).toFixed(2) }}</span></div>
            <div class="form-grid"><VTextField v-model="form.account_name" label="支付宝实名姓名" variant="outlined" density="comfortable"/><VTextField v-model="form.account_no" label="支付宝账号（手机号或邮箱）" variant="outlined" density="comfortable"/></div>
            <VBtn class="save-account" variant="tonal" size="small" :loading="saving" @click="saveAccount">保存收款账户</VBtn>
            <VDivider />
            <div class="form-grid"><VTextField v-model.number="form.amount" type="number" :label="`提现金额（最低 ¥${data.withdraw.min_amount}）`" variant="outlined" density="comfortable"/><VTextField v-model="form.remark" label="备注（选填）" variant="outlined" density="comfortable"/></div>
            <div class="withdraw-summary"><span>手续费 ¥{{ fee.toFixed(2) }}</span><span>预计到账 <b>¥{{ received.toFixed(2) }}</b></span></div>
            <VBtn color="primary" :disabled="!data.withdraw.enabled" :loading="saving" @click="submitWithdraw">提交提现申请</VBtn>
          </section>
        </VWindowItem>
      </VWindow>
      <footer v-if="tab !== 'withdraw' && Number(pageMeta.total_pages || 1) > 1" class="record-pagination">
        <span>共 {{ pageMeta.total }} 条记录</span>
        <VPagination :model-value="currentPage" :length="Number(pageMeta.total_pages || 1)" :total-visible="6" density="comfortable" @update:model-value="changePage" />
      </footer>
      </VCard>
    </template>
  </main>
</template>

<style scoped lang="scss">
.asset-page{display:grid;gap:16px}.loading{position:absolute;top:0;right:0;left:0}.asset-cards{display:grid;grid-template-columns:1fr 1fr;gap:16px}.asset-card{position:relative;min-height:142px;padding:18px 22px;border:1px solid rgba(var(--v-theme-on-surface),.08);cursor:pointer}.asset-card::after{position:absolute;right:-30px;bottom:-58px;width:150px;height:150px;border:28px solid currentColor;border-radius:50%;content:"";opacity:.035}.asset-heading{display:flex;align-items:center;gap:7px;font-size:12px;font-weight:650}.asset-heading svg{width:17px;height:17px}.balance-card .asset-heading,.balance-card .asset-value{color:#5274ee}.points-card .asset-heading,.points-card .asset-value{color:#19a65a}.asset-value{margin-top:11px;font-size:35px;font-weight:800;line-height:1}.asset-value small{margin-right:5px;font-size:13px}.asset-card p{margin:9px 0 0;color:rgba(var(--v-theme-on-surface),.5);font-size:10px}.asset-actions{position:absolute;right:20px;top:58px;display:flex;gap:7px}.asset-actions :deep(.v-btn){font-size:11px}.record-panel{min-height:400px;border:1px solid rgba(var(--v-theme-on-surface),.07)}.record-panel :deep(.v-tab){min-width:104px;font-size:12px;letter-spacing:0}.record-panel :deep(.v-tab__content){gap:6px}.record-panel :deep(.v-tab svg){width:16px;height:16px}.record-list{padding:5px 22px 18px}.record-row{display:grid;min-height:68px;padding:11px 4px;grid-template-columns:36px minmax(0,1fr) auto auto auto;align-items:center;gap:12px;border-bottom:1px solid rgba(var(--v-theme-on-surface),.07)}.record-icon{display:grid;width:32px;height:32px;place-items:center;border-radius:9px;background:rgba(82,116,238,.09);color:#5274ee}.record-icon.points{background:rgba(25,166,90,.09);color:#19a65a}.record-icon.withdraw{background:rgba(245,158,11,.1);color:#d98c08}.record-icon svg{width:17px;height:17px}.record-row>div{display:grid;gap:3px}.record-row strong{font-size:12px}.record-row small,.record-row .after{color:rgba(var(--v-theme-on-surface),.45);font-size:9px}.record-row>b{min-width:68px;font-size:13px;text-align:right}.income{color:#19a65a}.expense{color:#ef5d68}.empty-state{display:grid;min-height:320px;place-items:center;align-content:center;gap:8px;color:rgba(var(--v-theme-on-surface),.42);font-size:10px;text-align:center}.empty-state>svg{width:52px;height:52px;padding:12px;border-radius:16px;background:rgba(var(--v-theme-on-surface),.04)}.empty-state strong{color:rgba(var(--v-theme-on-surface),.62);font-size:13px}.withdraw-form{display:grid;width:100%;padding:26px;gap:15px}.withdraw-notice{display:flex;min-height:34px;padding:7px 11px;align-items:center;gap:7px;border:1px solid rgba(245,158,11,.18);border-radius:8px;background:rgba(245,158,11,.06);color:#b8790c;font-size:10px}.form-heading{display:flex;align-items:center;justify-content:space-between}.form-heading h2{margin:0;font-size:17px}.form-heading p{margin:4px 0 0;color:rgba(var(--v-theme-on-surface),.48);font-size:10px}.form-heading>span{color:#5274ee;font-size:13px;font-weight:700}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.save-account{justify-self:start}.withdraw-summary{display:flex;padding:12px 14px;justify-content:space-between;border-radius:9px;background:rgba(var(--v-theme-on-surface),.035);font-size:11px}.withdraw-summary b{color:#5274ee;font-size:15px}@media(max-width:760px){.asset-cards{grid-template-columns:1fr}.asset-actions{top:56px}.record-panel :deep(.v-slide-group__content){overflow-x:auto}.record-row{grid-template-columns:34px minmax(0,1fr) auto}.record-row .after{display:none}.record-row .v-chip{grid-column:2/-1;justify-self:start}.form-grid{grid-template-columns:1fr}}
</style>

<style scoped>
.asset-tabs{display:flex;height:auto!important;min-height:56px;padding:7px;overflow:hidden!important;border:1px solid rgba(15,23,42,.04);border-radius:11px;background:rgb(var(--v-theme-surface));box-shadow:0 5px 20px rgba(32,46,66,.04)}.asset-tabs :deep(.v-slide-group__container){min-height:42px;overflow:hidden}.asset-tabs :deep(.v-slide-group__content){align-items:center}.asset-tabs :deep(.v-tab){min-width:auto;height:42px;padding:0 15px;border-radius:8px;font-size:12px;letter-spacing:0;text-transform:none}.asset-tabs :deep(.v-tab__content){display:flex;gap:9px}.asset-tabs :deep(.v-tab-item--selected){background:rgba(var(--v-theme-primary),.08);font-weight:700}.tab-icon{display:grid;width:21px;height:21px;flex:none;place-items:center;border-radius:50%;background:#5274ee;color:#fff;font-style:normal}.tab-icon.points{background:#21b76a}.tab-icon.records{background:#f1a22f}.tab-icon.withdraw{background:#8b6fe8}.tab-icon svg{width:12px!important;height:12px!important}@media(max-width:760px){.asset-tabs :deep(.v-tab){padding:0 10px}}
.record-pagination{display:flex;min-height:62px;padding:10px 20px;align-items:center;justify-content:space-between;border-top:1px solid rgba(var(--v-theme-on-surface),.07);color:rgba(var(--v-theme-on-surface),.48);font-size:10px}.record-pagination :deep(.v-pagination__list){justify-content:flex-end}.record-pagination :deep(.v-btn){font-size:11px}@media(max-width:600px){.record-pagination{align-items:flex-start;flex-direction:column;gap:5px}.record-pagination :deep(.v-pagination){width:100%}}
.withdraw-notice{min-height:36px;padding:6px 11px;font-size:12px;line-height:1.5}.form-heading p{font-size:12px}.withdraw-form :deep(.v-field),.withdraw-form :deep(.v-label){font-size:13px}.withdraw-summary{font-size:12px}
.asset-card::after{pointer-events:none}.tab-icon{margin-right:7px!important}.asset-tabs :deep(.v-tab__content){gap:0!important}
</style>
