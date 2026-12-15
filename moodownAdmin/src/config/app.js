import { ContainerWidth, SystemTheme } from '@/enums/app'

const appConfig = {
  systemInfo: {
    name: 'MOODOWN Admin',
    shortName: 'MD',
    description: '数字资源运营管理后台',
    copyright: `© ${new Date().getFullYear()} MOODOWN`,
  },
  theme: {
    primary: '#5d87ff',
    lightName: 'moodownLight',
    darkName: 'moodownDark',
    defaultMode: SystemTheme.LIGHT,
    presets: ['#5d87ff', '#0ea5e9', '#14b8a6', '#f59e0b', '#ef4444'],
  },
  layout: {
    menuWidth: 224,
    menuCollapsedWidth: 72,
    containerWidth: ContainerWidth.FULL,
    showBreadcrumbs: true,
    showTabs: true,
    showFooter: false,
  },
  auth: {
    tokenKey: 'moodown_admin_token',
    rememberKey: 'moodown_admin_remember',
  },
}

export default Object.freeze(appConfig)
