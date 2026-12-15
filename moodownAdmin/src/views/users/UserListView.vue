<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getMembershipLevels } from '@/api/membership'
import {
  cancelUserMembership,
  cancelUserVerification,
  getUsers,
  updateUserStatus,
} from '@/api/users'
import { getApiError } from '@/api/http'
import UserDetailDrawer from './components/UserDetailDrawer.vue'
import UserMembershipDialog from './components/UserMembershipDialog.vue'
import UserResetPasswordDialog from './components/UserResetPasswordDialog.vue'

const notification = useNotificationStore()
const defaultFilters = () => ({
  keyword: '',
  status: 'all',
  membershipStatus: 'all',
  membershipLevelId: 'all',
  dateRange: [],
})
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(20)
const totalItems = ref(0)
const loading = ref(false)
const users = ref([])
const levels = ref([])
const detailDrawer = ref(false)
const detailUserId = ref(null)
const detailDrawerRef = ref(null)
const membershipDialog = ref(false)
const membershipUser = ref(null)
const resetDialog = ref(false)
const resetUser = ref(null)
const cancelDialog = ref(false)
const verificationCancelDialog = ref(false)
const verificationCanceling = ref(null)
const canceling = ref(null)
let loadSeq = 0

const statusItems = [
  { title: '全部状态', value: 'all' },
  { title: '正常', value: '1' },
  { title: '禁用', value: '0' },
  { title: '注销', value: '2' },
]

const membershipStatusItems = [
  { title: '全部会员', value: 'all' },
  { title: '生效中', value: 'active' },
  { title: '已过期/取消', value: 'expired' },
  { title: '未开通', value: 'none' },
]

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '用户搜索', placeholder: '用户名 / 昵称 / 邮箱 / 手机', icon: 'mdi-magnify' },
  { key: 'status', type: 'select', label: '账号状态', items: statusItems },
  { key: 'membershipStatus', type: 'select', label: '会员状态', items: membershipStatusItems },
  {
    key: 'membershipLevelId',
    type: 'select',
    label: '会员档位',
    items: [
      { title: '全部档位', value: 'all' },
      ...levels.value.map((item) => ({ title: item.name, value: String(item.id) })),
    ],
  },
  { key: 'dateRange', type: 'daterange', label: '注册时间' },
])

