<script setup>
import { getApiError } from '@/api/http'
import { getCapabilities, getRoles, getRoleUsers, saveRoleCapabilities, saveUserRoles } from '@/api/roles'
import { useNotificationStore } from '@/stores/notification'

const notify = useNotificationStore()
const tab = ref('roles')
const loading = ref(false)
const saving = ref(false)
const roles = ref([])
const capabilities = ref([])
const users = ref([])
const selectedRole = ref(null)
const selectedCapabilityIds = ref([])
const userRoleDrafts = reactive({})

const groupedCapabilities = computed(() => Object.entries(capabilities.value.reduce((groups, item) => {
  ;(groups[item.group || 'other'] ||= []).push(item)
  return groups
}, {})))
const groupNames = { system: '后台访问', dashboard: '控制台', resource: '资源', content: '内容', operation: '运营', user: '用户', commerce: '交易', setting: '系统设置' }

async function load() {
  loading.value = true
  try {
    const [roleData, capabilityData, userData] = await Promise.all([getRoles(), getCapabilities(), getRoleUsers()])
    roles.value = roleData || []
    capabilities.value = capabilityData || []
    users.value = userData || []
    users.value.forEach(user => { userRoleDrafts[user.id] = [...user.role_ids] })
    selectRole(roles.value.find(role => role.id === selectedRole.value?.id) || roles.value[0])
  } catch (error) { notify.error(getApiError(error, '角色权限加载失败')) }
  finally { loading.value = false }
}
function selectRole(role) {
  selectedRole.value = role || null
  selectedCapabilityIds.value = [...(role?.capability_ids || [])]
}
async function saveCapabilities() {
  if (!selectedRole.value) return
  saving.value = true
  try {
    const result = await saveRoleCapabilities(selectedRole.value.id, selectedCapabilityIds.value)
    selectedCapabilityIds.value = [...result.capability_ids]
    selectedRole.value.capability_ids = [...result.capability_ids]
    notify.success('角色权限已保存')
    await load()
  } catch (error) { notify.error(getApiError(error, '权限保存失败')) }
  finally { saving.value = false }
}
async function saveUser(user) {
  saving.value = true
  try {
    const result = await saveUserRoles(user.id, userRoleDrafts[user.id])
    userRoleDrafts[user.id] = [...result.role_ids]
    notify.success(`已更新 ${user.nickname || user.username} 的角色`)
    await load()
  } catch (error) { notify.error(getApiError(error, '用户角色保存失败')) }
  finally { saving.value = false }
}
onMounted(load)
</script>

