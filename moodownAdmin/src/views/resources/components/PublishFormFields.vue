<script setup>
import AppFileField from '@/components/common/file/AppFileField.vue'
import AppRichEditor from '@/components/common/form/AppRichEditor.vue'
import PublishDownloadLinks from './PublishDownloadLinks.vue'
import { SERIAL_STATUS, serialTypeLabel, readerModeToSerialType } from '../config/resourceOptions'

const form = defineModel({ type: Object, required: true })
const props = defineProps({
  profile: { type: Object, required: true },
  showMore: Boolean,
})
defineEmits(['update:showMore'])

const fields = computed(() => props.profile.fields || {})
const serialType = computed(() => readerModeToSerialType(props.profile.readerMode || form.value.readerMode))
/** 连载源文件用于拆章；商城资源包用于解析并展示文件目录。 */
const needPackage = computed(() => Boolean(fields.value.package))
const isSerialSource = computed(() => props.profile.detailTemplate === 'serial')
const serialImportHint = computed(() => {
  if (serialType.value === 'comic') {
    return '漫画按包内每个 .pdf / .cbz / .cbr 识别为一话；没有时再按图片文件夹识别。手动补话仅作补充。'
  }
  if (serialType.value === 'anime') {
    return '动漫按包内每个视频文件识别为一集。手动补集仅作补充。'
  }
  return '小说读取 .txt：整本按「第X章 / 楔子 / 番外」等标题自动拆章；多文件则各自先拆，拆不出再整文件一章。'
})
const serialPackageAccept = computed(() => {
  if (!isSerialSource.value) return '.zip,.rar,.7z,.tar,.gz,.iso'
  if (serialType.value === 'novel' || !serialType.value) {
    return '.txt,.zip,.rar,.7z'
  }
  return '.zip,.rar,.7z,.tar,.gz,.iso'
})
</script>

<template>
  <div class="publish-fields">
    <VTextField
      v-model="form.title"
      :label="profile.detailTemplate === 'serial' ? '作品标题' : '标题'"
      placeholder="资源名称"
      variant="outlined"
      density="comfortable"
      hide-details="auto"
    />

    <VTextField
      v-if="fields.subtitle"
      v-model="form.subtitle"
      label="副标题"
      placeholder="可选"
      variant="outlined"
      density="comfortable"
      hide-details="auto"
    />

    <VTextarea
      v-model="form.summary"
      label="简介"
      placeholder="列表展示用的一句话介绍"
      variant="outlined"
      density="comfortable"
      rows="2"
      hide-details="auto"
    />

    <VCombobox
      v-model="form.tagNames"
      label="内容标签"
      placeholder="输入标签后按回车，可添加多个"
      variant="outlined"
      density="comfortable"
      chips
      closable-chips
      multiple
      clearable
      hide-details="auto"
      :max-errors="1"
    />

    <div class="upload-block">
      <AppFileField
        v-model="form.cover"
        :label="fields.coverRequired ? '封面' : '封面（可选）'"
        variant="inline"
        file-type="image"
        accept="image/*"
        :placeholder="fields.coverRequired ? '选择封面' : '可不上传封面'"
        subdir="resource"
      />
      <AppFileField
        v-if="fields.banner"
        v-model="form.banner"
        label="横幅"
        variant="inline"
        file-type="image"
        accept="image/*"
        placeholder="可选横幅图"
        subdir="resource"
      />
      <AppFileField
        v-if="fields.gallery === true"
        v-model="form.gallery"
        :label="profile.detailTemplate === 'forum' ? '附件图' : '预览图'"
        variant="inline"
        file-type="image"
        accept="image/*"
        multiple
        :max="profile.detailTemplate === 'gallery' ? 30 : 9"
        placeholder="添加图片"
        subdir="resource"
      />
    </div>

    <PublishDownloadLinks
      v-if="fields.downloadLinks"
      v-model="form.downloadLinks"
      v-model:package-file="form.packageFile"
      :package-source="needPackage"
      :serial-source="isSerialSource"
      :source-accept="serialPackageAccept"
    />

    <div v-if="fields.serial" class="serial-box">
      <div class="field-label">连载信息 · {{ serialTypeLabel(serialType) }}</div>
      <div class="row-2">
        <VSelect v-model="form.serialStatus" :items="SERIAL_STATUS" label="连载状态" variant="outlined" density="comfortable" hide-details="auto" />
        <VTextField v-model="form.authorName" :label="serialType === 'anime' ? '原作 / 编剧' : '作者'" variant="outlined" density="comfortable" hide-details="auto" />
      </div>
      <div v-if="serialType === 'comic'" class="row-2">
        <VTextField v-model="form.serialArtist" label="画师" variant="outlined" density="comfortable" hide-details="auto" />
        <VTextField v-model="form.serialRegion" label="地区" variant="outlined" density="comfortable" hide-details="auto" />
      </div>
      <div v-if="serialType === 'anime'" class="row-2">
        <VTextField v-model="form.serialDirector" label="导演" variant="outlined" density="comfortable" hide-details="auto" />
        <VTextField v-model="form.serialStudio" label="制作公司" variant="outlined" density="comfortable" hide-details="auto" />
      </div>
      <div class="row-2">
        <VTextField v-model="form.language" label="语言" variant="outlined" density="comfortable" hide-details="auto" />
        <VTextField v-model.number="form.serialReleaseYear" type="number" label="发行年份" variant="outlined" density="comfortable" hide-details="auto" />
      </div>
      <p class="package-hint">{{ serialImportHint }}</p>
    </div>

    <div class="content-block-editor">
      <div class="content-block-head">
        <div><strong>公开内容块</strong><span>所有访问者都能看到，建议放摘要、前言或部分教程</span></div>
        <VChip size="x-small" color="success" variant="tonal">公开</VChip>
      </div>
      <AppRichEditor v-model="form.content" placeholder="填写未购买用户也可以阅读的内容…" :height="280" subdir="resource" />
    </div>

    <div class="protected-block-switch">
      <div><strong>受限内容块</strong><span>公开内容之后接入渐隐遮罩，完整内容通过权益接口读取</span></div>
      <VSwitch v-model="form.hiddenContentEnabled" color="primary" density="compact" hide-details inset />
    </div>

    <div v-if="form.hiddenContentEnabled" class="content-block-editor protected">
      <div class="content-block-head">
        <div><strong>受限内容</strong><span>这部分不会通过公开详情接口完整返回</span></div>
        <VSelect
          v-model="form.hiddenContentAccess"
          :items="[{ title: '购买资源后可见', value: 'purchase' }, { title: '会员可见', value: 'member' }]"
          density="compact"
          variant="outlined"
          hide-details
          class="block-access-select"
        />
      </div>
      <AppRichEditor v-model="form.hiddenContent" placeholder="填写购买或开通会员后才能阅读的完整内容…" :height="280" subdir="resource" />
    </div>

    <button type="button" class="more-toggle" @click="$emit('update:showMore', !showMore)">
      <span>{{ showMore ? '收起更多' : '更多信息' }}</span>
      <VIcon :icon="showMore ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="18" />
    </button>

    <div v-show="showMore" class="more-panel">
      <VTextField v-model="form.slug" label="访问路径" prefix="/resource/" variant="outlined" density="comfortable" hide-details="auto" />
      <div v-if="!fields.serial" class="row-2">
        <VTextField v-model="form.authorName" label="作者" variant="outlined" density="comfortable" hide-details="auto" />
        <VTextField v-if="fields.version" v-model="form.versionName" label="版本" placeholder="1.0.0" variant="outlined" density="comfortable" hide-details="auto" />
      </div>
      <div v-if="!fields.serial" class="row-2">
        <VTextField v-model="form.language" label="语言" variant="outlined" density="comfortable" hide-details="auto" />
        <VTextField v-model="form.platform" label="平台" variant="outlined" density="comfortable" hide-details="auto" />
      </div>
      <VTextField
        v-if="fields.runtime"
        v-model="form.runtimeEnvironment"
        label="运行环境"
        placeholder="如 PHP 8.2 + MySQL 8"
        variant="outlined"
        density="comfortable"
        hide-details="auto"
      />
      <template v-if="fields.installation || fields.notices">
        <VTextarea v-if="fields.installation" v-model="form.installation" label="安装说明" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
        <VTextarea v-if="fields.installation" v-model="form.usageInstructions" label="使用说明" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
        <VTextarea v-if="fields.installation" v-model="form.systemRequirements" label="系统要求" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
        <VTextarea v-model="form.changelog" label="更新日志" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
        <VTextarea v-if="fields.notices" v-model="form.purchaseNotice" label="购买须知" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
        <VTextarea v-if="fields.notices" v-model="form.downloadNotice" label="下载说明" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
      </template>
      <VTextField v-model="form.seoTitle" label="SEO 标题" variant="outlined" density="comfortable" hide-details="auto" />
      <VTextField v-model="form.seoKeywords" label="SEO 关键词" variant="outlined" density="comfortable" hide-details="auto" />
      <VTextarea v-model="form.seoDescription" label="SEO 描述" variant="outlined" density="comfortable" rows="2" hide-details="auto" />
    </div>
  </div>
