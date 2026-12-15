<script setup>
import { useNavigationApi } from '~/composables/useNavigationApi'
import { useFriendLinkApi } from '~/composables/useFriendLinkApi'
import { useSiteState } from '~/composables/useSiteState'
import { resolveLinkTarget } from '~/utils/apiMappers'
import { freshAsyncDataOptions } from '~/utils/freshAsyncData'

const route = useRoute()
const { brandName, brandLogo, brandSubtitle, site } = useSiteState()
const { fetchNavigations } = useNavigationApi()
const { fetchFriendLinks } = useFriendLinkApi()

const { data: footerNav, refresh: refreshFooterNav } = await useAsyncData('nav-footer', async () => {
  try {
    return await fetchNavigations('footer')
  } catch {
    return { items: [] }
  }
}, freshAsyncDataOptions())

const { data: friendLinkData } = await useAsyncData('friend-links-footer', async () => {
  try {
    return await fetchFriendLinks()
  } catch {
    return { items: [] }
  }
}, freshAsyncDataOptions())

const friendLinks = computed(() => friendLinkData.value?.items || [])
const footerFriendLinks = computed(() => friendLinks.value.slice(0, 8))

watch(() => route.fullPath, () => {
  refreshFooterNav()
})

const footerGroups = computed(() => {
  const items = footerNav.value?.items || []
  if (!items.length) {
    return [
      {
        title: '资源',
        links: [
          { label: '游戏资源', to: '/category/games' },
          { label: '源码模板', to: '/category/code' },
          { label: '设计素材', to: '/category/wallpapers' }
        ]
      },
      {
        title: '服务',
        links: [
          { label: '会员中心', to: '/user' },
          { label: '帮助中心', to: '/category/notices' }
        ]
      },
      {
        title: '关于',
        links: [
          { label: '用户协议', to: '/terms' },
          { label: '隐私政策', to: '/privacy' }
        ]
      }
    ]
  }

  return items.map(group => ({
    title: group.title,
    links: (group.children?.length ? group.children : [group]).map(child => {
      const target = resolveLinkTarget(child)
      return {
        label: child.title,
        to: target?.to || '#',
        external: Boolean(target?.external)
      }
    }).filter(link => link.to && link.to !== '#')
  })).filter(group => group.links.length)
})

const copyrightText = computed(() =>
  site.value?.copyright || `© ${new Date().getFullYear()} ${brandName.value}. All rights reserved.`
)
</script>

<template>
  <footer class="app-footer">
    <VContainer>
      <div class="footer-main">
        <div class="footer-brand">
          <div class="brand-line">
            <img :src="brandLogo" alt="">
            <strong>{{ brandName }}</strong>
          </div>
          <p>{{ brandSubtitle }}</p>
          <p v-if="site?.icp_beian" class="beian">{{ site.icp_beian }}</p>
        </div>

        <div class="footer-links">
          <div v-for="group in footerGroups" :key="group.title">
            <strong>{{ group.title }}</strong>
            <NuxtLink
              v-for="link in group.links"
              :key="link.label"
              :to="link.to"
              :external="link.external"
            >
              {{ link.label }}
            </NuxtLink>
          </div>
        </div>
      </div>

      <div v-if="friendLinks.length" class="friend-links">
        <strong>友情链接</strong>
        <div>
          <a
            v-for="link in footerFriendLinks"
            :key="link.id"
            :href="link.url"
            :target="link.target || '_blank'"
            :rel="`${link.target === '_blank' ? 'noopener noreferrer ' : ''}${link.nofollow ? 'nofollow' : ''}`.trim()"
            :title="link.description || link.name"
          >
            <img v-if="link.logo_url" :src="link.logo_url" alt="">
            <span>{{ link.name }}</span>
          </a>
          <NuxtLink v-if="friendLinks.length > footerFriendLinks.length" to="/friend-links" class="all-links">查看全部 →</NuxtLink>
        </div>
      </div>

      <div class="footer-bottom">
        <span>{{ copyrightText }}</span>
      </div>
    </VContainer>
  </footer>
</template>

<style scoped lang="scss">
.app-footer {
  padding: 34px 0 16px;
  border-top: 1px solid rgba(36, 36, 34, 0.08);
  background: #fff;
}

.footer-main {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 52px;
}

.brand-line {
  display: flex;
  align-items: center;
  gap: 10px;
  letter-spacing: 0.08em;
}

.brand-line img {
  width: 42px;
  height: 42px;
  object-fit: contain;
}

.footer-brand p {
  margin: 8px 0 0;
  max-width: 320px;
  color: #85827a;
  font-size: 13px;
  line-height: 1.55;
}

.footer-brand .beian {
  margin-top: 8px;
  font-size: 12px;
}

.footer-links {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 24px;
}

.footer-links strong {
  display: block;
  margin-bottom: 9px;
  font-size: 13px;
}

.footer-links a {
  display: block;
  margin-top: 7px;
  color: #6f7682;
  font-size: 13px;
}

.footer-links a:hover {
  color: rgb(var(--v-theme-primary));
}

.footer-bottom {
  display: flex;
  margin-top: 24px;
  padding-top: 12px;
  border-top: 1px solid rgba(36, 36, 34, 0.06);
  align-items: center;
  justify-content: space-between;
  color: #9399a3;
  font-size: 12px;
}

.friend-links {
  display: grid;
  grid-template-columns: auto 1fr;
  margin-top: 22px;
  padding-top: 14px;
  border-top: 1px solid rgba(36, 36, 34, 0.06);
  align-items: start;
  gap: 18px;
}

.friend-links > strong {
  padding-top: 4px;
  color: #555b65;
  font-size: 12px;
  white-space: nowrap;
}

.friend-links > div {
  display: flex;
  flex-wrap: wrap;
  gap: 7px 18px;
}

.friend-links a {
  display: inline-flex;
  min-height: 24px;
  align-items: center;
  gap: 6px;
  color: #7c828c;
  font-size: 12px;
}

.friend-links a:hover { color: rgb(var(--v-theme-primary)); }
.friend-links .all-links { color: rgb(var(--v-theme-primary)); font-weight: 650; }
.friend-links img { width: 18px; height: 18px; border-radius: 4px; object-fit: contain; }

:global(.v-theme--dark) .app-footer {
  border-top-color: rgba(255, 255, 255, 0.08);
  background: rgb(var(--v-theme-surface));
}

:global(.v-theme--dark) .friend-links,
:global(.v-theme--dark) .footer-bottom { border-top-color: rgba(255, 255, 255, 0.07); }
:global(.v-theme--dark) .friend-links > strong { color: rgba(255, 255, 255, 0.78); }
:global(.v-theme--dark) .friend-links a,
:global(.v-theme--dark) .footer-links a { color: rgba(255, 255, 255, 0.58); }

@media (max-width: 800px) {
  .footer-main {
    grid-template-columns: 1fr;
    gap: 36px;
  }

  .footer-links {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .friend-links { grid-template-columns: 1fr; gap: 8px; }
}

@media (max-width: 520px) {
  .app-footer { padding: 28px 0 14px; }
  .footer-links { grid-template-columns: 1fr 1fr; gap: 18px; }
}
</style>
