<script setup>
import { getApiError } from '@/api/http'
import { cleanupTestData, generateTestData, getTestDataSummary } from '@/api/testData'
import { useNotificationStore } from '@/stores/notification'

const notification = useNotificationStore()
const loading = ref(false)
const running = ref(false)
const summary = ref({ resources: 0, users: 0, orders: 0, resource_items: [], safe_rule: '' })
const dialog = reactive({ open: false, action: '', phrase: '', input: '' })

const actionMeta = computed(() => dialog.action === 'cleanup'
  ? { title: '清理全部测试数据', color: 'error', icon: 'mdi-delete-sweep-outline', button: '确认清理' }
  : { title: '生成标准测试数据', color: 'primary', icon: 'mdi-flask-plus-outline', button: '确认生成' })
const canSubmit = computed(() => dialog.input.trim() === dialog.phrase && !running.value)

async function load() {
  loading.value = true
  try { summary.value = await getTestDataSummary() }
  catch (error) { notification.error(getApiError(error, '测试数据统计加载失败')) }
  finally { loading.value = false }
}

function openAction(action) {
  dialog.action = action
  dialog.phrase = action === 'cleanup' ? '清理测试数据' : '生成测试数据'
  dialog.input = ''
  dialog.open = true
}

async function submit() {
  if (!canSubmit.value) return
  running.value = true
  try {
    const result = dialog.action === 'cleanup'
      ? await cleanupTestData(dialog.input.trim())
      : await generateTestData(dialog.input.trim())
    summary.value = result?.summary || summary.value
    dialog.open = false
    const values = dialog.action === 'cleanup' ? result?.removed : result?.summary
    notification.success(dialog.action === 'cleanup'
      ? `已清理 ${values?.resources || 0} 个测试资源、${values?.users || 0} 个测试账号`
      : `测试数据已生成，共 ${values?.resources || 0} 个测试资源`)
  } catch (error) { notification.error(getApiError(error, '操作失败')) }
  finally { running.value = false }
}

onMounted(load)
</script>

<template>
  <div class="test-data-page">
    <VAlert type="warning" variant="tonal" density="comfortable" class="release-alert">
      正式发布前建议执行一次“清理测试数据”。系统只处理带测试标记的数据，不会根据标题模糊删除普通资源。
    </VAlert>

    <section class="summary-grid">
      <VCard border><VIcon icon="mdi-package-variant" color="primary"/><div><span>测试资源</span><strong>{{ summary.resources }}</strong></div></VCard>
      <VCard border><VIcon icon="mdi-account-flask-outline" color="success"/><div><span>测试账号</span><strong>{{ summary.users }}</strong></div></VCard>
      <VCard border><VIcon icon="mdi-receipt-text-outline" color="warning"/><div><span>关联订单</span><strong>{{ summary.orders }}</strong></div></VCard>
    </section>

    <VCard border class="action-card">
      <div class="action-copy"><h3>测试环境工具</h3><p>{{ summary.safe_rule }}</p></div>
      <div class="actions">
        <VBtn variant="tonal" color="primary" prepend-icon="mdi-flask-plus-outline" @click="openAction('generate')">一键生成测试数据</VBtn>
        <VBtn variant="tonal" color="error" prepend-icon="mdi-delete-sweep-outline" :disabled="!summary.resources&&!summary.users&&!summary.orders" @click="openAction('cleanup')">一键清理测试数据</VBtn>
        <VBtn icon="mdi-refresh" variant="text" size="small" :loading="loading" aria-label="刷新统计" @click="load" />
      </div>
    </VCard>

    <VCard border class="list-card">
      <header><div><h3>已识别的测试资源</h3><p>清理操作仅覆盖下列带标记资源及其关联数据</p></div><VChip size="small">{{ summary.resource_items?.length || 0 }} 条</VChip></header>
      <VTable density="comfortable">
        <thead><tr><th>ID</th><th>资源编号</th><th>标题</th><th>状态</th></tr></thead>
        <tbody>
          <tr v-for="item in summary.resource_items" :key="item.id"><td>{{ item.id }}</td><td>{{ item.resource_no }}</td><td>{{ item.title }}</td><td><VChip size="x-small" :color="item.status===2?'success':'default'">{{ item.status===2?'已发布':'未发布' }}</VChip></td></tr>
          <tr v-if="!summary.resource_items?.length"><td colspan="4" class="empty">当前没有测试资源，可以安全打包发布</td></tr>
        </tbody>
      </VTable>
    </VCard>

    <VDialog v-model="dialog.open" max-width="440" persistent>
      <VCard class="confirm-card">
        <div class="confirm-icon" :class="dialog.action"><VIcon :icon="actionMeta.icon" size="28" /></div>
        <h3>{{ actionMeta.title }}</h3>
        <p v-if="dialog.action==='cleanup'">将永久删除已标记的测试资源、测试账号及关联订单和流水，真实数据不会处理。</p>
        <p v-else>将创建普通测试账号、VIP 测试账号，以及免费、付费折扣、会员专属和隐藏全文资源。</p>
        <VTextField v-model="dialog.input" :label="`请输入“${dialog.phrase}”`" variant="outlined" autofocus hide-details="auto" @keyup.enter="submit" />
        <div class="confirm-actions"><VBtn variant="text" :disabled="running" @click="dialog.open=false">取消</VBtn><VBtn :color="actionMeta.color" :loading="running" :disabled="!canSubmit" @click="submit">{{ actionMeta.button }}</VBtn></div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.test-data-page{display:grid;height:100%;min-height:0;padding:14px;gap:14px;overflow-y:auto;align-content:start}.release-alert{font-size:12px}.summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.summary-grid .v-card{display:flex;padding:18px;align-items:center;gap:13px}.summary-grid .v-icon{padding:11px;border-radius:11px;background:rgba(var(--v-theme-primary),.08)}.summary-grid div{display:grid;gap:3px}.summary-grid span{color:var(--admin-muted);font-size:12px}.summary-grid strong{font-size:24px}.action-card{display:flex;padding:18px;align-items:center;justify-content:space-between;gap:20px}.action-copy h3,.list-card h3{margin:0;font-size:15px}.action-copy p,.list-card header p{margin:4px 0 0;color:var(--admin-muted);font-size:11px}.actions{display:flex;align-items:center;gap:9px}.list-card{overflow:hidden}.list-card header{display:flex;padding:16px 18px;align-items:center;justify-content:space-between;border-bottom:1px solid var(--admin-border)}.empty{height:130px!important;color:var(--admin-muted);text-align:center!important}.confirm-card{display:grid;padding:24px;gap:13px;text-align:center}.confirm-icon{display:grid;width:54px;height:54px;margin:auto;place-items:center;border-radius:16px;background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}.confirm-icon.cleanup{background:rgba(var(--v-theme-error),.1);color:rgb(var(--v-theme-error))}.confirm-card h3{margin:0;font-size:18px}.confirm-card p{margin:0 0 4px;color:var(--admin-muted);font-size:12px;line-height:1.7}.confirm-actions{display:flex;justify-content:flex-end;gap:8px}@media(max-width:800px){.summary-grid{grid-template-columns:1fr}.action-card{align-items:stretch;flex-direction:column}.actions{flex-wrap:wrap}}
</style>
