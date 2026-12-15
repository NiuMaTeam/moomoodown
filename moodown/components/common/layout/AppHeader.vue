<script setup>
import {
  PhBookOpenText,
  PhCaretDown,
  PhCode,
  PhGameController,
  PhHouse,
  PhImage,
  PhList,
  PhMoonStars,
  PhNewspaper,
  PhPlay,
  PhQuestion,
  PhSquaresFour,
  PhTextAlignLeft,
  PhUsersThree,
  PhUserCircle,
  PhSun,
  PhLink
} from '@phosphor-icons/vue'
import { useAuthDialog } from '~/composables/useAuthDialog'
import { useAuthState } from '~/composables/useAuthState'
import { useNavigationApi } from '~/composables/useNavigationApi'
import { useSiteState } from '~/composables/useSiteState'
import { useThemeMode } from '~/composables/useThemeMode'
import { resolveLinkTarget } from '~/utils/apiMappers'
import { freshAsyncDataOptions } from '~/utils/freshAsyncData'
import { resolvePhosphorIcon } from '~/utils/resolvePhosphorIcon'

const mobileMenuOpen = ref(false)
const { openLogin } = useAuthDialog()
const { user, isLoggedIn, initAuth, logout } = useAuthState()
const { isDark, toggleTheme } = useThemeMode()
const { brandName, brandLogo, allowUserSubmit } = useSiteState()
const { fetchNavigations } = useNavigationApi()
const { toastSuccess } = useAppToast()
const logoutConfirmOpen = ref(false)
const logoutBusy = ref(false)

onMounted(initAuth)

const handleLogout = () => {
  logoutConfirmOpen.value = true
}

const confirmLogout = () => {
  if (logoutBusy.value) return
  logoutBusy.value = true
  logout()
  logoutConfirmOpen.value = false
  toastSuccess('已安全退出登录，正在刷新页面')
  window.setTimeout(() => window.location.assign('/'), 700)
}

const fallbackNavItems = [
  { label: '首页', to: '/', icon: PhHouse, iconName: 'PhHouse', iconUrl: '', external: false },
  { label: '游戏', to: '/category/games', icon: PhGameController, iconName: 'PhGameController', iconUrl: '', external: false, hasMenu: false },
  { label: '小说', to: '/category/novels', icon: PhBookOpenText, iconName: 'PhBookOpenText', iconUrl: '', external: false, hasMenu: false },
  { label: '漫画', to: '/category/comics', icon: PhNewspaper, iconName: 'PhNewspaper', iconUrl: '', external: false, hasMenu: false },
  { label: '动漫', to: '/category/anime', icon: PhPlay, iconName: 'PhPlay', iconUrl: '', external: false, hasMenu: false },
  { label: '源码', to: '/category/code', icon: PhCode, iconName: 'PhCode', iconUrl: '', external: false },
  { label: '图片', to: '/category/wallpapers', icon: PhImage, iconName: 'PhImage', iconUrl: '', external: false },
  { label: '帮助', to: '/category/notices', icon: PhQuestion, iconName: 'PhQuestion', iconUrl: '', external: false }
]

const fallbackMoreItems = [
  { label: '模板预览', description: '查看全部列表样式', to: '/templates', icon: PhSquaresFour, iconName: 'PhSquaresFour', iconUrl: '', external: false },
  { label: '图文资源', description: '封面与文字摘要', to: '/category/articles', icon: PhNewspaper, iconName: 'PhNewspaper', iconUrl: '', external: false },
  { label: '社区帖子', description: '论坛式资源交流', to: '/category/forum', icon: PhUsersThree, iconName: 'PhUsersThree', iconUrl: '', external: false },
  { label: '文字列表', description: '公告与帮助内容', to: '/category/notices', icon: PhTextAlignLeft, iconName: 'PhTextAlignLeft', iconUrl: '', external: false }
]

const mapNavNode = (item) => {
  const target = resolveLinkTarget(item)
  if (!target?.to && !(item.children || []).length) return null
  const children = (item.children || []).map(mapNavNode).filter(Boolean)
  const iconName = item.icon_name || ''
  return {
    id: item.id,
    label: item.title || '',
    to: target?.to || '#',
    external: Boolean(target?.external),
    openTarget: target?.openTarget || item.open_target || '_self',
    icon: resolvePhosphorIcon(iconName),
    iconName,
    iconUrl: item.icon?.url || '',
    iconColor: item.icon_color || '',
    badgeText: item.badge_text || '',
    badgeColor: item.badge_color || '#ff5b70',
    badgeTextColor: item.badge_text_color || '#ffffff',
    textEffect: item.text_effect || 'default',
    textColor: item.text_color || '',
    textGradientColor: item.text_gradient_color || '#8b5cf6',
    badgeEffect: item.badge_effect || 'solid',
    badgeGradientColor: item.badge_gradient_color || '#ff9f43',
    hasMenu: children.length > 0,
    children
  }
}

