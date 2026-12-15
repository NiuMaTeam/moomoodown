<script setup>
import { useRouter } from 'vue-router'
import {
  PhArrowRight,
  PhCheckCircle,
  PhClock,
  PhCloudCheck,
  PhFolderOpen,
  PhImage,
  PhListBullets,
  PhPlus,
  PhShoppingCart,
  PhTrendUp,
  PhUsersThree,
} from '@phosphor-icons/vue'
import DashboardMetricCard from '../components/DashboardMetricCard.vue'
import DashboardPageHeader from '../components/DashboardPageHeader.vue'
import DashboardPanel from '../components/DashboardPanel.vue'
import { getDashboardSummary } from '@/api/dashboard'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const notification = useNotificationStore()
const auth = useAuthStore()
const loading = ref(false)
const summary = ref(null)

const iconMap = {
  resources: PhFolderOpen,
  orders_today: PhShoppingCart,
  users: PhUsersThree,
  revenue_month: PhTrendUp,
}

const colorMap = {
  resources: 'primary',
  orders_today: 'success',
  users: 'info',
  revenue_month: 'warning',
}

const metrics = computed(() => {
  const rows = summary.value?.metrics || []
  return rows.map((item) => ({
    label: item.label,
    value: item.key === 'revenue_month'
      ? `¥${Number(item.value || 0).toLocaleString()}`
      : Number(item.value || 0).toLocaleString(),
    change: item.change || '实时',
    hint: item.hint || '',
    icon: iconMap[item.key] || PhFolderOpen,
    color: colorMap[item.key] || 'primary',
  }))
})

const todos = computed(() => summary.value?.todos || [])
const alertText = computed(() => {
  const pending = todos.value.find((t) => t.key === 'pending_resources')
  const comments = todos.value.find((t) => t.key === 'pending_comments')
  const parts = []
  if (pending?.value) parts.push(`${pending.value} 项资源等待审核`)
  if (comments?.value) parts.push(`${comments.value} 条评论待审`)
  return parts.length ? `今天有 ${parts.join('，')}，请及时处理。` : '当前暂无紧急待办。'
})

const shortcuts = [
  { title: '发布资源', desc: '新建数字资源', icon: PhPlus, color: 'primary', path: '/resources/publish' },
  { title: 'Banner 管理', desc: '首页轮播图', icon: PhImage, color: 'info', path: '/banners' },
  { title: '首页板块', desc: '运营区块配置', icon: PhListBullets, color: 'success', path: '/home-sections' },
  { title: '订单处理', desc: '查看订单记录', icon: PhShoppingCart, color: 'warning', path: '/orders' },
]

async function load(showFeedback = false) {
  loading.value = true
  try {
    summary.value = await getDashboardSummary()
    if (showFeedback) notification.success('工作台已刷新')
    if (!showFeedback && auth.consumeLoginNotice()) {
      const hasPending = todos.value.some(item => Number(item.value || 0) > 0)
      if (hasPending) window.setTimeout(() => notification.warning(alertText.value, 5200), 3200)
    }
  } catch (error) {
    notification.error(getApiError(error, '工作台加载失败'))
  } finally {
    loading.value = false
  }
}

function go(path) {
  if (path) router.push(path)
}

onMounted(load)
</script>

