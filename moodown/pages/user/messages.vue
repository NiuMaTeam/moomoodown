<script setup>
import { PhAt, PhBell, PhChatCircleDots, PhCheck, PhChecks, PhEnvelope, PhHeart, PhInfo, PhTrash } from '@phosphor-icons/vue'
import { formatRelativeTime } from '~/utils/apiMappers'

definePageMeta({ layout: 'user-center' })
const { fetchList, markRead, remove } = useNotificationApi()
const { toastSuccess, toastError } = useAppToast()
const items = ref([])
const unreadCount = ref(0)
const typeCounts = ref({})
const active = ref('unread')
const page = ref(1)
const totalPages = ref(1)
const loading = ref(false)
const pendingId = ref(null)

const categories = computed(() => [
  { key: 'unread', label: '未读消息', icon: PhEnvelope, tone: 'cyan', count: unreadCount.value },
  { key: 'comment', label: '文章评论', icon: PhChatCircleDots, tone: 'blue', count: Number(typeCounts.value.comment || 0) },
  { key: 'mention', label: '提及我的', icon: PhAt, tone: 'cyan', count: Number(typeCounts.value.mention || 0) },
  { key: 'like', label: '点赞喜欢', icon: PhHeart, tone: 'pink', count: Number(typeCounts.value.like || typeCounts.value.favorite || 0) },
  { key: 'private', label: '私信消息', icon: PhChatCircleDots, tone: 'green', count: Number(typeCounts.value.private || 0) },
  { key: 'system', label: '系统通知', icon: PhBell, tone: 'primary', count: Number(typeCounts.value.system || 0) }
])
const currentCategory = computed(() => categories.value.find(item => item.key === active.value) || categories.value[0])

async function load(reset = false) {
  if (reset) page.value = 1
  loading.value = true
  try {
    const data = await fetchList({
      page: page.value,
      pageSize: 20,
      unread: active.value === 'unread' ? 1 : 0,
      type: active.value === 'unread' ? undefined : active.value
    })
    items.value = data?.items || []
    unreadCount.value = Number(data?.unread_count || 0)
    typeCounts.value = data?.type_counts || {}
    totalPages.value = Number(data?.pagination?.total_pages || 1)
  } catch (error) { toastError(error?.message || '消息加载失败') }
  finally { loading.value = false }
}

async function selectCategory(key) {
  const scrollTop = import.meta.client ? window.scrollY : 0
  active.value = key
  await load(true)
  if (import.meta.client) {
    await nextTick()
    requestAnimationFrame(() => window.scrollTo({ top: scrollTop, behavior: 'auto' }))
  }
}
async function openItem(item) {
  if (!item.is_read) {
    try {
      const result = await markRead({ id: item.id })
      item.is_read = true
      unreadCount.value = Number(result?.unread_count || 0)
    } catch { /* 保持消息可查看 */ }
  }
  if (item.link) {
    // 老数据里的 link 没有评论锚点，用 data.comment_id 补上，点开直接落到那条评论
    let target = item.link
    const commentId = Number(item?.data?.comment_id || 0)
    if (commentId > 0 && !target.includes('#comment-')) {
      target += `#comment-${commentId}`
    }
    await navigateTo(target)
  }
}
async function markAll() {
  try {
    await markRead({ all: 1 })
    items.value = active.value === 'unread' ? [] : items.value.map(item => ({ ...item, is_read: true }))
    unreadCount.value = 0
    toastSuccess('已全部标记为已读')
  } catch (error) { toastError(error?.message || '操作失败') }
}
async function removeItem(item) {
  pendingId.value = item.id
  try {
    const result = await remove(item.id)
    items.value = items.value.filter(row => row.id !== item.id)
    unreadCount.value = Number(result?.unread_count ?? unreadCount.value)
    typeCounts.value = { ...typeCounts.value, [item.type]: Math.max(0, Number(typeCounts.value[item.type] || 0) - 1) }
    toastSuccess('消息已删除')
  } catch (error) { toastError(error?.message || '删除失败') }
  finally { pendingId.value = null }
}

onMounted(() => load(true))
useSeoMeta({ title: '消息中心', description: '查看站内信、评论、私信和系统通知' })
</script>