const route = useRoute()
const { data: navPayload, refresh: refreshNav } = await useAsyncData('nav-header', async () => {
  try {
    return await fetchNavigations('header')
  } catch {
    return { items: [] }
  }
}, freshAsyncDataOptions())

watch(() => route.fullPath, () => {
  refreshNav()
})

const apiNavItems = computed(() => (navPayload.value?.items || []).map(mapNavNode).filter(Boolean))

const navItems = computed(() => (
  apiNavItems.value.length ? apiNavItems.value : fallbackNavItems
))

const moreItems = computed(() => {
  if (apiNavItems.value.length) {
    return apiNavItems.value.slice(7)
  }
  return []
})

const desktopNavItems = computed(() => {
  if (!apiNavItems.value.length) return navItems.value
  return apiNavItems.value.slice(0, 7)
})

const mobileNavItems = computed(() => {
  if (!apiNavItems.value.length) {
    return [...fallbackNavItems.slice(0, -1), ...fallbackMoreItems, fallbackNavItems.at(-1)]
  }
  return apiNavItems.value
})
</script>

<template>
  <header class="app-header">
    <VContainer class="header-inner">
      <VBtn
        class="mobile-menu mobile-menu-leading"
        icon
        variant="text"
        aria-label="打开导航菜单"
        @click="mobileMenuOpen = !mobileMenuOpen"
      >
        <PhList :size="23" weight="bold" />
      </VBtn>

      <NuxtLink
        v-ripple="{ class: 'text-primary' }"
        class="brand"
        to="/"
        :aria-label="`${brandName} 首页`"
      >
        <img :src="brandLogo" alt="" class="brand-logo">
        <span>{{ brandName }}</span>
      </NuxtLink>

      <nav class="desktop-nav" aria-label="主导航">
        <NuxtLink
          v-for="item in desktopNavItems"
          :key="item.id || item.label"
          v-ripple="{ class: 'text-primary' }"
          :to="item.to"
          :external="item.external"
          :target="item.external ? (item.openTarget || '_blank') : undefined"
          :rel="item.external ? 'noopener noreferrer' : undefined"
          :class="{ 'has-nav-badge': Boolean(item.badgeText) }"
        >
          <AppPhosphorIcon :name="item.iconName" :url="item.iconUrl" :size="18" weight="bold" :style="{ color: item.iconColor || undefined }" />
          <span class="nav-label-wrap"><span class="nav-label" :class="`is-${item.textEffect}`" :style="{ '--nav-color': item.textColor || 'currentColor', '--nav-gradient': item.textGradientColor }">{{ item.label }}</span><span v-if="item.badgeText" class="nav-badge" :class="`is-${item.badgeEffect}`" :style="{ '--badge-color': item.badgeColor, '--badge-gradient': item.badgeGradientColor, color: item.badgeTextColor }">{{ item.badgeText }}</span></span>
          <PhCaretDown
            v-if="item.hasMenu"
            class="nav-caret"
            :size="13"
            weight="bold"
          />
        </NuxtLink>
        <VMenu v-if="moreItems.length" location="bottom start" :offset="8">
          <template #activator="{ props }">
            <VBtn v-bind="props" variant="text" class="more-nav-btn">
              <PhSquaresFour :size="18" weight="bold" />
              更多
              <PhCaretDown class="nav-caret" :size="13" weight="bold" />
            </VBtn>
          </template>
          <VList class="more-menu" rounded="lg" elevation="8">
            <VListItem
              v-for="item in moreItems"
              :key="item.id || item.label"
              :to="item.to"
              :title="item.label"
              :subtitle="item.description"
            >
              <template #prepend>
                <AppPhosphorIcon :name="item.iconName" :url="item.iconUrl" :size="19" />
              </template>
            </VListItem>
          </VList>
        </VMenu>
      </nav>

      <div class="header-actions">
        <HeaderSearch />
        <!-- 主题 / 登录态依赖 localStorage，必须 ClientOnly，避免 hydration mismatch 把顶栏打坏 -->
        <ClientOnly>
          <VBtn class="theme-toggle" icon variant="text" :aria-label="isDark ? '切换白天模式' : '切换夜间模式'" @click="toggleTheme">
            <Transition name="theme-icon" mode="out-in">
              <PhSun v-if="isDark" key="sun" :size="20" weight="fill" />
              <PhMoonStars v-else key="moon" :size="20" weight="duotone" />
            </Transition>
          </VBtn>
          <template #fallback>
            <VBtn class="theme-toggle" icon variant="text" aria-label="切换主题" tabindex="-1">
              <PhMoonStars :size="20" weight="duotone" />
            </VBtn>
          </template>
        </ClientOnly>
        <ClientOnly>
          <VBtn v-if="!isLoggedIn" class="login-btn" variant="text" @click="openLogin">
            <PhUserCircle :size="21" weight="bold" />
            登录
          </VBtn>
          <VMenu v-else open-on-hover location="bottom end" :offset="8" :open-delay="80" :close-delay="120">
            <template #activator="{ props }">
              <VBtn v-bind="props" class="user-entry" variant="text">
                <VAvatar size="30" color="primary">
                  <VImg v-if="user?.avatar" :src="user.avatar" cover />
                  <span v-else>{{ (user?.name || 'U').slice(0, 1).toUpperCase() }}</span>
                </VAvatar>
                <UserIdentityLine class="user-entry-name" :user="user" :name="user?.name" size="sm" />
                <PhCaretDown :size="13" weight="bold" />
              </VBtn>
            </template>
            <UserHoverCard :user="user" @logout="handleLogout" />
          </VMenu>
          <template #fallback>
            <VBtn class="login-btn" variant="text" tabindex="-1">
              <PhUserCircle :size="21" weight="bold" />
              登录
            </VBtn>
          </template>
        </ClientOnly>
        <VBtn v-if="allowUserSubmit" color="primary" variant="outlined" class="publish-btn" to="/publish">
          发布资源
        </VBtn>
        <VBtn
          class="mobile-menu mobile-menu-trailing"
          icon
          variant="text"
          aria-label="打开导航菜单"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <PhList :size="24" weight="bold" />
        </VBtn>
      </div>
    </VContainer>
  </header>

  <VNavigationDrawer
      v-model="mobileMenuOpen"
      class="mobile-nav-drawer"
      location="left"
      temporary
      :width="288"
    >
      <div class="drawer-brand">
        <img :src="brandLogo" alt="" class="drawer-logo">
        <span>{{ brandName }}</span>
      </div>
      <nav class="mobile-nav" aria-label="移动端导航">
        <NuxtLink
          v-for="item in mobileNavItems"
          :key="item.id || item.label"
          v-ripple="{ class: 'text-primary' }"
          :to="item.to"
          :external="item.external"
          :target="item.external ? (item.openTarget || '_blank') : undefined"
          :class="{ 'has-nav-badge': Boolean(item.badgeText) }"
          @click="mobileMenuOpen = false"
        >
          <AppPhosphorIcon :name="item.iconName" :url="item.iconUrl" :size="19" weight="bold" :style="{ color: item.iconColor || undefined }" />
          <span class="nav-label-wrap"><span class="nav-label" :class="`is-${item.textEffect}`" :style="{ '--nav-color': item.textColor || 'currentColor', '--nav-gradient': item.textGradientColor }">{{ item.label }}</span><span v-if="item.badgeText" class="nav-badge" :class="`is-${item.badgeEffect}`" :style="{ '--badge-color': item.badgeColor, '--badge-gradient': item.badgeGradientColor, color: item.badgeTextColor }">{{ item.badgeText }}</span></span>
          <PhCaretDown
            v-if="item.hasMenu"
            class="nav-caret"
            :size="13"
            weight="bold"
          />
        </NuxtLink>
      </nav>
  </VNavigationDrawer>

  <VDialog v-model="logoutConfirmOpen" max-width="388" content-class="logout-dialog">
    <VCard class="logout-confirm" rounded="lg" elevation="8">
      <VCardText class="logout-confirm__body">
        <div class="logout-confirm__icon">
          <VIcon icon="mdi-logout-variant" size="24" />
        </div>
        <div class="logout-confirm__copy">
          <h2>确认退出登录？</h2>
          <p>退出后不会清除你的收藏、订单和浏览记录。</p>
        </div>
      </VCardText>

      <VCardActions class="logout-confirm__actions">
        <VBtn class="logout-cancel" variant="text" @click="logoutConfirmOpen = false">取消</VBtn>
        <VBtn class="logout-submit" color="error" variant="flat" :loading="logoutBusy" @click="confirmLogout">退出登录</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<style scoped lang="scss">
