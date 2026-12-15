export const ORDER_CHANNEL_FILTERS = [
  { title: '全部渠道', value: 'all' },
  { title: '资源订单', value: 'commerce' },
  { title: '会员订单', value: 'membership' },
  { title: '充值订单', value: 'payment' },
]

export const ORDER_SOURCE_FILTERS = [
  { title: '全部来源', value: 'all' },
  { title: '用户购买', value: 'purchase' },
  { title: '管理员赠送', value: 'admin_gift' },
]

export const ORDER_TYPE_FILTERS = [
  { title: '全部类型', value: 'all' },
  { title: '资源', value: 'resource' },
  { title: '章节', value: 'chapter' },
  { title: '会员', value: 'membership' },
  { title: '充值', value: 'recharge' },
]

export const PAYMENT_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '待支付', value: '0' },
  { title: '已支付', value: '1' },
  { title: '已关闭', value: '2' },
  { title: '已退款', value: '3' },
  { title: '退款处理中', value: '4' },
]

/** 列表筛选用：会员渠道时用会员状态码 */
export const COMMERCE_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '待支付', value: '0' },
  { title: '已支付', value: '1' },
  { title: '已完成', value: '2' },
  { title: '已关闭', value: '3' },
  { title: '退款中', value: '4' },
  { title: '已退款', value: '5' },
]

export const MEMBERSHIP_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '待支付', value: '0' },
  { title: '已支付', value: '1' },
  { title: '已退款', value: '2' },
  { title: '已关闭', value: '3' },
]

/** all 渠道沿用资源状态码，后端会映射会员侧 */
export const ALL_STATUS_FILTERS = [
  { title: '全部状态', value: 'all' },
  { title: '待支付', value: '0' },
  { title: '已支付', value: '1' },
  { title: '已完成', value: '2' },
  { title: '已关闭', value: '3' },
  { title: '退款中', value: '4' },
  { title: '已退款', value: '5' },
]

export const COMMERCE_STATUS_META = {
  0: { title: '待支付', color: 'warning' },
  1: { title: '已支付', color: 'info' },
  2: { title: '已完成', color: 'success' },
  3: { title: '已关闭', color: 'default' },
  4: { title: '退款中', color: 'warning' },
  5: { title: '已退款', color: 'error' },
}

export const MEMBERSHIP_STATUS_META = {
  0: { title: '待支付', color: 'warning' },
  1: { title: '已支付', color: 'success' },
  2: { title: '已退款', color: 'error' },
  3: { title: '已关闭', color: 'default' },
}

export const CHANNEL_META = {
  commerce: { title: '资源', color: 'primary' },
  membership: { title: '会员', color: 'secondary' },
  payment: { title: '充值', color: 'success' },
}

export const PAYMENT_STATUS_META = {
  0: { title: '待支付', color: 'warning' },
  1: { title: '已支付', color: 'success' },
  2: { title: '已关闭', color: 'default' },
  3: { title: '已退款', color: 'error' },
  4: { title: '退款处理中', color: 'warning' },
}

export function statusMetaFor(item) {
  if (item?.channel === 'payment') {
    return PAYMENT_STATUS_META[item.status] || { title: item.status_label || '未知', color: 'default' }
  }
  if (item?.channel === 'membership') {
    return MEMBERSHIP_STATUS_META[item.status] || { title: item.status_label || '未知', color: 'default' }
  }
  return COMMERCE_STATUS_META[item.status] || { title: item.status_label || '未知', color: 'default' }
}

export function canClose(item) {
  return Number(item?.status) === 0
}

export function canRefund(item) {
  if (item?.channel === 'payment') {
    return item?.order_type === 'recharge' && Number(item?.status) === 1
  }
  if (item?.channel === 'membership') {
    return Number(item?.status) === 1
  }
  return [1, 2].includes(Number(item?.status))
}

export function formatAmount(value) {
  const n = Number(value)
  if (Number.isNaN(n)) return '—'
  return `¥${n.toFixed(2)}`
}

export function userDisplay(user) {
  if (!user) return '—'
  return user.nickname || user.username || `#${user.id}`
}
