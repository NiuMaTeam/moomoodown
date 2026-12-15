<script setup>
import { PhCheckCircle, PhSealCheck } from '@phosphor-icons/vue'
definePageMeta({ layout: 'user-center' })
const { fetchVerification, applyVerification, cancelVerification } = useUserApi()
const { fetchOverview } = useUserApi()
const { updateProfile } = useAuthState()
const { toastSuccess, toastError } = useAppToast()
const { data, refresh } = await useAsyncData('user-verification', fetchVerification)
const saving = ref(false)
const cancelDialog = ref(false)
const form = reactive({ verification_type_id: null, real_name: '', contact: '', statement: '' })
const application = computed(() => data.value?.application || null)
const types = computed(() => data.value?.types || [])
const selectedType = computed(() => types.value.find(item => item.id === form.verification_type_id) || null)
const typeKeyword = ref('')
const filteredTypes = computed(() => {
  const keyword = typeKeyword.value.trim().toLowerCase()
  if (!keyword) return types.value
  return types.value.filter(item => `${item.name} ${item.description}`.toLowerCase().includes(keyword))
})
const statusLabel = { pending: '审核中', approved: '已认证', rejected: '未通过' }
async function submit(){if(!form.verification_type_id||!form.real_name.trim()||!form.contact.trim()||!form.statement.trim()){toastError('请完整填写认证资料');return}saving.value=true;try{await applyVerification({...form});toastSuccess('认证申请已提交');await refresh()}catch(e){toastError(e?.data?.message||e?.message||'提交失败')}finally{saving.value=false}}
async function confirmCancel(){saving.value=true;try{await cancelVerification();cancelDialog.value=false;await refresh();const overview=await fetchOverview();if(overview?.user)updateProfile(overview.user);await refreshNuxtData();toastSuccess('认证已取消，现在可以重新申请')}catch(e){toastError(e?.data?.message||e?.message||'取消失败')}finally{saving.value=false}}
</script>
<template>
  <section class="verification-page">
    <VCard class="verification-card" rounded="xl" elevation="0">
      <header><span><PhSealCheck weight="duotone" /></span><div><h1>申请认证</h1><p>认证通过后，专属标识会展示在全站用户名后方。</p></div></header>
      <div v-if="application && application.status !== 'rejected'" class="current-status">
        <img v-if="application.icon_url" :src="application.icon_url" :alt="application.type_name"><PhCheckCircle v-else />
        <div><strong>{{ application.type_name }} · {{ statusLabel[application.status] }}</strong><p>{{ application.status === 'pending' ? '资料正在审核，请耐心等待。' : '认证标识已在全站生效；如需更换认证类型，请先取消当前认证。' }}</p></div><VBtn variant="tonal" color="error" size="small" :loading="saving" @click="cancelDialog=true">{{application.status==='pending'?'撤回申请':'取消认证'}}</VBtn>
      </div>
      <template v-else>
        <div class="type-picker">
          <div class="type-picker-head"><strong>选择认证类型</strong><VTextField v-if="types.length>6" v-model="typeKeyword" density="compact" variant="outlined" prepend-inner-icon="mdi-magnify" placeholder="搜索认证类型" hide-details clearable/></div>
          <div class="type-options">
            <button v-for="item in filteredTypes" :key="item.id" type="button" :class="{active:form.verification_type_id===item.id}" @click="form.verification_type_id=item.id">
              <img v-if="item.icon_url" :src="item.icon_url" :alt="item.name"><PhSealCheck v-else/><span><strong>{{item.name}}</strong><small>{{item.description}}</small></span><VIcon :icon="form.verification_type_id===item.id?'mdi-check-circle':'mdi-chevron-right'"/>
            </button>
            <div v-if="!filteredTypes.length" class="type-empty">没有找到相关认证类型</div>
          </div>
        </div>
        <VAlert v-if="selectedType?.requirements" type="info" variant="tonal" density="compact">{{ selectedType.requirements }}</VAlert>
        <div class="form-grid"><VTextField v-model="form.real_name" label="真实姓名 / 机构名称" variant="outlined"/><VTextField v-model="form.contact" label="联系方式" variant="outlined"/><VTextarea v-model="form.statement" class="full" label="认证说明" variant="outlined" rows="5" counter="1000"/></div>
        <VBtn color="primary" :loading="saving" @click="submit">提交认证申请</VBtn>
        <VAlert v-if="application?.status==='rejected'" type="error" variant="tonal" density="compact">上次申请未通过：{{ application.review_note || '请完善资料后重新提交' }}</VAlert>
      </template>
    </VCard>
    <VDialog v-model="cancelDialog" width="430"><VCard class="cancel-card"><h3>{{application?.status==='pending'?'撤回认证申请':'取消当前认证'}}</h3><p>{{application?.status==='pending'?'撤回后可以立即重新选择其他认证类型。':'取消后认证图标会立即从全站移除，之后才能申请其他认证。'}}</p><footer><VBtn variant="text" @click="cancelDialog=false">返回</VBtn><VBtn color="error" :loading="saving" @click="confirmCancel">确认{{application?.status==='pending'?'撤回':'取消'}}</VBtn></footer></VCard></VDialog>
  </section>
