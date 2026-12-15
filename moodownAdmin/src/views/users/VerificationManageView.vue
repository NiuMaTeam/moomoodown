<script setup>
import AppFilePickerDialog from '@/components/common/file/AppFilePickerDialog.vue'
import { useNotificationStore } from '@/stores/notification'
import { getApiError } from '@/api/http'
import { createVerificationType, deleteVerificationType, getVerificationApplications, getVerificationTypes, reviewVerification, updateVerificationType } from '@/api/verifications'

const notify = useNotificationStore()
const tab = ref('applications')
const loading = ref(false)
const typeDialog = ref(false)
const picker = ref(false)
const reviewDialog = ref(false)
const reviewSaving = ref(false)
const types = ref([])
const applications = ref([])
const status = ref('pending')
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)
const headers = [
  { title:'用户', key:'user', sortable:false }, { title:'认证方式', key:'type', sortable:false },
  { title:'申请资料', key:'detail', sortable:false }, { title:'状态', key:'status', sortable:false, align:'center' },
  { title:'操作', key:'actions', sortable:false, align:'end' },
]
const blank = () => ({ id:null,name:'',code:'',description:'',requirements:'',icon_file_id:null,icon_url:'',status:1,sort:0 })
const form = ref(blank())
const reviewForm = ref({ item:null, status:'approved', review_note:'' })

async function load(){loading.value=true;try{types.value=await getVerificationTypes()||[];const r=await getVerificationApplications({page:page.value,page_size:pageSize.value,status:status.value||undefined});applications.value=r?.items||r||[];total.value=Number(r?.pagination?.total??r?.total??applications.value.length)}catch(e){notify.error(getApiError(e,'认证数据加载失败'))}finally{loading.value=false}}
function edit(item=null){form.value=item?{...blank(),...item}:blank();typeDialog.value=true}
function picked(value){const file=Array.isArray(value)?value[0]:value;if(!file)return;form.value.icon_file_id=file.id;form.value.icon_url=file.url}
async function save(){try{form.value.id?await updateVerificationType(form.value.id,form.value):await createVerificationType(form.value);typeDialog.value=false;notify.success('认证类型已保存');await load()}catch(e){notify.error(getApiError(e,'保存失败'))}}
async function remove(item){if(!window.confirm(`确定删除「${item.name}」吗？`))return;try{await deleteVerificationType(item.id);notify.success('认证类型已删除');await load()}catch(e){notify.error(getApiError(e,'删除失败'))}}
function openReview(item,value){reviewForm.value={item,status:value,review_note:''};reviewDialog.value=true}
async function submitReview(){if(reviewForm.value.status==='rejected'&&!reviewForm.value.review_note.trim()){notify.error('请填写驳回原因');return}reviewSaving.value=true;try{await reviewVerification(reviewForm.value.item.id,{status:reviewForm.value.status,review_note:reviewForm.value.review_note.trim()});reviewDialog.value=false;notify.success(reviewForm.value.status==='approved'?'认证已通过':'认证已驳回');await load()}catch(e){notify.error(getApiError(e,'审核失败'))}finally{reviewSaving.value=false}}
watch(status,()=>{page.value=1;load()});watch(page,load);watch(pageSize,()=>{page.value=1;load()});onMounted(load)
</script>

