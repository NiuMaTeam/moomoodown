<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getFile } from '@/api/files'
import { getSettingsByGroup, saveSettings } from '@/api/settings'
import { getApiError } from '@/api/http'
import AppFilePickerDialog from '@/components/common/file/AppFilePickerDialog.vue'

const notification = useNotificationStore()
const loading = ref(false)
const saving = ref(false)
const loaded = ref(false)
const logoPickerOpen = ref(false)
const faviconPickerOpen = ref(false)

const defaults = () => ({
  'site.name': 'MOODOWN',
  'site.title': 'MOODOWN - 资源下载站',
  'site.subtitle': '',
  'site.logo_file_id': 0,
  'site.logo_url': '',
  'site.favicon_file_id': 0,
  'site.favicon_url': '',
  'site.seo_title': '',
  'site.seo_keywords': '',
  'site.seo_description': '',
  'site.icp_beian': '',
  'site.police_beian': '',
  'site.copyright': '© MOODOWN',
  'site.contact_email': '',
  'site.contact_qq': '',
  'site.timezone': 'Asia/Shanghai',
  'site.language': 'zh-CN',
  'site.enabled': true,
  'site.maintenance_message': '站点维护中，请稍后再访问',
})

const form = reactive(defaults())
const logoFile = ref(null)
const faviconFile = ref(null)
const snapshot = ref('')

const dirty = computed(() => {
  if (!loaded.value) return false
  return JSON.stringify(serialize()) !== snapshot.value
})

const logoUrl = computed(() => logoFile.value?.url || form['site.logo_url'] || '')
const faviconUrl = computed(() => faviconFile.value?.url || form['site.favicon_url'] || '')

function serialize() {
  return {
    ...form,
    'site.logo_file_id': Number(logoFile.value?.id || form['site.logo_file_id'] || 0),
    'site.logo_url': String(logoFile.value?.url || form['site.logo_url'] || ''),
    'site.favicon_file_id': Number(faviconFile.value?.id || form['site.favicon_file_id'] || 0),
    'site.favicon_url': String(faviconFile.value?.url || form['site.favicon_url'] || ''),
  }
}

function takeSnapshot() {
  snapshot.value = JSON.stringify(serialize())
}

async function resolveFile(id) {
  const fileId = Number(id || 0)
  if (!fileId) return null
  try {
    return await getFile(fileId)
  } catch {
    return null
  }
}

