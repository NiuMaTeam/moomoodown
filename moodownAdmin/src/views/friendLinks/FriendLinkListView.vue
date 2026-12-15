<script setup>
import AppFilePickerDialog from '@/components/common/file/AppFilePickerDialog.vue'
import { useNotificationStore } from '@/stores/notification'
import { getApiError } from '@/api/http'
import { createFriendLink, deleteFriendLink, getFriendLinks, updateFriendLink, updateFriendLinkStatus } from '@/api/friendLinks'

const notify = useNotificationStore()
const loading = ref(false), saving = ref(false), dialog = ref(false), picker = ref(false), removeDialog = ref(false)
const items = ref([]), pendingRemove = ref(null), page = ref(1), pageSize = ref(20), total = ref(0)
const filters = ref({ keyword:'', status:'all' }), appliedFilters = ref({ keyword:'', status:'all' })
const blank = () => ({ id:null,name:'',url:'',description:'',logo_file_id:null,logo_url:'',target:'_blank',nofollow:0,status:1,sort:0 })
const form = ref(blank())
const headers = [{title:'站点',key:'site',sortable:false},{title:'链接地址',key:'url',sortable:false},{title:'打开方式',key:'target',align:'center',sortable:false},{title:'排序',key:'sort',align:'center'},{title:'状态',key:'status',align:'center',sortable:false},{title:'操作',key:'actions',align:'end',sortable:false}]
const searchFields = [{key:'keyword',type:'text',label:'搜索',placeholder:'站点名称 / 链接',icon:'mdi-magnify'},{key:'status',type:'select',label:'状态',items:[{title:'全部状态',value:'all'},{title:'已启用',value:'1'},{title:'已停用',value:'0'}]}]

async function load(showFeedback=false){loading.value=true;try{const params={page:page.value,page_size:pageSize.value};const keyword=appliedFilters.value.keyword.trim();if(keyword)params.keyword=keyword;if(appliedFilters.value.status!=='all')params.status=Number(appliedFilters.value.status);const r=await getFriendLinks(params);items.value=r?.items||r||[];total.value=Number(r?.pagination?.total??items.value.length);if(showFeedback)notify.success('友情链接已刷新')}catch(e){notify.error(getApiError(e,'友情链接加载失败'))}finally{loading.value=false}}
function search(){appliedFilters.value={...filters.value};if(page.value!==1){page.value=1;return}load()}
function reset(){filters.value={keyword:'',status:'all'};appliedFilters.value={...filters.value};if(page.value!==1){page.value=1;return}load()}
function edit(row=null){form.value=row?{...blank(),...row}:blank();dialog.value=true}
function picked(file){const value=Array.isArray(file)?file[0]:file;if(!value)return;form.value.logo_file_id=value.id;form.value.logo_url=value.url||''}
async function save(){if(!form.value.name.trim()||!form.value.url.trim()){notify.error('请填写站点名称和链接地址');return}saving.value=true;try{form.value.id?await updateFriendLink(form.value.id,form.value):await createFriendLink(form.value);dialog.value=false;notify.success('友情链接已保存');await load()}catch(e){notify.error(getApiError(e,'友情链接保存失败'))}finally{saving.value=false}}
async function toggle(row,value){const old=row.status;row.status=value?1:0;try{await updateFriendLinkStatus(row.id,row.status)}catch(e){row.status=old;notify.error(getApiError(e,'状态更新失败'))}}
function askRemove(row){pendingRemove.value=row;removeDialog.value=true}
async function remove(){if(!pendingRemove.value)return;try{await deleteFriendLink(pendingRemove.value.id);removeDialog.value=false;notify.success('友情链接已删除');await load()}catch(e){notify.error(getApiError(e,'删除失败'))}}
watch([page,pageSize],()=>load())
onMounted(load)
</script>