const headers = [
  { title: '用户', key: 'user', sortable: false },
  { title: '联系方式', key: 'contact', sortable: false },
  { title: '会员', key: 'membership', sortable: false },
  { title: '积分 / 余额', key: 'assets', align: 'end', sortable: false },
  { title: '注册时间', key: 'created_at', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

const statusMeta = {
  0: { title: '禁用', color: 'warning' },
  1: { title: '正常', color: 'success' },
  2: { title: '注销', color: 'error' },
}

const membershipStatusMeta = {
  0: { title: '未生效', color: 'default' },
  1: { title: '生效中', color: 'success' },
  2: { title: '已过期', color: 'warning' },
  3: { title: '已取消', color: 'error' },
}

function buildListParams() {
  const f = appliedFilters.value
  const params = {
    page: page.value,
    page_size: itemsPerPage.value < 0 ? 100 : itemsPerPage.value,
  }
  const keyword = String(f.keyword || '').trim()
  if (keyword) params.keyword = keyword
  if (f.status && f.status !== 'all') params.status = Number(f.status)
  if (f.membershipStatus && f.membershipStatus !== 'all') params.membership_status = f.membershipStatus
  if (f.membershipLevelId && f.membershipLevelId !== 'all') params.membership_level_id = Number(f.membershipLevelId)
  const range = Array.isArray(f.dateRange) ? f.dateRange : []
  if (range[0]) params.created_from = range[0]
  if (range[1]) params.created_to = range[1]
  return params
}

async function loadLevels() {
  try {
    const result = await getMembershipLevels({ status: 1 })
    levels.value = Array.isArray(result) ? result : (result?.items || [])
  } catch (error) {
    notification.error(getApiError(error, '会员档位加载失败'))
  }
}

async function loadUsers(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getUsers(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || [])
    const pagination = result?.pagination || {}
    users.value = rows
    totalItems.value = Number(pagination.total ?? rows.length)
    if (showFeedback) notification.success('会员列表已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '会员列表加载失败'))
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

function search() {
  appliedFilters.value = { ...filters.value }
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadUsers()
}

function resetSearch() {
  filters.value = defaultFilters()
  appliedFilters.value = defaultFilters()
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadUsers()
}

function openDetail(item) {
  detailUserId.value = item.id
  detailDrawer.value = true
}

function openMembership(item) {
  membershipUser.value = item
  membershipDialog.value = true
}

function openResetPassword(item) {
  resetUser.value = item
  resetDialog.value = true
}

function askCancelMembership(item) {
  canceling.value = item
  cancelDialog.value = true
}

async function toggleStatus(item, enabled) {
  const next = enabled ? 1 : 0
  const prev = item.status
  item.status = next
  try {
    const updated = await updateUserStatus(item.id, next)
    Object.assign(item, updated)
    notification.success(next === 1 ? '已启用账号' : '已禁用账号')
  } catch (error) {
    item.status = prev
    notification.error(getApiError(error, '状态更新失败'))
  }
}

async function confirmCancelMembership() {
  try {
    const updated = await cancelUserMembership(canceling.value.id)
    patchUserRow(updated)
    cancelDialog.value = false
    notification.success('会员已取消')
    if (detailDrawer.value && detailUserId.value === updated.id) {
      detailDrawerRef.value?.refresh?.()
    }
  } catch (error) {
    notification.error(getApiError(error, '取消会员失败'))
  }
}

function askCancelVerification(item) {
  verificationCanceling.value = item
  verificationCancelDialog.value = true
}

async function confirmCancelVerification() {
  try {
    const updated = await cancelUserVerification(verificationCanceling.value.id)
    patchUserRow(updated)
    verificationCancelDialog.value = false
    notification.success('用户认证已取消')
    detailDrawerRef.value?.refresh?.()
  } catch (error) {
    notification.error(getApiError(error, '取消认证失败'))
  }
}

function onMembershipSuccess(updated) {
  patchUserRow(updated)
  if (detailDrawer.value && detailUserId.value === updated.id) {
    detailDrawerRef.value?.refresh?.()
  }
}

function onResetSuccess() {
  if (detailDrawer.value && detailUserId.value === resetUser.value?.id) {
    detailDrawerRef.value?.refresh?.()
  }
}

function patchUserRow(updated) {
  if (!updated?.id) return
  const idx = users.value.findIndex((row) => row.id === updated.id)
  if (idx < 0) return
  const next = {
    ...users.value[idx],
    ...updated,
    membership: updated.membership !== undefined ? updated.membership : users.value[idx].membership,
    growth: updated.growth !== undefined ? updated.growth : users.value[idx].growth,
  }
  // 列表行不需要订单明细
  delete next.orders
  delete next.membership_orders
  users.value[idx] = next
}

function displayName(item) {
  return item.nickname || item.username || `用户 #${item.id}`
}

function membershipLabel(item) {
  const m = item.membership
  if (!m) return '未开通'
  return m.level_name || '会员'
}

function membershipExpireText(item) {
  const m = item.membership
  if (!m) return '普通用户'
  if (m.status !== 1) return membershipStatusMeta[m.status]?.title || '未生效'
  if (m.is_permanent || !m.expires_at) return '永久有效'
  return `至 ${m.expires_at.slice(0, 10)}`
}

function membershipBadgeStyle(item) {
  const m = item.membership
  if (!m || m.status !== 1) {
    return {
      background: 'rgba(var(--v-theme-on-surface), 0.06)',
      color: 'rgb(var(--v-theme-on-surface))',
      opacity: '0.72',
    }
  }
  const color = m.level_color || '#C9A227'
  return {
    background: `${color}22`,
    color,
    borderColor: `${color}55`,
  }
}

watch([page, itemsPerPage], () => {
  loadUsers()
})

onMounted(async () => {
  await Promise.all([loadUsers(), loadLevels()])
})
</script>

<template>
  <div class="user-page">
    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="按账号、会员状态和注册时间筛选注册会员"
      :headers="headers"
      :items="users"
      :total-items="totalItems"
      :loading="loading"
      table-title="会员列表"
      :show-create="false"
      @search="search"
      @reset="resetSearch"
      @refresh="loadUsers(true)"
    >
      <template #item.user="{ item }">
        <div class="user-cell">
          <VAvatar size="36" :color="item.avatar_url ? undefined : 'primary'">
            <VImg v-if="item.avatar_url" :src="item.avatar_url" cover />
            <span v-if="!item.avatar_url">{{ displayName(item).slice(0, 1).toUpperCase() }}</span>
          </VAvatar>
          <div>
            <span class="identity-name"><strong>{{ displayName(item) }}</strong><VTooltip v-if="item.verification" :text="item.verification.name" location="top"><template #activator="{ props }"><span v-bind="props" class="verify-mark"><img v-if="item.verification.icon_url" :src="item.verification.icon_url"><VIcon v-else icon="mdi-check-decagram"/></span></template></VTooltip></span>
            <small>@{{ item.username }} · ID {{ item.id }}</small>
          </div>
        </div>
      </template>

      <template #item.contact="{ item }">
        <div class="contact-cell">
          <span>{{ item.email || '—' }}</span>
          <small>{{ item.mobile || item.register_source || '—' }}</small>
        </div>
      </template>

      <template #item.membership="{ item }">
        <div class="membership-cell">
          <span
            class="membership-badge"
            :class="{ 'is-active': item.membership?.status === 1 }"
            :style="membershipBadgeStyle(item)"
          >
            {{ membershipLabel(item) }}
          </span>
          <small>{{ membershipExpireText(item) }}</small>
        </div>
      </template>

      <template #item.assets="{ item }">
        <div class="assets-cell">
          <strong>{{ Number(item.points || 0).toLocaleString() }}</strong>
          <small>¥ {{ item.balance || '0.00' }}</small>
        </div>
      </template>

      <template #item.created_at="{ item }">
        <span class="time-cell">{{ item.created_at || '—' }}</span>
      </template>

      <template #item.status="{ item }">
        <div class="status-cell">
          <VSwitch
            v-if="item.status !== 2"
            :model-value="item.status === 1"
            color="success"
            density="compact"
            hide-details
            @update:model-value="toggleStatus(item, $event)"
          />
          <VChip v-else size="small" variant="tonal" :color="statusMeta[item.status]?.color">
            {{ statusMeta[item.status]?.title }}
          </VChip>
        </div>
      </template>

      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn icon="mdi-eye-outline" variant="text" size="small" title="详情" @click="openDetail(item)" />
          <VMenu location="bottom end">
            <template #activator="{ props: menuProps }">
              <VBtn v-bind="menuProps" icon="mdi-dots-horizontal" variant="text" size="small" />
            </template>
            <VList density="compact" min-width="168" class="action-menu">
              <VListItem title="开通 / 续期会员" prepend-icon="mdi-crown-outline" @click="openMembership(item)" />
              <VListItem title="重置密码" prepend-icon="mdi-key-outline" @click="openResetPassword(item)" />
              <VListItem
                v-if="item.membership?.status === 1"
                title="取消会员"
                prepend-icon="mdi-cancel"
                class="text-error"
                @click="askCancelMembership(item)"
              />
            </VList>
          </VMenu>
        </div>
      </template>
    </AppDataTablePage>

    <UserDetailDrawer
      ref="detailDrawerRef"
      v-model="detailDrawer"
      :user-id="detailUserId"
      @grant="openMembership"
      @cancel="askCancelMembership"
      @reset-password="openResetPassword"
      @cancel-verification="askCancelVerification"
    />

    <VDialog v-model="verificationCancelDialog" width="420">
      <VCard class="confirm-card"><VCardTitle>取消用户认证</VCardTitle><VCardText>确定取消「{{ displayName(verificationCanceling || {}) }}」当前的认证标识吗？取消后前台会立即停止展示。</VCardText><VCardActions><VSpacer/><VBtn variant="text" @click="verificationCancelDialog=false">返回</VBtn><VBtn color="error" @click="confirmCancelVerification">确认取消</VBtn></VCardActions></VCard>
    </VDialog>
    <UserMembershipDialog
      v-model="membershipDialog"
      :user="membershipUser"
      :levels="levels"
      @success="onMembershipSuccess"
    />
    <UserResetPasswordDialog
      v-model="resetDialog"
      :user="resetUser"
      @success="onResetSuccess"
    />

    <VDialog v-model="cancelDialog" width="420">
      <VCard class="confirm-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>取消会员</h3>
        <p>确定取消「{{ displayName(canceling || {}) }}」的会员权益吗？取消后可再次开通。</p>
        <div>
          <VBtn variant="text" @click="cancelDialog = false">取消</VBtn>
          <VBtn color="error" @click="confirmCancelMembership">确认取消</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.user-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}
.user-cell,.contact-cell,.membership-cell,.assets-cell{display:grid;gap:2px}
.user-cell{display:flex;min-width:180px;align-items:center;gap:10px}
.user-cell>div{display:grid}
.identity-name{display:flex;align-items:center;gap:5px}.verify-mark{display:inline-flex;width:18px;height:18px;align-items:center;justify-content:center;color:rgb(var(--v-theme-primary));cursor:help}.verify-mark img{width:17px;height:17px;object-fit:contain}.verify-mark :deep(.v-icon){font-size:17px}
.user-cell strong,.assets-cell strong{font-size:var(--admin-font-md);font-weight:600;color:var(--admin-heading)}
.user-cell small,.contact-cell small,.membership-cell small,.assets-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.membership-cell{min-width:110px}
.membership-badge{display:inline-flex;width:fit-content;max-width:100%;padding:2px 8px;align-items:center;border:1px solid transparent;border-radius:999px;font-size:var(--admin-font-xs);font-weight:600;line-height:1.4;white-space:nowrap}
.membership-badge.is-active{border-style:solid}
.contact-cell span,.time-cell{font-size:var(--admin-font-sm);color:var(--admin-heading)}
.assets-cell{text-align:right;font-variant-numeric:tabular-nums}
.status-cell{display:flex;justify-content:center;align-items:center}
.row-actions{display:flex;justify-content:flex-end}
.action-menu{padding:5px;border:1px solid var(--admin-border)}
.action-menu :deep(.v-list-item){min-height:34px;border-radius:6px;font-size:var(--admin-font-sm)}
.confirm-card{padding:24px;text-align:center}
.confirm-card>.v-icon{margin:auto}
.confirm-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.confirm-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:var(--admin-line-normal)}
.confirm-card>div{display:flex;justify-content:center;gap:8px}
@media(max-width:700px){.user-page{height:auto;overflow:visible}}
</style>