<template>
  <div class="verify-page">
    <VCard border class="panel">
      <header><div><h2>用户认证</h2><p>配置认证方式与徽标，并审核用户提交的认证资料。</p></div><VBtn v-if="tab==='types'" color="primary" prepend-icon="mdi-plus" @click="edit()">新增认证</VBtn></header>
      <VTabs v-model="tab" color="primary"><VTab value="applications">认证审核</VTab><VTab value="types">认证类型</VTab></VTabs>
      <VWindow v-model="tab">
        <VWindowItem value="applications">
          <AppDataTablePage :filters="{}" :headers="headers" :items="applications" :total-items="total" :loading="loading" table-title="认证申请" :show-create="false" :page="page" :items-per-page="pageSize" density="compact" @update:page="page=$event" @update:items-per-page="pageSize=$event" @refresh="load">
            <template #toolbar-append><VSelect v-model="status" class="status-filter" :items="[{title:'待审核',value:'pending'},{title:'已通过',value:'approved'},{title:'未通过',value:'rejected'},{title:'全部',value:''}]" density="compact" variant="outlined" hide-details/></template>
            <template #item.user="{item}"><div class="user"><VAvatar size="30" color="primary"><VImg v-if="item.avatar_url" :src="item.avatar_url" cover/><span v-else>{{String(item.user_name||'用').slice(0,1)}}</span></VAvatar><span>{{item.user_name}}</span></div></template>
            <template #item.type="{item}"><div class="type"><img v-if="item.icon_url" :src="item.icon_url"><VIcon v-else icon="mdi-check-decagram" color="primary"/>{{item.type_name}}</div></template>
            <template #item.detail="{item}"><div class="detail-cell"><strong>{{item.real_name}}</strong><small>{{item.contact}} · {{item.statement}}</small></div></template>
            <template #item.status="{item}"><VChip size="small" :color="item.status==='approved'?'success':item.status==='rejected'?'error':'warning'">{{item.status==='approved'?'已通过':item.status==='rejected'?'未通过':'待审核'}}</VChip></template>
            <template #item.actions="{item}"><template v-if="item.status==='pending'"><VBtn size="small" color="success" variant="text" @click="openReview(item,'approved')">通过</VBtn><VBtn size="small" color="error" variant="text" @click="openReview(item,'rejected')">驳回</VBtn></template><span v-else class="done-text">已处理</span></template>
          </AppDataTablePage>
        </VWindowItem>
        <VWindowItem value="types"><div class="type-list"><VCard v-for="item in types" :key="item.id" border><img v-if="item.icon_url" :src="item.icon_url"><VIcon v-else icon="mdi-check-decagram" color="primary"/><div><strong>{{item.name}}</strong><small>{{item.description}}</small></div><VChip size="x-small" :color="item.status?'success':'default'">{{item.status?'启用':'停用'}}</VChip><VBtn icon="mdi-pencil-outline" size="small" variant="text" @click="edit(item)"/><VBtn icon="mdi-delete-outline" size="small" variant="text" color="error" @click="remove(item)"/></VCard></div></VWindowItem>
      </VWindow>
    </VCard>

    <VDialog v-model="reviewDialog" width="470" persistent>
      <VCard class="review-card"><header><div><h3>{{reviewForm.status==='approved'?'确认通过认证':'驳回认证申请'}}</h3><p>{{reviewForm.item?.user_name}} · {{reviewForm.item?.type_name}}</p></div><VBtn icon="mdi-close" variant="text" @click="reviewDialog=false"/></header><VAlert :type="reviewForm.status==='approved'?'success':'warning'" variant="tonal" density="compact">{{reviewForm.status==='approved'?'通过后认证徽标将立即在前台生效。':'驳回原因会展示给申请用户，请填写明确原因。'}}</VAlert><VTextarea v-if="reviewForm.status==='rejected'" v-model="reviewForm.review_note" label="驳回原因" placeholder="例如：认证资料不完整，请补充作品主页或机构信息" variant="outlined" rows="4" counter="500" autofocus/><footer><VBtn variant="text" @click="reviewDialog=false">取消</VBtn><VBtn :color="reviewForm.status==='approved'?'success':'error'" :loading="reviewSaving" @click="submitReview">{{reviewForm.status==='approved'?'确认通过':'确认驳回'}}</VBtn></footer></VCard>
    </VDialog>

    <VDialog v-model="typeDialog" width="620"><VCard class="form"><header><h3>{{form.id?'编辑认证类型':'新增认证类型'}}</h3><VBtn icon="mdi-close" variant="text" @click="typeDialog=false"/></header><div class="icon-row"><img v-if="form.icon_url" :src="form.icon_url"><VIcon v-else icon="mdi-check-decagram"/><VBtn variant="tonal" @click="picker=true">上传认证图标</VBtn></div><div class="grid"><VTextField v-model="form.name" label="认证名称" variant="outlined"/><VTextField v-model="form.code" label="认证标识" variant="outlined"/><VTextField v-model.number="form.sort" type="number" label="排序" variant="outlined"/><VSwitch v-model="form.status" :true-value="1" :false-value="0" label="启用" color="primary"/><VTextarea v-model="form.description" class="full" label="认证简介" variant="outlined"/><VTextarea v-model="form.requirements" class="full" label="申请要求" variant="outlined"/></div><footer><VBtn variant="text" @click="typeDialog=false">取消</VBtn><VBtn color="primary" @click="save">保存</VBtn></footer></VCard></VDialog>
    <AppFilePickerDialog v-model="picker" file-type="image" accept="image/*" subdir="verification" @confirm="picked"/>
  </div>
</template>

<style scoped>
.verify-page{height:100%;min-height:0;padding:12px 0}.panel{display:flex;height:100%;min-height:0;padding:18px;flex-direction:column;overflow:hidden}.panel>header,.form>header,.review-card>header{display:flex;align-items:center;justify-content:space-between;flex:none}.panel h2,.form h3,.review-card h3{margin:0;font-size:18px}.panel header p,.review-card header p{margin:4px 0 15px;color:var(--admin-muted);font-size:12px}.review-card header p{margin-bottom:0}.panel>.v-tabs{margin-bottom:12px;flex:none}.panel :deep(.v-window){display:flex;height:100%;min-height:0;flex:1}.panel :deep(.v-window__container){width:100%;height:100%;min-height:0}.panel :deep(.v-window-item){width:100%;height:100%;min-height:0}.panel :deep(.v-window-item--active){display:flex;flex-direction:column}.panel :deep(.app-data-table-page){height:100%;min-height:0;flex:1}.status-filter{width:150px}.user,.type{display:flex;align-items:center;gap:8px}.type img,.type-list img,.icon-row img{width:26px;height:26px;object-fit:contain}.detail-cell{display:grid;max-width:420px;gap:3px}.detail-cell small{overflow:hidden;color:var(--admin-muted);font-size:10px;text-overflow:ellipsis;white-space:nowrap}.done-text{color:var(--admin-muted);font-size:11px}.type-list{display:grid;padding:6px 0 18px;gap:10px;overflow:auto}.type-list>.v-card{display:grid;padding:13px;grid-template-columns:34px minmax(0,1fr) auto 34px 34px;align-items:center;gap:9px}.type-list div{display:grid}.type-list small{color:var(--admin-muted);font-size:11px}.form,.review-card{padding:20px}.review-card>.v-alert{margin:18px 0 14px;font-size:12px}.icon-row{display:flex;margin:18px 0;align-items:center;gap:10px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.full{grid-column:1/-1}.form footer,.review-card footer{display:flex;margin-top:8px;justify-content:flex-end;gap:8px}
</style>