async function load() {
  loading.value = true
  try {
    const result = await getSettingsByGroup('site')
    const items = result?.items || []
    Object.assign(form, defaults())
    for (const item of items) {
      if (Object.prototype.hasOwnProperty.call(form, item.key)) {
        form[item.key] = item.value
      }
    }
    const [logo, favicon] = await Promise.all([
      resolveFile(form['site.logo_file_id']),
      resolveFile(form['site.favicon_file_id']),
    ])
    logoFile.value = logo
    faviconFile.value = favicon
    if (logo?.url) form['site.logo_url'] = logo.url
    if (favicon?.url) form['site.favicon_url'] = favicon.url
    takeSnapshot()
    loaded.value = true
  } catch (error) {
    notification.error(getApiError(error, '站点配置加载失败'))
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    const values = serialize()
    Object.assign(form, values)
    await saveSettings('site', values)
    takeSnapshot()
    notification.success('站点配置已保存')
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

function reset() {
  if (!snapshot.value) return
  load()
}

function onLogoConfirm(file) {
  logoFile.value = file || null
  form['site.logo_file_id'] = Number(file?.id || 0)
  form['site.logo_url'] = String(file?.url || '')
}

function onFaviconConfirm(file) {
  faviconFile.value = file || null
  form['site.favicon_file_id'] = Number(file?.id || 0)
  form['site.favicon_url'] = String(file?.url || '')
}

function clearLogo() {
  onLogoConfirm(null)
}

function clearFavicon() {
  onFaviconConfirm(null)
}

onMounted(load)
</script>

<template>
  <div class="site-page">
    <header class="page-toolbar">
      <div>
        <h2>站点设置</h2>
        <p>日常改这里即可。与「配置项管理」里的 <code>site.*</code> 是同一份数据。</p>
      </div>
      <div class="toolbar-actions">
        <VChip v-if="dirty" size="small" color="warning" variant="tonal">未保存</VChip>
        <VBtn variant="text" :disabled="loading || saving || !dirty" @click="reset">还原</VBtn>
        <VBtn variant="tonal" :loading="loading && !saving" prepend-icon="mdi-refresh" @click="load">刷新</VBtn>
        <VBtn color="primary" :loading="saving" :disabled="!dirty" prepend-icon="mdi-content-save-outline" @click="save">
          保存
        </VBtn>
      </div>
    </header>

    <div v-if="loading && !loaded" class="loading-wrap">
      <VProgressCircular indeterminate color="primary" size="36" />
    </div>

    <div v-else class="site-body">
      <section class="block">
        <h3>基础信息</h3>
        <div class="grid-2">
          <VTextField v-model="form['site.name']" label="站点名称" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.title']" label="站点标题" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.subtitle']" class="span-2" label="副标题 / 标语" variant="outlined" density="comfortable" hide-details="auto" />
        </div>
      </section>

      <section class="block">
        <h3>品牌图标</h3>
        <div class="brand-rows">
          <div class="brand-row">
            <button type="button" class="brand-thumb is-logo" @click="logoPickerOpen = true">
              <img v-if="logoUrl" :src="logoUrl" alt="logo">
              <span v-else class="brand-placeholder">
                <VIcon icon="mdi-image-outline" size="22" />
                <small>Logo</small>
              </span>
            </button>
            <div class="brand-copy">
              <strong>站点 Logo</strong>
              <small>用于页头、登录页等，建议透明 PNG / SVG</small>
              <div class="brand-actions">
                <VBtn size="small" variant="tonal" @click="logoPickerOpen = true">{{ logoUrl ? '更换' : '上传' }}</VBtn>
                <VBtn v-if="logoUrl" size="small" variant="text" color="error" @click="clearLogo">清除</VBtn>
              </div>
            </div>
          </div>

          <div class="brand-row">
            <button type="button" class="brand-thumb is-favicon" @click="faviconPickerOpen = true">
              <img v-if="faviconUrl" :src="faviconUrl" alt="favicon">
              <span v-else class="brand-placeholder">
                <VIcon icon="mdi-web" size="20" />
                <small>ICO</small>
              </span>
            </button>
            <div class="brand-copy">
              <strong>网站图标</strong>
              <small>浏览器标签页图标，支持 ico / png</small>
              <div class="brand-actions">
                <VBtn size="small" variant="tonal" @click="faviconPickerOpen = true">{{ faviconUrl ? '更换' : '上传' }}</VBtn>
                <VBtn v-if="faviconUrl" size="small" variant="text" color="error" @click="clearFavicon">清除</VBtn>
              </div>
            </div>
          </div>
        </div>

        <div class="live-preview">
          <span class="live-label">预览</span>
          <div class="live-bar">
            <img v-if="faviconUrl" class="live-fav" :src="faviconUrl" alt="">
            <span v-else class="live-fav is-empty" />
            <strong>{{ form['site.seo_title'] || form['site.title'] || '站点标题' }}</strong>
          </div>
          <div class="live-header">
            <img v-if="logoUrl" :src="logoUrl" alt="">
            <span v-else class="live-logo-fallback">{{ String(form['site.name'] || 'M').slice(0, 1) }}</span>
            <div>
              <em>{{ form['site.name'] || '站点名称' }}</em>
              <small>{{ form['site.subtitle'] || '副标题' }}</small>
            </div>
          </div>
        </div>
      </section>

      <section class="block">
        <h3>SEO</h3>
        <div class="grid-1">
          <VTextField v-model="form['site.seo_title']" label="SEO 标题" placeholder="为空则使用站点标题" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.seo_keywords']" label="SEO 关键词" placeholder="逗号分隔" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextarea v-model="form['site.seo_description']" label="SEO 描述" rows="3" variant="outlined" density="comfortable" hide-details="auto" />
        </div>
      </section>

      <section class="block">
        <h3>页脚与备案</h3>
        <div class="grid-2">
          <VTextField v-model="form['site.copyright']" label="版权文案" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.icp_beian']" label="ICP 备案号" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.police_beian']" label="公安备案号" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.contact_email']" label="联系邮箱" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.contact_qq']" label="联系 QQ" variant="outlined" density="comfortable" hide-details="auto" />
        </div>
      </section>

      <section class="block">
        <h3>运行参数</h3>
        <div class="grid-2">
          <VTextField v-model="form['site.timezone']" label="时区" variant="outlined" density="comfortable" hide-details="auto" />
          <VTextField v-model="form['site.language']" label="默认语言" variant="outlined" density="comfortable" hide-details="auto" />
          <div class="span-2 switch-row">
            <div>
              <strong>站点开放</strong>
              <small>关闭后前台可显示维护提示</small>
            </div>
            <VSwitch v-model="form['site.enabled']" color="primary" density="compact" hide-details />
          </div>
          <VTextField v-model="form['site.maintenance_message']" class="span-2" label="维护提示" variant="outlined" density="comfortable" hide-details="auto" />
        </div>
      </section>
    </div>

    <AppFilePickerDialog
      v-model="logoPickerOpen"
      file-type="image"
      accept="image/*"
      subdir="site"
      @confirm="onLogoConfirm"
    />
    <AppFilePickerDialog
      v-model="faviconPickerOpen"
      file-type="image"
      accept=".ico,image/x-icon,image/png,image/svg+xml,image/webp"
      subdir="site"
      @confirm="onFaviconConfirm"
    />
  </div>
