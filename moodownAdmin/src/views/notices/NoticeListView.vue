<script setup>
import AppFilePickerDialog from '@/components/common/file/AppFilePickerDialog.vue'
import AppRichEditor from '@/components/common/form/AppRichEditor.vue'
import { useNotificationStore } from '@/stores/notification'
import { getApiError } from '@/api/http'
import { createNotice, deleteNotice, getNotices, updateNotice, updateNoticeStatus } from '@/api/notices'

const notify = useNotificationStore()
const loading = ref(false), saving = ref(false), dialog = ref(false), picker = ref(false), items = ref([])
const blank = () => ({ id:null,title:'',content:'',image_file_id:null,image_url:'',button_text:'查看详情',button_url:'',status:1,sort:0,started_at:'',ended_at:'',is_forced:0,allow_snooze:1,snooze_days:7 })
const form = ref(blank())
const contentExcerpt = (value = '') => String(value).replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim()
watch(() => form.value.is_forced, (forced) => {
  if (forced) form.value.allow_snooze = 0
})
const headers = [{title:'公告',key:'notice',sortable:false},{title:'展示时间',key:'time',sortable:false},{title:'排序',key:'sort',align:'center'},{title:'状态',key:'status',align:'center',sortable:false},{title:'操作',key:'actions',align:'end',sortable:false}]
async function load(){loading.value=true;try{const r=await getNotices({page:1,page_size:100});items.value=r?.items||r||[]}catch(e){notify.error(getApiError(e,'公告加载失败'))}finally{loading.value=false}}
function edit(row=null){form.value=row?{...blank(),...row}:blank();dialog.value=true}
function picked(file){const value=Array.isArray(file)?file[0]:file;if(!value)return;form.value.image_file_id=value.id;form.value.image_url=value.url||''}
async function save(){if(!form.value.title.trim()||!form.value.content.trim()){notify.error('请填写公告标题和内容');return}saving.value=true;try{const data={...form.value,started_at:form.value.started_at||null,ended_at:form.value.ended_at||null};form.value.id?await updateNotice(form.value.id,data):await createNotice(data);dialog.value=false;notify.success('公告已保存');await load()}catch(e){notify.error(getApiError(e,'公告保存失败'))}finally{saving.value=false}}
async function toggle(row,value){const old=row.status;row.status=value?1:0;try{await updateNoticeStatus(row.id,row.status)}catch(e){row.status=old;notify.error(getApiError(e,'状态更新失败'))}}
async function remove(row){if(!window.confirm(`确定删除「${row.title}」吗？`))return;try{await deleteNotice(row.id);notify.success('已删除');await load()}catch(e){notify.error(getApiError(e,'删除失败'))}}
onMounted(load)
</script>

<template>
  <div class="notice-page">
    <VCard border class="panel">
      <header><div><h2>全局公告弹窗</h2><p>配置前台全站展示的运营公告、活动提醒和维护通知。</p></div><VBtn color="primary" prepend-icon="mdi-plus" @click="edit()">新建公告</VBtn></header>
      <VDataTable :headers="headers" :items="items" :loading="loading" :items-per-page="20">
        <template #item.notice="{item}"><div class="notice-cell"><VImg v-if="item.image_url" :src="item.image_url" width="58" height="38" cover rounded="lg"/><div><strong>{{item.title}}</strong><small>{{contentExcerpt(item.content)}}</small></div></div></template>
        <template #item.time="{item}"><div class="time"><span>{{item.started_at||'立即开始'}}</span><small>至 {{item.ended_at||'长期有效'}}</small></div></template>
        <template #item.status="{item}"><VSwitch :model-value="item.status===1" color="primary" density="compact" hide-details @update:model-value="toggle(item,$event)"/></template>
        <template #item.actions="{item}"><VBtn icon="mdi-pencil-outline" variant="text" size="small" @click="edit(item)"/><VBtn icon="mdi-delete-outline" color="error" variant="text" size="small" @click="remove(item)"/></template>
      </VDataTable>
    </VCard>
    <VDialog v-model="dialog" width="680">
      <VCard class="form-card"><header><div><h3>{{form.id?'编辑公告':'新建公告'}}</h3><p>用户关闭后，本公告再次更新前不会重复弹出。</p></div><VBtn icon="mdi-close" variant="text" @click="dialog=false"/></header>
        <VTextField v-model="form.title" label="公告标题" variant="outlined"/>
        <div class="editor-field"><label>公告内容</label><AppRichEditor v-model="form.content" placeholder="填写公告正文，可插入图片、链接并设置文字格式…" :height="260" subdir="notice"/></div>
        <div class="image-row"><VImg v-if="form.image_url" :src="form.image_url" width="130" height="76" cover rounded="lg"/><VBtn variant="tonal" @click="picker=true">{{form.image_url?'更换配图':'选择配图'}}</VBtn><VBtn v-if="form.image_url" variant="text" color="error" @click="form.image_url='';form.image_file_id=null">移除</VBtn></div>
        <div class="grid"><VTextField v-model="form.button_text" label="按钮文字" variant="outlined"/><VTextField v-model="form.button_url" label="跳转地址" variant="outlined"/><VTextField v-model="form.started_at" type="datetime-local" label="开始时间" variant="outlined"/><VTextField v-model="form.ended_at" type="datetime-local" label="结束时间" variant="outlined"/><VTextField v-model.number="form.sort" type="number" label="排序（越小越优先）" variant="outlined"/><VSwitch v-model="form.status" :true-value="1" :false-value="0" label="立即启用" color="primary"/><VSwitch v-model="form.is_forced" :true-value="1" :false-value="0" label="强制公告" color="error"/><VSwitch v-model="form.allow_snooze" :true-value="1" :false-value="0" :disabled="Boolean(form.is_forced)" label="允许暂不提示" color="primary"/><VTextField v-if="form.allow_snooze && !form.is_forced" v-model.number="form.snooze_days" type="number" min="1" max="365" label="不再提示天数" suffix="天" variant="outlined"/><div class="policy-tip">强制公告必须由用户确认阅读，不能选择“暂不提示”；普通公告可按设定天数隐藏。</div></div>
        <footer><VBtn variant="text" @click="dialog=false">取消</VBtn><VBtn color="primary" :loading="saving" @click="save">保存公告</VBtn></footer>
      </VCard>
    </VDialog>
    <AppFilePickerDialog v-model="picker" file-type="image" accept="image/*" subdir="notice" @confirm="picked"/>
  </div>
</template>
<style scoped>
.notice-page{height:100%;padding:12px 0}.panel{height:100%;padding:18px}.panel>header,.form-card>header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}.panel h2,.form-card h3{margin:0;font-size:18px}.panel p,.form-card p{margin:4px 0 0;color:var(--admin-muted);font-size:12px}.notice-cell{display:flex;max-width:440px;align-items:center;gap:10px}.notice-cell>div{display:grid;min-width:0;gap:3px}.notice-cell strong,.notice-cell small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.notice-cell small,.time small{color:var(--admin-muted);font-size:11px}.time{display:grid;gap:3px;font-size:12px}.form-card{padding:22px}.editor-field{display:grid;margin-bottom:16px;gap:7px}.editor-field>label{color:var(--admin-heading);font-size:12px;font-weight:600}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.image-row{display:flex;margin-bottom:16px;align-items:center;gap:10px}.policy-tip{align-self:center;color:var(--admin-muted);font-size:11px;line-height:1.6}.form-card footer{display:flex;margin-top:8px;justify-content:flex-end;gap:8px}@media(max-width:700px){.grid{grid-template-columns:1fr}}
</style>