<template>
  <div class="link-page">
    <AppDataTablePage v-model:filters="filters" v-model:page="page" v-model:items-per-page="pageSize" :search-fields="searchFields" search-description="管理页脚与友情链接页面展示的合作站点" :headers="headers" :items="items" :total-items="total" :loading="loading" table-title="友情链接列表" create-text="新建链接" @search="search" @reset="reset" @refresh="load(true)" @create="edit()">
        <template #item.site="{item}"><div class="site-cell"><div class="site-logo"><VImg v-if="item.logo_url" :src="item.logo_url" width="34" height="34" contain/><VIcon v-else icon="mdi-link-variant" size="18"/></div><div><strong>{{item.name}}</strong><small>{{item.description||'暂无站点说明'}}</small></div></div></template>
        <template #item.url="{item}"><a :href="item.url" target="_blank" rel="noopener noreferrer">{{item.url}}</a></template>
        <template #item.target="{item}"><VChip size="small" variant="tonal">{{item.target==='_blank'?'新窗口':'当前窗口'}}</VChip></template>
        <template #item.status="{item}"><VSwitch :model-value="item.status===1" color="primary" density="compact" hide-details @update:model-value="toggle(item,$event)"/></template>
        <template #item.actions="{item}"><VBtn icon="mdi-pencil-outline" variant="text" size="small" @click="edit(item)"/><VBtn icon="mdi-delete-outline" color="error" variant="text" size="small" @click="askRemove(item)"/></template>
    </AppDataTablePage>

    <VDialog v-model="dialog" width="620">
      <VCard class="form-card"><header><div><h3>{{form.id?'编辑友情链接':'新建友情链接'}}</h3><p>启用后将自动显示在前台页脚，无需再修改代码。</p></div><VBtn icon="mdi-close" variant="text" @click="dialog=false"/></header>
        <div class="logo-row"><div class="logo-preview"><VImg v-if="form.logo_url" :src="form.logo_url" contain/><VIcon v-else icon="mdi-image-outline"/></div><div><VBtn variant="tonal" @click="picker=true">{{form.logo_url?'更换 Logo':'选择 Logo'}}</VBtn><VBtn v-if="form.logo_url" variant="text" color="error" @click="form.logo_url='';form.logo_file_id=null">移除</VBtn><small>可选，建议使用透明背景图片</small></div></div>
        <div class="grid"><VTextField v-model="form.name" label="站点名称" variant="outlined"/><VTextField v-model.number="form.sort" type="number" label="排序（越小越靠前）" variant="outlined"/><VTextField v-model="form.url" class="span-2" label="链接地址" placeholder="https://example.com" variant="outlined"/><VTextField v-model="form.description" class="span-2" label="站点说明（可选）" variant="outlined"/><VSelect v-model="form.target" label="打开方式" :items="[{title:'新窗口打开',value:'_blank'},{title:'当前窗口打开',value:'_self'}]" variant="outlined"/><div class="switches"><VSwitch v-model="form.nofollow" :true-value="1" :false-value="0" label="nofollow" color="primary" hide-details/><VSwitch v-model="form.status" :true-value="1" :false-value="0" label="启用" color="primary" hide-details/></div></div>
        <footer><VBtn variant="text" @click="dialog=false">取消</VBtn><VBtn color="primary" :loading="saving" @click="save">保存链接</VBtn></footer>
      </VCard>
    </VDialog>
    <VDialog v-model="removeDialog" width="410"><VCard class="confirm-card"><VIcon icon="mdi-alert-circle-outline" color="error" size="34"/><h3>删除友情链接</h3><p>确定删除“{{pendingRemove?.name}}”吗？删除后前台将立即停止展示。</p><footer><VBtn variant="text" @click="removeDialog=false">取消</VBtn><VBtn color="error" @click="remove">确认删除</VBtn></footer></VCard></VDialog>
    <AppFilePickerDialog v-model="picker" file-type="image" accept="image/*" subdir="friend-link" @confirm="picked"/>
  </div>
</template>

<style scoped>
.link-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}.form-card>header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}.form-card h3,.confirm-card h3{margin:0;font-size:18px}.form-card p{margin:4px 0 0;color:var(--admin-muted);font-size:12px}.site-cell{display:flex;max-width:360px;align-items:center;gap:10px}.site-cell>div:last-child{display:grid;min-width:0;gap:2px}.site-cell small{overflow:hidden;color:var(--admin-muted);font-size:11px;text-overflow:ellipsis;white-space:nowrap}.site-logo{display:grid;width:38px;height:38px;flex:0 0 38px;border:1px solid var(--admin-border);border-radius:9px;place-items:center}.form-card{padding:22px}.logo-row{display:flex;margin-bottom:18px;align-items:center;gap:12px}.logo-preview{display:grid;width:76px;height:58px;border:1px dashed var(--admin-border);border-radius:10px;place-items:center;overflow:hidden}.logo-preview :deep(.v-img){width:100%;height:100%}.logo-row>div:last-child{display:flex;flex-wrap:wrap;align-items:center;gap:6px}.logo-row small{width:100%;color:var(--admin-muted);font-size:11px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.span-2{grid-column:span 2}.switches{display:flex;min-height:56px;align-items:center;gap:18px}.form-card footer,.confirm-card footer{display:flex;margin-top:12px;justify-content:flex-end;gap:8px}.confirm-card{padding:24px;text-align:center}.confirm-card>p{margin:8px 0 4px;color:var(--admin-muted);font-size:12px;line-height:1.65}.confirm-card footer{justify-content:center}@media(max-width:650px){.link-page{height:auto;overflow:visible}.grid{grid-template-columns:1fr}.span-2{grid-column:auto}}
</style>