.app-header {
  position: sticky;
  z-index: 100;
  top: 0;
  border-bottom: 1px solid rgba(36, 36, 34, 0.08);
  background: rgba(255, 255, 255, 0.88);
  box-shadow: 0 6px 24px rgba(39, 48, 66, 0.05);
  backdrop-filter: blur(20px) saturate(1.25);
}

.header-inner {
  display: flex;
  max-width: 1600px !important;
  height: 72px;
  align-items: center;
  gap: 44px;
}

.brand {
  position: relative;
  display: flex;
  overflow: hidden;
  padding: 6px 10px 6px 6px;
  align-items: center;
  gap: 10px;
  color: #242422;
  font-size: 17px;
  font-weight: 850;
  letter-spacing: 0.08em;
  border-radius: 12px;
}

.brand-logo {
  width: 38px;
  height: 38px;
  object-fit: contain;
}

.desktop-nav {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 4px;
}

.desktop-nav a {
  position: relative;
  display: flex;
  overflow: visible;
  min-height: 40px;
  padding: 0 11px;
  align-items: center;
  gap: 7px;
  border-radius: 12px;
  color: #2f333b;
  font-size: 14px;
  font-weight: 550;
  transition: color 160ms ease, background 160ms ease;
}

.more-nav-btn {
  min-width: auto;
  min-height: 40px;
  padding: 0 11px !important;
  border-radius: 12px !important;
  color: #2f333b;
  font-size: 14px;
  font-weight: 550;
  letter-spacing: 0;
}