</template>

<style scoped>
.publish-fields{display:grid;gap:14px}
.content-block-editor{display:grid;padding:14px;gap:12px;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:12px;background:rgba(var(--v-theme-surface),.7)}
.content-block-editor.protected{border-color:rgba(var(--v-theme-primary),.24);background:rgba(var(--v-theme-primary),.035)}
.content-block-head,.protected-block-switch{display:flex;align-items:center;justify-content:space-between;gap:16px}.content-block-head>div,.protected-block-switch>div{display:grid;gap:3px}.content-block-head strong,.protected-block-switch strong{font-size:13px}.content-block-head span,.protected-block-switch span{color:var(--admin-muted);font-size:10px}.protected-block-switch{padding:12px 14px;border:1px dashed rgba(var(--v-theme-on-surface),.16);border-radius:11px}.block-access-select{width:190px;flex:none}.block-access-select :deep(.v-field){font-size:11px}
.row-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.field-label{margin-bottom:6px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.upload-block,.serial-box,.more-panel{
  display:grid;gap:12px;padding:12px;border:1px solid var(--admin-border);border-radius:10px;
  background:rgb(var(--v-theme-background));
}
.serial-box{border-style:dashed}
.package-hint{margin:0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.5}
.package-tree-box{
  display:grid;gap:8px;max-height:240px;padding:10px 12px;overflow:auto;
  border:1px dashed var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-surface));
}
.package-tree-box__head{display:flex;align-items:baseline;gap:8px;flex-wrap:wrap}
.package-tree-box__head strong{color:var(--admin-heading);font-size:var(--admin-font-sm)}
.package-tree-box__head small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.package-tree-box__head small.is-warn{color:rgb(var(--v-theme-warning))}
.package-tree-box__head small.is-error{color:rgb(var(--v-theme-error))}
.more-toggle{
  display:inline-flex;align-items:center;gap:4px;width:fit-content;padding:0;border:0;background:transparent;
  color:rgb(var(--v-theme-primary));font-size:var(--admin-font-sm);cursor:pointer;
}
.more-panel{border-style:dashed}
@media(max-width:960px){.row-2{grid-template-columns:1fr}}
</style>
