import logoFallback from '~/assets/logo.png'
import { useSiteApi } from '~/composables/useSiteApi'

const defaultSite = () => ({
  name: '',
  title: '',
  subtitle: '发现、分享并获取值得收藏的数字资源。',
  logo: { url: logoFallback },
  favicon: null,
  seo: {
    title: 'Moodown - 优质数字资源下载平台',
    keywords: '',
    description: '发现并下载精选游戏、源码、软件、设计素材、电子书与数字内容。'
  },
  icp_beian: '',
  police_beian: '',
  copyright: '© 2026 Moodown. All rights reserved.',
  contact: { email: '', qq: '' },
  enabled: true,
  maintenance_message: '',
  features: { allow_user_submit: false },
  payment: { enabled: false, currency: 'CNY', methods: [] }
})

export function useSiteState() {
  const site = useState('site-bootstrap', () => null)
  const loaded = useState('site-bootstrap-loaded', () => false)
  const { fetchSite } = useSiteApi()

  const brandName = computed(() => site.value?.name || site.value?.title || '')
  const brandLogo = computed(() => site.value?.logo?.url || logoFallback)
  const brandSubtitle = computed(() => site.value?.subtitle || defaultSite().subtitle)
  const allowUserSubmit = computed(() => Boolean(site.value?.features?.allow_user_submit))

  const ensureSite = async (force = false) => {
    if (!force && loaded.value && site.value) return site.value

    try {
      const data = await fetchSite()
      site.value = {
        ...defaultSite(),
        ...data,
        logo: data?.logo?.url ? data.logo : { url: logoFallback },
        seo: { ...defaultSite().seo, ...(data?.seo || {}) },
        contact: { ...defaultSite().contact, ...(data?.contact || {}) },
        features: { ...defaultSite().features, ...(data?.features || {}) },
        payment: {
          enabled: Boolean(data?.payment?.enabled),
          currency: data?.payment?.currency || 'CNY',
          methods: Array.isArray(data?.payment?.methods) ? data.payment.methods : []
        }
      }
    } catch {
      site.value = site.value || defaultSite()
    }

    loaded.value = true
    return site.value
  }

  return {
    site,
    loaded,
    brandName,
    brandLogo,
    brandSubtitle,
    allowUserSubmit,
    ensureSite,
    refreshSite: () => ensureSite(true)
  }
}
