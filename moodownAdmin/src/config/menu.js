import { PhArticle, PhBooks, PhCalendarCheck, PhChartLineUp, PhChatCircleText, PhCrown, PhFiles, PhFlask, PhFolderOpen, PhGearSix, PhHouse, PhImage, PhLayout, PhLink, PhListBullets, PhMedal, PhMegaphone, PhPlus, PhShoppingCart, PhSquaresFour, PhUsers } from '@phosphor-icons/vue'

export const adminMenus = [
  { title: '控制台', icon: PhHouse, children: [
    { title: '工作台', path: '/dashboard/workbench', icon: PhSquaresFour, capability: 'dashboard.view' },
    { title: '数据分析', path: '/dashboard/analytics', icon: PhChartLineUp, capability: 'dashboard.view' },
  ] },
  { title: '发布资源', path: '/resources/publish', icon: PhPlus, capability: 'resource.create' },
  { title: '资源管理', icon: PhSquaresFour, children: [
    { title: '资源列表', path: '/resources', icon: PhSquaresFour, capability: 'resource.view' },
    { title: '资源审核', path: '/resources/review', icon: PhArticle, capability: 'resource.review' },
  ] },
  { title: '评论管理', icon: PhChatCircleText, children: [
    { title: '评论审核', path: '/comments', icon: PhChatCircleText, capability: 'comment.manage' },
    { title: '审核与风控', path: '/comments/settings', icon: PhGearSix, capability: 'comment.settings' },
  ] },
  { title: '首页运营', icon: PhLayout, children: [
    { title: 'Banner 管理', path: '/banners', icon: PhImage, capability: 'banner.manage' },
    { title: '全局公告', path: '/notices', icon: PhMegaphone, capability: 'home.manage' },
    { title: '友情链接', path: '/friend-links', icon: PhLink, capability: 'home.manage' },
    { title: '首页板块', path: '/home-sections', icon: PhLayout, capability: 'home.manage' },
  ] },
  { title: '页面装修', icon: PhSquaresFour, children: [
    { title: '首页设计', path: '/page-builder/home', icon: PhLayout, capability: 'home.manage' },
    { title: '详情模板编辑器', path: '/templates/detail-editor', icon: PhSquaresFour, capability: 'template.manage' },
  ] },
  { title: '分类与模板', icon: PhBooks, children: [
    { title: '分类管理', path: '/categories', icon: PhBooks, capability: 'category.manage' },
  ] },
  { title: '文件管理', icon: PhFiles, children: [
    { title: '文件列表', path: '/files', icon: PhFolderOpen, capability: 'file.manage' },
  ] },
  { title: '订单管理', path: '/orders', icon: PhShoppingCart, capability: 'order.view' },
  { title: '会员管理', icon: PhUsers, children: [
    { title: '会员列表', path: '/users', icon: PhUsers, capability: 'user.view' },
    { title: '用户认证', path: '/users/verifications', icon: PhMedal, capability: 'user.manage' },
    { title: 'VIP 档位', path: '/membership/levels', icon: PhCrown, capability: 'membership.manage' },
    { title: '用户等级', path: '/membership/user-levels', icon: PhMedal, capability: 'membership.manage' },
    { title: '积分签到规则', path: '/membership/sign-in', icon: PhCalendarCheck, capability: 'membership.manage' },
  ] },
  { title: '系统设置', icon: PhGearSix, children: [
    { title: '站点设置', path: '/settings', icon: PhGearSix, capability: 'setting.site' },
    { title: '支付配置', path: '/settings/payment', icon: PhShoppingCart, capability: 'setting.payment' },
    { title: '配置项管理', path: '/settings/items', icon: PhSquaresFour, capability: 'setting.system' },
    { title: '角色与权限', path: '/settings/roles', icon: PhUsers, capability: 'role.manage' },
    { title: '菜单管理', path: '/navigations', icon: PhListBullets, capability: 'navigation.manage' },
    { title: '账号绑定', path: '/settings/account-bind', icon: PhLink, capability: 'setting.system' },
    { title: '测试数据', path: '/settings/test-data', icon: PhFlask, capability: 'setting.system' },
  ] },
]

export function filterAdminMenus(items, can) {
  return items.flatMap((item) => {
    const children = item.children ? filterAdminMenus(item.children, can) : undefined
    if (item.capability && !can(item.capability)) return []
    if (item.children && !children.length) return []
    return [{ ...item, ...(children ? { children } : {}) }]
  })
}