.more-nav-btn :deep(.v-btn__content) {
  gap: 7px;
}

.more-menu {
  min-width: 230px;
  padding: 7px;
  border: 1px solid #e6eaf0;
}

.more-menu :deep(.v-list-item) {
  min-height: 54px;
  margin: 2px 0;
  border-radius: 8px;
}

.desktop-nav a:hover {
  background: #f2f4f7;
  color: #20242b;
}

.desktop-nav a.router-link-exact-active {
  color: #3b82f6;
}

.nav-caret {
  margin-left: 1px;
  transition: transform 160ms ease;
}
.nav-label-wrap{position:relative;display:inline-flex;align-items:center;white-space:nowrap}
.nav-label{color:var(--nav-color)}
.nav-label.is-gradient,.nav-label.is-shine{background:linear-gradient(100deg,var(--nav-color),var(--nav-gradient),var(--nav-color));background-size:200% auto;background-clip:text;-webkit-background-clip:text;color:transparent;-webkit-text-fill-color:transparent}
.nav-label.is-shine{animation:nav-shine 2.4s linear infinite}
.desktop-nav a.has-nav-badge{z-index:3;margin-right:9px}.desktop-nav a:not(.has-nav-badge){z-index:1}.desktop-nav a:not(.has-nav-badge):hover{z-index:2}.nav-badge{position:absolute;z-index:6;right:-5px;top:-11px;transform:translateX(50%);padding:1px 5px;border-radius:999px;background:var(--badge-color);font-size:9px;font-weight:800;line-height:1.35;white-space:nowrap;pointer-events:none;box-shadow:0 1px 3px rgba(15,23,42,.12)}
.nav-badge.is-gradient,.nav-badge.is-shine{background:linear-gradient(100deg,var(--badge-color),var(--badge-gradient),var(--badge-color));background-size:200% auto}
.nav-badge.is-shine{animation:nav-shine 2s linear infinite}
@keyframes nav-shine{to{background-position:200% center}}
@media (prefers-reduced-motion:reduce){.nav-label.is-shine,.nav-badge.is-shine{animation:none}}

.desktop-nav a:hover .nav-caret {
  transform: rotate(180deg);
}

.header-actions {
  display: flex;
  flex: none;
  margin-left: auto;
  align-items: center;
  gap: 4px;
}

.header-actions :deep(.v-btn) {
  height: 40px;
  min-height: 40px;
  border-radius: 10px;
  letter-spacing: 0;
}

.theme-toggle {
  width: 40px;
  min-width: 40px;
}

@media (max-width: 1380px) and (min-width: 1025px) {
  .header-inner {
    gap: 20px;
  }

  .desktop-nav a,
  .more-nav-btn {
    padding-right: 8px !important;
    padding-left: 8px !important;
  }
}

.login-btn {
  min-width: 74px;
  padding: 0 12px !important;
  gap: 6px;
  font-size: 13px;
}

.user-entry {
  min-width: auto;
  padding: 0 7px !important;
  color: #374151;
  letter-spacing: 0;
}

.user-entry :deep(.v-btn__content) { gap: 7px; }