</template>
<style scoped>
.verification-page{padding:0 0 24px}.verification-card{padding:24px;border:1px solid rgba(var(--v-theme-on-surface),.1);background:rgb(var(--v-theme-surface))}.verification-card>header{display:flex;align-items:center;gap:13px}.verification-card>header>span{display:grid;width:44px;height:44px;place-items:center;border-radius:13px;background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}.verification-card header svg{width:25px;height:25px}.verification-card h1{margin:0;font-size:19px}.verification-card header p,.current-status p{margin:4px 0 0;color:rgba(var(--v-theme-on-surface),.55);font-size:12px}.type-picker{margin:22px 0 12px}.type-picker-head{display:flex;margin-bottom:9px;align-items:center;justify-content:space-between;gap:12px}.type-picker-head>strong{font-size:13px}.type-picker-head>.v-input{max-width:260px}.type-options{display:grid;max-height:230px;padding:4px;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;overflow-y:auto}.type-options button{display:grid;min-width:0;min-height:62px;padding:9px 11px;grid-template-columns:30px minmax(0,1fr) 18px;align-items:center;gap:9px;border:1px solid rgba(var(--v-theme-on-surface),.1);border-radius:9px;background:rgba(var(--v-theme-on-surface),.018);color:inherit;text-align:left;cursor:pointer;transition:.18s ease}.type-options button:hover{border-color:rgba(var(--v-theme-primary),.35);background:rgba(var(--v-theme-primary),.035)}.type-options button.active{border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.08);box-shadow:0 0 0 2px rgba(var(--v-theme-primary),.06)}.type-options button>img,.type-options button>svg{width:27px;height:27px;color:rgb(var(--v-theme-primary));object-fit:contain}.type-options button>span{display:grid;min-width:0;gap:3px}.type-options strong,.type-options small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.type-options strong{font-size:12px}.type-options small{color:rgba(var(--v-theme-on-surface),.52);font-size:9px}.type-options button>.v-icon{font-size:16px;color:rgba(var(--v-theme-on-surface),.35)}.type-options button.active>.v-icon{color:rgb(var(--v-theme-primary))}.type-empty{padding:25px;grid-column:1/-1;color:rgba(var(--v-theme-on-surface),.5);font-size:12px;text-align:center}.form-grid{display:grid;margin-top:18px;grid-template-columns:1fr 1fr;gap:12px}.form-grid .full{grid-column:1/-1}.current-status{display:flex;margin-top:22px;padding:20px;align-items:center;gap:14px;border-radius:13px;background:rgba(var(--v-theme-primary),.07)}.current-status img,.current-status>svg{width:42px;height:42px;color:rgb(var(--v-theme-primary));object-fit:contain}.verification-card>.v-btn{margin-top:4px}.verification-card>.v-alert{margin-top:16px;font-size:12px}@media(max-width:650px){.type-picker-head{align-items:stretch;flex-direction:column}.type-picker-head>.v-input{max-width:none}.type-options,.form-grid{grid-template-columns:1fr}.form-grid .full{grid-column:auto}}
.current-status .v-btn{margin-left:auto;flex:none}
.cancel-card{padding:22px}.cancel-card h3{margin:0;font-size:17px}.cancel-card p{margin:10px 0 20px;color:rgba(var(--v-theme-on-surface),.58);font-size:12px;line-height:1.7}.cancel-card footer{display:flex;justify-content:flex-end;gap:8px}
@media(max-width:650px){.current-status{align-items:flex-start;flex-wrap:wrap}.current-status .v-btn{width:100%;margin-left:0}}
.type-picker-head>strong{font-size:13px;font-weight:650;line-height:1.4}.type-options button>span{gap:4px}.type-options strong{font-size:12px;font-weight:650;line-height:1.35}.type-options small{font-size:10px;line-height:1.45}.current-status strong{font-size:13px;font-weight:650}.current-status p{font-size:11px;line-height:1.55}
</style>
