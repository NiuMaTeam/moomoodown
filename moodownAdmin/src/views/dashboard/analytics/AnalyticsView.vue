<script setup>
import {
  PhChartLineUp,
  PhCurrencyCircleDollar,
  PhDownloadSimple,
  PhShoppingCart,
  PhUsersThree,
} from '@phosphor-icons/vue'
import DashboardMetricCard from '../components/DashboardMetricCard.vue'
import DashboardPageHeader from '../components/DashboardPageHeader.vue'
import DashboardPanel from '../components/DashboardPanel.vue'
import { getDashboardTrends } from '@/api/dashboard'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const notification = useNotificationStore()
const range = ref('30d')
const loading = ref(false)
const trends = ref(null)

const metrics = computed(() => {
  const t = trends.value?.totals || {}
  return [
    {
      label: '总收入',
      value: `¥${Number(t.revenue || 0).toLocaleString()}`,
      change: '周期内',
      hint: '资源 + 会员付费',
      icon: PhCurrencyCircleDollar,
      color: 'primary',
    },
    {
      label: '支付订单',
      value: Number(t.orders || 0).toLocaleString(),
      change: '周期内',
      hint: '含会员开通单',
      icon: PhShoppingCart,
      color: 'success',
    },
    {
      label: '新增用户',
      value: Number(t.users || 0).toLocaleString(),
      change: '周期内',
      hint: '注册用户数',
      icon: PhUsersThree,
      color: 'info',
    },
    {
      label: '资源下载',
      value: Number(t.downloads || 0).toLocaleString(),
      change: '周期内',
      hint: '下载日志次数',
      icon: PhDownloadSimple,
      color: 'warning',
    },
  ]
})

const days = computed(() => trends.value?.days || [])
const maxRevenue = computed(() => Math.max(1, ...days.value.map((d) => Number(d.revenue || 0))))
const points = computed(() => {
  const list = days.value
  if (!list.length) return []
  return list.map((d, index) => {
    const x = list.length === 1 ? 50 : (index * 100) / (list.length - 1)
    const y = 180 - (Number(d.revenue || 0) / maxRevenue.value) * 160
    return `${x},${y}`
  })
})
const polyline = computed(() => points.value.join(' '))
const chartX = computed(() => {
  const list = days.value
  if (!list.length) return []
  if (list.length <= 5) return list.map((d) => d.date.slice(5))
  return [list[0], list[Math.floor(list.length / 3)], list[Math.floor((list.length * 2) / 3)], list[list.length - 1]]
    .map((d) => d.date.slice(5))
})
const yLabels = computed(() => {
  const max = maxRevenue.value
  return [
    `¥${Math.round(max).toLocaleString()}`,
    `¥${Math.round(max * 0.75).toLocaleString()}`,
    `¥${Math.round(max * 0.5).toLocaleString()}`,
    `¥${Math.round(max * 0.25).toLocaleString()}`,
    '0',
  ]
})

async function load(showFeedback = false) {
  loading.value = true
  try {
    trends.value = await getDashboardTrends(range.value)
    if (showFeedback) notification.success('分析数据已更新')
  } catch (error) {
    notification.error(getApiError(error, '分析数据加载失败'))
  } finally {
    loading.value = false
  }
}

watch(range, () => load())
onMounted(load)
</script>

