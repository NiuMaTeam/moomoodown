<script setup>
import { getBaiduPanAuthorizeUrl, getBaiduPanStatus, unbindBaiduPan } from '@/api/baiduPan'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const notification = useNotificationStore()
const loading = ref(false)
const binding = ref(false)
const status = ref({
  configured: false,
  bound: false,
  baidu_name: '',
  expires_at: 0,
  bound_at: '',
  quota: null,
})

function formatBytes(bytes) {
  const n = Number(bytes || 0)
  if (n < 1024) return `${n} B`
  if (n < 1048576) return `${(n / 1024).toFixed(1)} KB`
  if (n < 1073741824) return `${(n / 1048576).toFixed(2)} MB`
  return `${(n / 1073741824).toFixed(2)} GB`
}

const expiresText = computed(() => {
  const ts = Number(status.value.expires_at || 0)
  if (!ts) return '—'
  return new Date(ts * 1000).toLocaleString()
})

async function loadStatus() {
  loading.value = true
  try {
    status.value = await getBaiduPanStatus()
  } catch (error) {
    notification.error(getApiError(error, '百度网盘状态加载失败'))
  } finally {
    loading.value = false
  }
}

async function bind() {
  binding.value = true
  try {
    const result = await getBaiduPanAuthorizeUrl()
    if (!result?.url) throw new Error('未返回授权地址')
    window.location.href = result.url
  } catch (error) {
    notification.error(getApiError(error, '获取授权地址失败'))
    binding.value = false
  }
}

async function unbind() {
  try {
    await unbindBaiduPan()
    notification.success('已解除百度网盘绑定')
    await loadStatus()
  } catch (error) {
    notification.error(getApiError(error, '解绑失败'))
  }
}

onMounted(loadStatus)

defineExpose({ loadStatus })
</script>

<template>
  <VCard border class="baidu-panel" elevation="0">
    <div class="baidu-panel__head">
      <div>
        <h3>百度网盘（资源附件）</h3>
        <p>平台共用账号。封面走七牛，资源包上传到网盘。请在 API 的 .env 配齐 AppID / AppKey / SecretKey / SignKey / ShareSecret 与回调地址。</p>
      </div>
      <VBtn icon="mdi-refresh" variant="text" size="small" :loading="loading" @click="loadStatus" />
    </div>

    <div class="baidu-panel__body">
      <div class="meta-row">
        <span>应用配置</span>
        <VChip size="small" variant="tonal" :color="status.configured ? 'success' : 'warning'">
          {{ status.configured ? '已配置' : '未配置' }}
        </VChip>
      </div>
      <div class="meta-row">
        <span>授权状态</span>
        <VChip size="small" variant="tonal" :color="status.bound ? 'success' : 'default'">
          {{ status.bound ? '已绑定' : '未绑定' }}
        </VChip>
      </div>
      <div v-if="status.bound" class="meta-row">
        <span>百度账号</span>
        <strong>{{ status.baidu_name || '—' }}</strong>
      </div>
      <div v-if="status.bound" class="meta-row">
        <span>Token 过期</span>
        <strong>{{ expiresText }}</strong>
      </div>
      <div v-if="status.quota" class="meta-row">
        <span>网盘容量</span>
        <strong>{{ formatBytes(status.quota.used) }} / {{ formatBytes(status.quota.total) }}</strong>
      </div>
    </div>

    <div class="baidu-panel__actions">
      <VBtn
        color="primary"
        :loading="binding"
        :disabled="!status.configured"
        prepend-icon="mdi-link-variant"
        @click="bind"
      >
        {{ status.bound ? '重新授权' : '授权绑定' }}
      </VBtn>
      <VBtn v-if="status.bound" variant="text" color="error" @click="unbind">解除绑定</VBtn>
    </div>
  </VCard>
</template>

<style scoped>
.baidu-panel{padding:16px;border-color:var(--admin-border)!important}
.baidu-panel__head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:12px}
.baidu-panel__head h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.baidu-panel__head p{margin:6px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.5}
.baidu-panel__body{display:grid;gap:8px}
.meta-row{display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:var(--admin-font-sm)}
.meta-row span{color:var(--admin-muted)}
.meta-row strong{color:var(--admin-heading);font-weight:600}
.baidu-panel__actions{display:flex;margin-top:14px;gap:8px}
</style>
