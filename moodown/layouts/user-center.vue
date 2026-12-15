<script setup>
import { EMPTY_ORDERS, EMPTY_STATS } from '~/utils/userCenter'
const { ensureSite, site } = useSiteState()
const { user, isLoggedIn, initAuth, updateProfile } = useAuthState()
const { openLogin, authDialogOpen } = useAuthDialog()
const { rechargeOpen } = useRechargeDialog()
const { vipOpen } = useVipDialog()
const { signInOpen } = useSignInDialog()
const alipayDialog = useState('alipay-qr-dialog', () => ({ open: false }))
const { fetchOverview } = useUserApi()
const stats = ref({ ...EMPTY_STATS }), orders = ref({ ...EMPTY_ORDERS }), unreadCount = ref(0), loading = ref(false)
await ensureSite()
useHead({ link: computed(() => site.value?.favicon?.url ? [{ rel: 'icon', href: site.value.favicon.url }] : []) })
async function loadSidebar(){if(!isLoggedIn.value||loading.value)return;loading.value=true;try{const overview=await fetchOverview();if(overview?.user)updateProfile(overview.user);stats.value={...EMPTY_STATS,...(overview?.stats||{})};orders.value={...EMPTY_ORDERS,...(overview?.orders||{})};unreadCount.value=Number(overview?.unread_notifications||0)}finally{loading.value=false}}
onMounted(async()=>{initAuth();if(!isLoggedIn.value)openLogin({redirect:useRoute().fullPath});else await loadSidebar()})
watch(isLoggedIn,loggedIn=>{if(loggedIn)loadSidebar()})
</script>
<template><div class="site-shell"><AppHeader/><main class="user-workspace"><VContainer><template v-if="isLoggedIn&&user"><UserProfileHero class="workspace-hero" style="width:100%;margin-bottom:18px" :user="user" :unread-count="unreadCount"/><div class="workspace-grid"><UserDashboardNav class="workspace-sidebar" :user="user" :stats="stats" :orders="orders" :unread-count="unreadCount"/><UserMobileDashboard class="workspace-mobile" :user="user" :stats="stats" :orders="orders" :unread-count="unreadCount"/><section class="workspace-content"><slot/></section></div></template></VContainer></main><AppFooter/><LazyAuthDialog v-if="authDialogOpen"/><LazyAlipayQrDialog v-if="alipayDialog.open"/><LazyRechargeDialog v-if="rechargeOpen"/><LazyVipPurchaseDialog v-if="vipOpen"/><LazySignInDialog v-if="signInOpen"/><AppToast/><ThemeBurst/></div></template>
<style scoped lang="scss">.user-workspace{min-height:calc(100vh - 72px);padding:22px 0 58px;background:rgb(var(--v-theme-background))}.user-workspace>.v-container{max-width:1320px!important}.workspace-grid{display:grid;grid-template-columns:272px minmax(0,1fr);align-items:start;gap:18px}.workspace-sidebar{position:sticky;top:94px}.workspace-mobile{display:none}.workspace-content{min-width:0}.workspace-content :deep(.v-container){width:100%;max-width:none!important;padding:0}.workspace-content :deep(main){padding-top:0;background:transparent}.workspace-content :deep(.back-link){display:none}@media(max-width:900px){.workspace-grid{grid-template-columns:230px minmax(0,1fr)}.workspace-sidebar{top:82px}}@media(max-width:700px){.user-workspace{padding:10px 0 35px}.user-workspace>.v-container{padding:0 10px}.workspace-grid{display:block}.workspace-sidebar{display:none}.workspace-mobile{display:grid;margin-bottom:10px}.workspace-content :deep(.v-container){padding:0}}</style>