<template>
  <main class="message-center">
    <VContainer class="message-layout">
      <VTabs :model-value="active" class="message-tabs user-section-tabs" density="comfortable" show-arrows @update:model-value="selectCategory">
        <VTab v-for="item in categories" :key="item.key" :value="item.key">
          <i :class="item.tone"><component :is="item.icon" weight="fill" /></i>
          <span>{{ item.label }}</span><b v-if="item.count">{{ item.count > 99 ? '99+' : item.count }}</b>
        </VTab>
      </VTabs>

      <section class="message-panel">
        <header class="panel-head">
          <div><component :is="currentCategory.icon" /><strong>{{ currentCategory.label }}</strong><span v-if="currentCategory.count">{{ currentCategory.count }} 条</span></div>
          <VBtn size="small" variant="text" :disabled="!unreadCount" @click="markAll"><PhChecks />全部已读</VBtn>
        </header>

        <div v-if="loading && !items.length" class="panel-loading"><VProgressCircular indeterminate color="primary" /></div>
        <div v-else-if="!items.length" class="message-empty">
          <div class="empty-illustration"><PhEnvelope weight="duotone" /><i /><i /></div>
          <span>暂无{{ currentCategory.label }}</span>
          <small>新的消息会显示在这里</small>
        </div>
        <div v-else class="message-list">
          <article v-for="item in items" :key="item.id" :class="{ unread: !item.is_read }">
            <button class="message-content" type="button" @click="openItem(item)">
              <span class="state-dot" /><div><strong>{{ item.title }}</strong><p>{{ item.content }}</p></div>
              <time>{{ formatRelativeTime(item.created_at) }}</time><PhCheck v-if="item.is_read" class="read-icon" />
            </button>
            <VBtn icon variant="text" size="small" :loading="pendingId === item.id" aria-label="删除消息" @click="removeItem(item)"><PhTrash /></VBtn>
          </article>
        </div>

        <footer v-if="totalPages > 1" class="pager">
          <VBtn size="small" variant="tonal" :disabled="page <= 1 || loading" @click="page--; load()">上一页</VBtn>
          <span>{{ page }} / {{ totalPages }}</span>
          <VBtn size="small" variant="tonal" :disabled="page >= totalPages || loading" @click="page++; load()">下一页</VBtn>
        </footer>
        <PhInfo class="help-icon" title="消息中心会保存系统通知与互动消息" />
      </section>
    </VContainer>
  </main>
</template>