.user-entry-name {
  max-width: 88px;
  overflow: hidden;
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.user-entry :deep(.v-avatar) {
  color: #fff;
  font-size: 12px;
  font-weight: 750;
}

.user-menu {
  min-width: 168px;
  padding: 6px;
  border: 1px solid #e5eaf0;
}

.user-menu :deep(.v-list-item) {
  min-height: 42px;
  border-radius: 8px;
}

.publish-btn {
  min-width: 88px;
  height: 40px;
  padding: 0 14px !important;
  margin-left: 6px;
  border-color: #3b82f6 !important;
  background: #fff !important;
  color: #3b82f6 !important;
  font-weight: 750;
  font-size: 13px;
}

.publish-btn:hover {
  background: #eff6ff !important;
}

.mobile-menu,
.mobile-nav-drawer {
  display: none;
}

.drawer-brand {
  display: flex;
  height: 68px;
  padding: 0 20px;
  align-items: center;
  gap: 10px;
  border-bottom: 1px solid #eceef2;
  font-size: 16px;
  font-weight: 850;
  letter-spacing: 0.08em;
}

.drawer-logo {
  width: 40px;
  height: 40px;
  object-fit: contain;
}

.logout-confirm {
  overflow: hidden;
  border: 1px solid rgba(var(--v-border-color), 0.2);
  background: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
  box-shadow: 0 18px 48px rgba(15, 23, 42, 0.16) !important;
}
.logout-confirm__body {
  display: flex;
  padding: 24px 24px 17px !important;
  align-items: flex-start;
  gap: 14px;
}
.logout-confirm__icon {
  display: grid;
  flex: 0 0 44px;
  width: 44px;
  height: 44px;
  place-items: center;
  border-radius: 50%;
  background: rgba(var(--v-theme-error), 0.1);
  color: rgb(var(--v-theme-error));
}
.logout-confirm__copy { min-width: 0; padding-top: 1px; }
.logout-confirm h2 { margin: 0; color: rgb(var(--v-theme-on-surface)); font-size: 18px; font-weight: 700; line-height: 1.45; }
.logout-confirm__copy p { margin: 6px 0 0; color: rgba(var(--v-theme-on-surface), 0.72); font-size: 13px; line-height: 1.7; }
.logout-confirm__actions { display: flex; padding: 10px 18px 18px !important; justify-content: flex-end; gap: 8px; }
.logout-confirm__actions :deep(.v-btn) { min-width: 82px; height: 38px; border-radius: 8px; font-size: 13px; font-weight: 650; letter-spacing: 0; }
.logout-cancel { color: rgba(var(--v-theme-on-surface), 0.78) !important; }
.logout-submit { color: #fff !important; box-shadow: none !important; }

@media (max-width: 520px) {
  .logout-confirm { margin: 14px; }
  .logout-confirm__body { padding: 21px 18px 14px !important; }
  .logout-confirm__actions { padding: 8px 14px 14px !important; }
}

@media (max-width: 1024px) {
  .header-inner {
    height: 60px;
    padding-right: 10px !important;
    padding-left: 8px !important;
    gap: 2px;
  }

  .desktop-nav,
  .publish-btn {
    display: none;
  }

  .mobile-menu {
    display: inline-grid;
  }

  .mobile-menu-trailing {
    display: none;
  }

  .brand {
    padding: 4px;
  }

  .brand span {
    display: none;
  }

  .brand-logo {
    width: 42px;
    height: 34px;
  }

  .header-actions {
    gap: 0;
  }

  .header-actions :deep(.v-btn) {
    height: 38px;
    min-height: 38px;
  }

  .theme-toggle {
    width: 38px;
    min-width: 38px;
  }

  .login-btn {
    display: inline-flex;
    min-width: 68px;
    height: 38px;
    margin-left: 2px;
    border-radius: 8px;
    font-size: 13px;
  }

  .login-btn :deep(svg) {
    width: 19px;
    height: 19px;
  }

  .user-entry-name {
    display: none;
  }

  .user-entry {
    padding: 0 4px !important;
  }

  .mobile-nav-drawer {
    display: block;
    position: fixed !important;
    z-index: 2000 !important;
    top: 0 !important;
    bottom: 0 !important;
    height: 100dvh !important;
    max-height: 100dvh !important;
  }

  .mobile-nav {
    display: grid;
    padding: 10px 12px 18px;
    gap: 4px;
    overflow-y: auto;
  }

  .mobile-nav a {
    position: relative;
    display: flex;
    overflow: visible;
    padding: 12px 8px;
    align-items: center;
    gap: 9px;
    border-radius: 10px;
    color: #42413d;
    font-weight: 650;
  }
}
</style>