<template>
  <div class="workbench-page">
    <DashboardPageHeader title="工作台" description="汇总今日运营数据与待办事项。">
      <VBtn variant="outlined" prepend-icon="mdi-refresh" :loading="loading" @click="load(true)">刷新数据</VBtn>
      <VBtn color="primary" @click="go('/resources/publish')"><PhPlus />发布资源</VBtn>
    </DashboardPageHeader>

    <section class="metric-grid">
      <DashboardMetricCard v-for="item in metrics" :key="item.label" v-bind="item" />
    </section>

    <section class="workbench-grid">
      <div class="workbench-main">
        <DashboardPanel title="快捷操作" description="常用运营入口" :icon="PhArrowRight">
          <div class="shortcut-grid">
            <button v-for="item in shortcuts" :key="item.title" class="shortcut-item" type="button" @click="go(item.path)">
              <span :class="`text-${item.color}`"><Component :is="item.icon" /></span>
              <div>
                <strong>{{ item.title }}</strong>
                <small>{{ item.desc }}</small>
              </div>
              <VIcon icon="mdi-chevron-right" size="17" />
            </button>
          </div>
        </DashboardPanel>

        <DashboardPanel title="数据更新" description="工作台指标来自实时汇总" :icon="PhClock">
          <div class="updated-box">
            <strong>{{ summary?.updated_at || '—' }}</strong>
            <span>最近一次汇总时间</span>
          </div>
        </DashboardPanel>
      </div>

      <div class="workbench-side">
        <DashboardPanel title="待办事项" description="需要尽快处理" :icon="PhCheckCircle" compact>
          <div class="todo-list">
            <button
              v-for="item in todos"
              :key="item.key"
              type="button"
              @click="go(item.path)"
            >
              <span>{{ item.title }}</span>
              <VChip :color="item.color || 'default'" variant="tonal" size="x-small">{{ item.value }}</VChip>
              <VIcon icon="mdi-chevron-right" size="16" />
            </button>
          </div>
        </DashboardPanel>

        <DashboardPanel title="系统状态" :icon="PhCloudCheck" compact>
          <div class="system-list">
            <div><span><i class="success" />API 服务</span><strong>正常</strong></div>
            <div><span><i class="success" />对象存储</span><strong>正常</strong></div>
            <div><span><i class="success" />队列服务</span><strong>正常</strong></div>
          </div>
        </DashboardPanel>

      </div>
    </section>
  </div>
</template>

<style scoped>
.workbench-page{display:grid;padding:20px 0 28px;gap:16px}
.metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.workbench-grid{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(300px,.75fr);gap:16px}
.workbench-main,.workbench-side{display:grid;align-content:start;gap:16px}
.shortcut-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.shortcut-item{display:flex;min-height:70px;padding:12px;align-items:center;gap:11px;border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-background));color:inherit;text-align:left;cursor:pointer;transition:background .18s ease,border-color .18s ease,transform .18s ease}
.shortcut-item:hover{transform:translateY(-1px);border-color:rgba(var(--v-theme-primary),.28);background:rgba(var(--v-theme-primary),.045)}
.shortcut-item>span{display:grid;width:36px;height:36px;place-items:center;border-radius:8px;background:rgb(var(--v-theme-surface));flex:none}
.shortcut-item svg{width:19px;height:19px}
.shortcut-item>div{display:grid;flex:1}
.shortcut-item strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:500}
.shortcut-item small{margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.shortcut-item>.v-icon{color:var(--admin-muted)}
.updated-box{display:grid;gap:4px}
.updated-box strong{color:var(--admin-heading);font-size:var(--admin-font-md)}
.updated-box span{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.todo-list{display:grid}
.todo-list button{display:grid;grid-template-columns:1fr auto auto;min-height:42px;padding:0 2px;align-items:center;gap:8px;border:0;border-bottom:1px solid var(--admin-border);background:transparent;color:var(--admin-heading);font-size:var(--admin-font-sm);text-align:left;cursor:pointer}
.todo-list button:last-child{border-bottom:0}
.todo-list button:hover{color:rgb(var(--v-theme-primary))}
.system-list{display:grid;gap:12px}
.system-list>div{display:flex;align-items:center;justify-content:space-between;font-size:var(--admin-font-sm)}
.system-list span{display:flex;align-items:center;gap:8px;color:var(--admin-muted)}
.system-list strong{color:var(--admin-heading);font-weight:500}
.system-list i{width:7px;height:7px;border-radius:50%}
.system-list i.success{background:rgb(var(--v-theme-success));box-shadow:0 0 0 3px rgba(var(--v-theme-success),.12)}
@media(max-width:1200px){.metric-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:920px){.workbench-grid{grid-template-columns:1fr}}
@media(max-width:620px){.metric-grid,.shortcut-grid{grid-template-columns:1fr}}
.workbench-page :deep(.v-alert-title){font-size:var(--admin-font-md);font-weight:600}
.workbench-page :deep(.v-alert__content){font-size:var(--admin-font-sm);line-height:var(--admin-line-normal)}
</style>