<template>
  <div class="role-page">
    <VCard border class="toolbar-card">
      <div><h2>角色与权限</h2><p>权限归属于统一用户账号，修改后下一次接口请求立即生效。</p></div>
      <VBtn icon="mdi-refresh" variant="text" :loading="loading" @click="load" />
    </VCard>
    <VTabs v-model="tab" class="role-tabs" color="primary">
      <VTab value="roles" prepend-icon="mdi-shield-account-outline">角色能力</VTab>
      <VTab value="users" prepend-icon="mdi-account-key-outline">用户授权</VTab>
    </VTabs>
    <VWindow v-model="tab" class="role-window">
      <VWindowItem value="roles">
        <div class="role-layout">
          <VCard border class="role-list">
            <button v-for="role in roles" :key="role.id" type="button" :class="{ active: selectedRole?.id === role.id }" @click="selectRole(role)">
              <span><strong>{{ role.name }}</strong><small>{{ role.code }} · {{ role.users_count }} 人</small></span><VIcon icon="mdi-chevron-right" size="18" />
            </button>
          </VCard>
          <VCard v-if="selectedRole" border class="permission-panel">
            <header><div><h3>{{ selectedRole.name }}</h3><p>{{ selectedRole.description || '配置该角色允许执行的后台操作。' }}</p></div><VBtn color="primary" :loading="saving" @click="saveCapabilities">保存权限</VBtn></header>
            <VAlert v-if="selectedRole.code === 'administrator'" type="info" variant="tonal" density="compact">超级管理员始终拥有全部有效权限。</VAlert>
            <section v-for="[group, items] in groupedCapabilities" :key="group" class="capability-group">
              <h4>{{ groupNames[group] || group }}</h4>
              <div class="capability-grid">
                <VCheckbox v-for="item in items" :key="item.id" v-model="selectedCapabilityIds" :value="item.id" :disabled="selectedRole.code === 'administrator'" hide-details density="compact">
                  <template #label><span><b>{{ item.name }}</b><small>{{ item.description }}</small></span></template>
                </VCheckbox>
              </div>
            </section>
          </VCard>
        </div>
      </VWindowItem>
      <VWindowItem value="users">
        <VCard border class="user-panel">
          <div v-for="user in users" :key="user.id" class="user-row">
            <div class="user-info"><VAvatar color="primary" variant="tonal" size="38">{{ (user.nickname || user.username || 'U').slice(0, 1) }}</VAvatar><span><strong>{{ user.nickname || user.username }}</strong><small>#{{ user.id }} · {{ user.username }} · {{ user.email || '未绑定邮箱' }}</small></span></div>
            <VSelect v-model="userRoleDrafts[user.id]" :items="roles.filter(role => role.status === 1)" item-title="name" item-value="id" multiple chips closable-chips density="compact" variant="outlined" hide-details />
            <VBtn variant="tonal" color="primary" :loading="saving" @click="saveUser(user)">保存</VBtn>
          </div>
          <VEmptyState v-if="!users.length && !loading" icon="mdi-account-lock-outline" title="暂无后台用户" text="为用户分配后台角色后会显示在这里。" />
        </VCard>
      </VWindowItem>
    </VWindow>
  </div>
</template>

<style scoped>
.role-page{display:flex;height:100%;min-height:0;padding:12px 0;flex-direction:column;gap:12px}.toolbar-card{display:flex;padding:16px 18px;align-items:center;justify-content:space-between}.toolbar-card h2,.permission-panel h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg)}.toolbar-card p,.permission-panel p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}.role-tabs{flex:none;border:1px solid var(--admin-border);border-radius:12px;background:rgb(var(--v-theme-surface))}.role-window{min-height:0;flex:1}.role-window :deep(.v-window__container),.role-window :deep(.v-window-item){height:100%}.role-layout{display:grid;height:100%;min-height:0;grid-template-columns:240px minmax(0,1fr);gap:12px}.role-list,.permission-panel,.user-panel{height:100%;overflow:auto}.role-list{padding:8px}.role-list button{display:flex;width:100%;padding:12px;border:0;border-radius:9px;align-items:center;justify-content:space-between;background:transparent;color:var(--admin-heading);text-align:left;cursor:pointer}.role-list button:hover,.role-list button.active{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}.role-list span,.user-info span{display:grid;gap:3px}.role-list small,.user-info small{color:var(--admin-muted);font-size:var(--admin-font-xs)}.permission-panel{padding:18px}.permission-panel>header{display:flex;margin-bottom:14px;align-items:center;justify-content:space-between}.capability-group{padding:16px 0;border-bottom:1px solid var(--admin-border)}.capability-group h4{margin:0 0 10px;color:var(--admin-heading);font-size:var(--admin-font-md)}.capability-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px 12px}.capability-grid :deep(.v-label span){display:grid}.capability-grid b{color:var(--admin-heading);font-size:var(--admin-font-sm)}.capability-grid small{color:var(--admin-muted);font-size:var(--admin-font-xs)}.user-panel{padding:8px 18px}.user-row{display:grid;padding:14px 0;border-bottom:1px solid var(--admin-border);grid-template-columns:minmax(220px,1fr) minmax(300px,1.4fr) auto;align-items:center;gap:18px}.user-info{display:flex;align-items:center;gap:10px}.user-info strong{color:var(--admin-heading);font-size:var(--admin-font-sm)}@media(max-width:900px){.role-layout{grid-template-columns:1fr}.role-list{height:auto}.capability-grid{grid-template-columns:1fr}.user-row{grid-template-columns:1fr}}
</style>