<style scoped lang="scss">
.message-center{min-height:calc(100vh - 72px);padding:28px 0 56px;background:#f4f6f8}.message-layout{display:grid;max-width:1280px!important;grid-template-columns:260px minmax(0,1fr);align-items:start;gap:18px}.message-sidebar,.message-panel{border:1px solid rgba(15,23,42,.04);border-radius:11px;background:rgb(var(--v-theme-surface));box-shadow:0 5px 20px rgba(32,46,66,.04)}.message-sidebar{padding:0 14px}.message-sidebar button{display:grid;width:100%;height:58px;padding:0 8px;border:0;border-bottom:1px solid rgba(var(--v-theme-on-surface),.07);grid-template-columns:26px 1fr auto;align-items:center;gap:10px;background:transparent;color:rgba(var(--v-theme-on-surface),.68);cursor:pointer;text-align:left;font-size:13px}.message-sidebar button:last-child{border-bottom:0}.message-sidebar button.active{color:#18bcae}.message-sidebar i{display:grid;width:22px;height:22px;place-items:center;border-radius:50%;background:#3bc9e8;color:#fff;font-style:normal}.message-sidebar i.blue{background:#32b9ef}.message-sidebar i.pink{background:#f46fa4}.message-sidebar i.green{background:#66d9ad}.message-sidebar i.primary{background:#4198ed}.message-sidebar svg{width:13px;height:13px}.message-sidebar b{display:grid;min-width:18px;height:18px;padding:0 5px;place-items:center;border-radius:999px;background:#ff6371;color:#fff;font-size:9px}.message-panel{position:relative;display:flex;min-height:560px;flex-direction:column;overflow:hidden}.panel-head{display:flex;min-height:62px;padding:0 20px;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(var(--v-theme-on-surface),.07)}.panel-head>div{display:flex;align-items:center;gap:8px}.panel-head strong{font-size:14px}.panel-head span{color:rgba(var(--v-theme-on-surface),.48);font-size:11px}.panel-head svg{color:#3299ef}.panel-head :deep(.v-btn__content){gap:5px;font-size:11px}.panel-loading,.message-empty{display:grid;flex:1;place-items:center;align-content:center}.message-empty{color:rgba(var(--v-theme-on-surface),.38);gap:9px}.message-empty>span{font-size:13px}.message-empty>small{font-size:10px}.empty-illustration{position:relative;display:grid;width:160px;height:120px;margin-bottom:18px;place-items:center}.empty-illustration>svg{width:82px;height:82px;color:#dfe7ee}.empty-illustration i{position:absolute;right:19px;bottom:19px;width:25px;height:25px;border-radius:50%;background:linear-gradient(145deg,#f8fafc,#dde4eb);box-shadow:0 7px 13px rgba(40,55,75,.1)}.empty-illustration i+i{right:auto;bottom:35px;left:25px;width:13px;height:13px}.message-list{display:grid}.message-list article{display:grid;min-height:92px;padding:0 12px 0 4px;grid-template-columns:minmax(0,1fr) 38px;align-items:center;border-bottom:1px solid rgba(var(--v-theme-on-surface),.065)}.message-list article.unread{background:rgba(59,130,246,.035)}.message-content{position:relative;display:grid;width:100%;padding:17px 12px 17px 25px;border:0;grid-template-columns:minmax(0,1fr) auto 18px;align-items:center;gap:12px;background:transparent;color:inherit;cursor:pointer;text-align:left}.message-content>div{min-width:0}.message-content strong{display:block;overflow:hidden;font-size:13px;text-overflow:ellipsis;white-space:nowrap}.message-content p{margin:6px 0 0;overflow:hidden;color:rgba(var(--v-theme-on-surface),.55);font-size:11px;line-height:1.55;text-overflow:ellipsis;white-space:nowrap}.message-content time{color:rgba(var(--v-theme-on-surface),.4);font-size:10px}.state-dot{position:absolute;top:25px;left:9px;width:6px;height:6px;border-radius:50%;background:transparent}.unread .state-dot{background:#3b94ef}.read-icon{color:#8fc7a7}.pager{display:flex;padding:18px;align-items:center;justify-content:center;gap:12px;color:rgba(var(--v-theme-on-surface),.5);font-size:11px}.help-icon{position:absolute;top:12px;right:14px;display:none;color:rgba(var(--v-theme-on-surface),.42)}@media(prefers-color-scheme:dark){.message-center{background:rgb(var(--v-theme-background))}}@media(max-width:760px){.message-center{padding:12px 0 35px}.message-layout{grid-template-columns:1fr;gap:10px}.message-sidebar{display:flex;padding:6px;overflow-x:auto}.message-sidebar button{width:auto;min-width:max-content;height:42px;padding:0 10px;border:0;border-radius:8px;grid-template-columns:22px auto auto}.message-sidebar button.active{background:rgba(24,188,174,.09)}.message-panel{min-height:520px}.panel-head{padding:0 13px}.message-content{grid-template-columns:minmax(0,1fr);gap:5px}.message-content time{grid-row:1;grid-column:1;justify-self:end}.read-icon{display:none}}
.message-center{background:rgb(var(--v-theme-background))}
.message-center{padding-top:0}.message-layout{grid-template-columns:minmax(0,1fr);gap:12px}.message-tabs{display:flex;padding:7px;overflow-x:auto;border:1px solid rgba(15,23,42,.04);border-radius:11px;background:rgb(var(--v-theme-surface));box-shadow:0 5px 20px rgba(32,46,66,.04);scrollbar-width:none}.message-tabs::-webkit-scrollbar{display:none}.message-tabs button{display:flex;height:42px;padding:0 15px;border:0;border-radius:8px;align-items:center;gap:7px;background:transparent;color:rgba(var(--v-theme-on-surface),.62);cursor:pointer;white-space:nowrap;font-size:12px;transition:background .2s,color .2s}.message-tabs button.active{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));font-weight:700}.message-tabs i{display:grid;width:21px;height:21px;place-items:center;border-radius:50%;background:#3bc9e8;color:#fff;font-style:normal}.message-tabs i.blue{background:#32b9ef}.message-tabs i.pink{background:#f46fa4}.message-tabs i.green{background:#66d9ad}.message-tabs i.primary{background:#4198ed}.message-tabs svg{width:12px;height:12px}.message-tabs b{display:grid;min-width:17px;height:17px;padding:0 5px;place-items:center;border-radius:999px;background:#ff6371;color:#fff;font-size:9px}@media(max-width:760px){.message-tabs button{padding:0 10px}}
.message-tabs :deep(.v-tab){min-width:auto;height:42px;padding:0 15px;border-radius:8px;text-transform:none}.message-tabs :deep(.v-btn__content){display:flex;gap:7px;font-size:12px}.message-tabs :deep(.v-tab-item--selected){background:rgba(var(--v-theme-primary),.08);font-weight:700}@media(max-width:760px){.message-tabs :deep(.v-tab){padding:0 10px}}
.message-tabs{height:auto!important;min-height:56px;overflow:hidden!important}.message-tabs :deep(.v-slide-group__container){min-height:42px;overflow:hidden}.message-tabs :deep(.v-slide-group__content){align-items:center}
</style>