</template>

<style scoped>
.site-page{
  display:flex;
  flex-direction:column;
  gap:0;
  height:100%;
  min-height:0;
  overflow:hidden;
}
.page-toolbar{
  display:flex;
  flex-wrap:wrap;
  align-items:flex-start;
  justify-content:space-between;
  gap:12px;
  flex:none;
  z-index:5;
  padding:4px 0 14px;
  background:rgb(var(--v-theme-background));
  border-bottom:1px solid var(--admin-border);
}
.page-toolbar h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650}
.page-toolbar p{margin:6px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.page-toolbar code{
  padding:1px 5px;border-radius:4px;
  background:rgba(var(--v-theme-on-surface),.06);
  font-size:11px;
}
.toolbar-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.loading-wrap{display:grid;place-items:center;flex:1;min-height:0}
.site-body{
  display:grid;
  gap:14px;
  flex:1;
  min-height:0;
  padding:16px 0 28px;
  overflow-y:auto;
  overscroll-behavior:contain;
}
.block{
  display:grid;gap:14px;padding:16px 18px;
  border:1px solid var(--admin-border);border-radius:12px;
  background:rgb(var(--v-theme-surface));
}
.block h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.grid-1,.grid-2{display:grid;gap:12px}
.grid-2{grid-template-columns:1fr 1fr}
.span-2{grid-column:1 / -1}
.brand-rows{display:grid;gap:12px}
.brand-row{
  display:grid;
  grid-template-columns:88px 1fr;
  gap:14px;
  align-items:center;
  padding:12px;
  border:1px solid var(--admin-border);
  border-radius:10px;
  background:rgba(var(--v-theme-on-surface),.02);
}
.brand-thumb{
  display:grid;place-items:center;width:88px;height:64px;padding:0;
  border:1px dashed var(--admin-border);border-radius:10px;
  background:rgb(var(--v-theme-background));cursor:pointer;overflow:hidden;
  transition:border-color .15s ease;
}
.brand-thumb.is-favicon{width:64px;height:64px;justify-self:center}
.brand-thumb:hover{border-color:rgb(var(--v-theme-primary))}
.brand-thumb img{width:100%;height:100%;object-fit:contain;padding:6px}
.brand-placeholder{display:grid;place-items:center;gap:2px;color:var(--admin-muted)}
.brand-placeholder small{font-size:10px}
.brand-copy{display:grid;gap:4px;min-width:0}
.brand-copy strong{color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}
.brand-copy>small{color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.4}
.brand-actions{display:flex;gap:6px;margin-top:4px}
.live-preview{
  display:grid;gap:10px;padding:12px 14px;border-radius:10px;
  background:rgba(var(--v-theme-primary),.04);border:1px solid rgba(var(--v-theme-primary),.12);
}
.live-label{color:rgb(var(--v-theme-primary));font-size:11px;font-weight:600}
.live-bar{display:flex;align-items:center;gap:8px;min-width:0}
.live-fav{width:14px;height:14px;border-radius:3px;object-fit:contain;flex:none}
.live-fav.is-empty{background:rgba(var(--v-theme-on-surface),.12)}
.live-bar strong{
  min-width:0;overflow:hidden;color:var(--admin-heading);
  font-size:var(--admin-font-sm);font-weight:550;text-overflow:ellipsis;white-space:nowrap;
}
.live-header{display:flex;align-items:center;gap:10px}
.live-header img,.live-logo-fallback{
  width:36px;height:36px;border-radius:8px;object-fit:contain;flex:none;
  background:rgb(var(--v-theme-surface));
}
.live-logo-fallback{
  display:grid;place-items:center;color:rgb(var(--v-theme-primary));font-weight:700;
}
.live-header em{display:block;font-style:normal;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}
.live-header small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.switch-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:2px 0}
.switch-row strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-sm)}
.switch-row small{display:block;margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
@media(max-width:640px){
  .grid-2{grid-template-columns:1fr}
  .span-2{grid-column:auto}
  .brand-row{grid-template-columns:64px 1fr}
  .brand-thumb,.brand-thumb.is-favicon{width:56px;height:56px}
}
</style>
