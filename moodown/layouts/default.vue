<script setup>
const { ensureSite, site } = useSiteState()
const { authDialogOpen } = useAuthDialog()
const { rechargeOpen } = useRechargeDialog()
const { vipOpen } = useVipDialog()
const { signInOpen } = useSignInDialog()
const alipayDialog = useState('alipay-qr-dialog', () => ({ open: false }))

await ensureSite()

useSeoMeta({
  title: () => site.value?.seo?.title || site.value?.title || '',
  description: () => site.value?.seo?.description || '',
  ogTitle: () => site.value?.seo?.title || site.value?.title || '',
  ogDescription: () => site.value?.seo?.description || '',
  ogType: 'website'
})

useHead({
  link: computed(() => {
    const favicon = site.value?.favicon?.url
    return favicon ? [{ rel: 'icon', href: favicon }] : []
  })
})
</script>

<template>
  <div class="site-shell">
    <AppHeader />
    <main>
      <slot />
    </main>
    <AppFooter />
    <LazyAuthDialog v-if="authDialogOpen" />
    <LazyAlipayQrDialog v-if="alipayDialog.open" />
    <LazyRechargeDialog v-if="rechargeOpen" />
    <LazyVipPurchaseDialog v-if="vipOpen" />
    <LazySignInDialog v-if="signInOpen" />
    <AppToast />
    <ThemeBurst />
  </div>
</template>