<template>
  <div class="analytics-page">
    <DashboardPageHeader
      eyebrow="DATA CENTER"
      title="数据分析"
      :description="`平台收入、用户与下载趋势。更新于 ${trends?.updated_at || '—'}`"
    >
      <VBtn color="primary" prepend-icon="mdi-refresh" :loading="loading" @click="load(true)">更新数据</VBtn>
    </DashboardPageHeader>

    <div class="analytics-toolbar">
      <div>
        <strong>统计范围</strong>
        <span>指标会根据所选周期重新计算</span>
      </div>
      <VBtnToggle v-model="range" mandatory color="primary" variant="outlined" density="compact">
        <VBtn value="7d">近 7 天</VBtn>
        <VBtn value="30d">近 30 天</VBtn>
        <VBtn value="90d">近 90 天</VBtn>
        <VBtn value="year">本年</VBtn>
      </VBtnToggle>
    </div>

    <section class="metric-grid">
      <DashboardMetricCard v-for="item in metrics" :key="item.label" v-bind="item" />
    </section>

    <section class="chart-grid">
      <DashboardPanel title="收入趋势" description="按日汇总实收金额" :icon="PhChartLineUp">
        <div class="line-chart">
          <div class="chart-y">
            <span v-for="label in yLabels" :key="label">{{ label }}</span>
          </div>
          <svg v-if="polyline" viewBox="0 0 110 190" preserveAspectRatio="none">
            <defs>
              <linearGradient id="area" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="rgb(var(--v-theme-primary))" stop-opacity=".28" />
                <stop offset="1" stop-color="rgb(var(--v-theme-primary))" stop-opacity="0" />
              </linearGradient>
            </defs>
            <path :d="`M ${polyline.replaceAll(' ', ' L ')} L 100,190 L 0,190 Z`" fill="url(#area)" />
            <polyline
              :points="polyline"
              fill="none"
              stroke="rgb(var(--v-theme-primary))"
              stroke-width="2"
              vector-effect="non-scaling-stroke"
            />
          </svg>
          <div v-else class="chart-empty">暂无数据</div>
          <div class="chart-x">
            <span v-for="label in chartX" :key="label">{{ label }}</span>
          </div>
        </div>
      </DashboardPanel>

      <DashboardPanel title="周期汇总" description="当前所选范围内的合计" :icon="PhShoppingCart">
        <div class="summary-list">
          <div><span>订单数</span><strong>{{ Number(trends?.totals?.orders || 0).toLocaleString() }}</strong></div>
          <div><span>收入</span><strong>¥{{ Number(trends?.totals?.revenue || 0).toLocaleString() }}</strong></div>
          <div><span>新增用户</span><strong>{{ Number(trends?.totals?.users || 0).toLocaleString() }}</strong></div>
          <div><span>下载次数</span><strong>{{ Number(trends?.totals?.downloads || 0).toLocaleString() }}</strong></div>
        </div>
      </DashboardPanel>
    </section>
  </div>
</template>

<style scoped>
.analytics-page{display:grid;padding:20px 0 28px;gap:16px}
.analytics-toolbar{display:flex;min-height:58px;padding:10px 14px;align-items:center;justify-content:space-between;gap:16px;border:1px solid var(--admin-border);border-radius:var(--admin-radius);background:rgb(var(--v-theme-surface))}
.analytics-toolbar>div:first-child{display:grid}
.analytics-toolbar strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.analytics-toolbar span{margin-top:2px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.chart-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(300px,.75fr);gap:16px}
.line-chart{position:relative;height:270px;padding:10px 8px 24px 56px}
.line-chart::before{position:absolute;inset:10px 8px 24px 56px;background:repeating-linear-gradient(to bottom,var(--admin-border) 0,var(--admin-border) 1px,transparent 1px,transparent 25%);content:''}
.line-chart svg{position:relative;width:100%;height:100%;overflow:visible}
.chart-empty{display:grid;height:100%;place-items:center;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.chart-y{position:absolute;top:4px;bottom:20px;left:0;display:flex;width:50px;justify-content:space-between;flex-direction:column;color:var(--admin-muted);font-size:10px;text-align:right}
.chart-x{position:absolute;right:2px;bottom:0;left:56px;display:flex;justify-content:space-between;color:var(--admin-muted);font-size:10px}
.summary-list{display:grid;gap:14px}
.summary-list>div{display:flex;align-items:center;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid var(--admin-border)}
.summary-list>div:last-child{border-bottom:0;padding-bottom:0}
.summary-list span{color:var(--admin-muted);font-size:var(--admin-font-sm)}
.summary-list strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
@media(max-width:1200px){.metric-grid{grid-template-columns:repeat(2,1fr)}.chart-grid{grid-template-columns:1fr}}
@media(max-width:680px){.metric-grid{grid-template-columns:1fr}.analytics-toolbar{align-items:flex-start;flex-direction:column}}
</style>
