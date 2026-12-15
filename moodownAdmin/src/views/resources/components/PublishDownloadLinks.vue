<script setup>
import AppFileField from '@/components/common/file/AppFileField.vue'
import { createBaiduPanShare } from '@/api/baiduPan'
import { getApiError } from '@/api/http'
import { createEmptyDownloadLink } from '../config/resourceOptions'
import { mergeDownloadLinks, parseShareText } from '../config/parseShareText'

const links = defineModel({ type: Array, required: true })
const packageFile = defineModel('packageFile', { type: [Object, Number, String], default: null })
const props = defineProps({
  packageSource: { type: Boolean, default: false },
  serialSource: { type: Boolean, default: false },
  sourceAccept: { type: [String, Array], default: '.txt,.zip,.rar,.7z' },
})

const pasteText = ref('')
const parseHint = ref('')
const sharing = ref(false)
const shareSource = ref(null)

function providerTitle(provider) {
  return ({
    baidu: '百度',
    quark: '夸克',
    aliyun: '阿里',
    lanzou: '蓝奏',
    onedrive: 'OneDrive',
    custom: '链接',
  })[provider] || '链接'
}

function resolveFsId(file) {
  if (!file || typeof file !== 'object') return 0
  return Number(file.metadata?.fs_id || file.fs_id || 0)
}

function createShareCode() {
  const alphabet = '23456789abcdefghjkmnpqrstuvwxyz'
  const bytes = new Uint8Array(4)
  crypto.getRandomValues(bytes)
  return Array.from(bytes, value => alphabet[value % alphabet.length]).join('')
}

function applyParsed(parsed, { clearPaste = true } = {}) {
  if (!parsed.length) {
    parseHint.value = '未识别到有效链接，请粘贴完整分享文案'
    return
  }
  links.value = mergeDownloadLinks(links.value, parsed)
  parseHint.value = `已识别 ${parsed.length} 条`
  if (clearPaste) pasteText.value = ''
}

function recognizePaste() {
  parseHint.value = ''
  applyParsed(parseShareText(pasteText.value))
}

function onPaste() {
  nextTick(() => {
    const parsed = parseShareText(pasteText.value)
    if (parsed.length) applyParsed(parsed)
  })
}

function removeLink(index) {
  const next = [...(links.value || [])]
  next.splice(index, 1)
  links.value = next
}

async function onShareSourceChange(file) {
  parseHint.value = ''
  if (!file) return

  // 本地商城压缩包用于目录解析；连载源文件还会在发布后进入拆章队列。
  // 两类文件都必须随资源提交 package_file_id，不能只生成网盘分享链接。
  if (props.packageSource && (file.metadata?.archive || file.metadata?.staging?.local_path)) {
    packageFile.value = file
  }

  const fsId = resolveFsId(file)
  if (!fsId) {
    parseHint.value = '所选文件不是百度网盘文件，请改用粘贴分享文案'
    shareSource.value = null
    return
  }

  sharing.value = true
  try {
    const shareCode = createShareCode()
    const shared = await createBaiduPanShare({
      fs_id: fsId,
      period: 0,
      password: shareCode,
      name: file.original_name || '百度网盘',
    })
    links.value = mergeDownloadLinks(links.value, [
      createEmptyDownloadLink({
        provider: 'baidu',
        name: shared.name || file.original_name || '百度网盘',
        url: shared.url || '',
        access_code: shared.access_code || '',
        expired_at: shared.expired_at || '',
      }),
    ])
    parseHint.value = `已生成带提取码的百度分享：${shared.access_code || shareCode}`
  } catch (e) {
    parseHint.value = getApiError(e, '生成百度分享失败，可改为粘贴分享文案')
  } finally {
    sharing.value = false
    shareSource.value = null
  }
}
</script>

<template>
  <div class="download-links">
    <div class="download-links__head">
      <div>
        <strong>下载链接</strong>
        <small>{{ serialSource ? '本地上传后解析源文件并上传百度网盘，正式发布后进入拆章队列' : packageSource ? '本地压缩包会解析目录并上传百度网盘，正式发布时绑定目录数据' : '选百度网盘文件自动生成分享，或粘贴夸克 / 蓝奏 / 阿里等分享文案' }}</small>
      </div>
      <VProgressCircular v-if="sharing" indeterminate size="18" width="2" />
    </div>

    <AppFileField
      v-model="shareSource"
      :label="serialSource ? '下载文件 / 小说源文件' : packageSource ? '资源压缩包 / 百度网盘文件' : '从百度网盘选择'"
      variant="inline"
      :placeholder="serialSource ? '上传本地小说或选择已有百度文件' : packageSource ? '上传本地压缩包或选择已有百度文件' : '选择文件后自动生成分享链接'"
      :subdir="serialSource ? 'serial-source' : packageSource ? 'resource-package' : 'resource'"
      disk="baidu_pan"
      :accept="packageSource ? sourceAccept : ''"
      @change="onShareSourceChange"
    />

    <VAlert
      v-if="serialSource && packageFile?.metadata?.staging"
      :type="packageFile.metadata.staging.split_status === 'completed' ? 'success' : /failed/.test(packageFile.metadata.staging.split_status || '') ? 'error' : 'info'"
      variant="tonal"
      density="compact"
      class="source-status-alert"
    >
      {{ ({ waiting_publish: '源文件已上传，等待正式发布', queued: '已进入拆章队列', processing: '正在拆章', completed: '拆章完成', failed: '拆章失败，等待重试', queue_failed: '队列投递失败' })[packageFile.metadata.staging.split_status] || '源文件已就绪' }}
      <template v-if="packageFile.metadata.staging.split_status === 'completed'"> · 导入 {{ packageFile.metadata.staging.imported || 0 }} 章</template>
      <small v-if="packageFile.metadata.staging.error" class="source-error">{{ packageFile.metadata.staging.error }}</small>
    </VAlert>

    <VTextarea
      v-model="pasteText"
      label="或粘贴其它网盘分享文案"
      placeholder="例如：链接：https://pan.quark.cn/s/xxx  提取码：ABCD"
      variant="outlined"
      density="comfortable"
      rows="3"
      auto-grow
      hide-details="auto"
      :disabled="sharing"
      @paste="onPaste"
    />

    <div class="download-links__bar">
      <VBtn
        size="small"
        color="primary"
        variant="tonal"
        :disabled="sharing || !pasteText.trim()"
        @click="recognizePaste"
      >
        识别添加
      </VBtn>
      <small v-if="parseHint" :class="{ 'is-error': /未识别|失败|不是/.test(parseHint) }">
        {{ parseHint }}
      </small>
    </div>

    <div v-if="!(links || []).length" class="download-links__empty">暂无下载链接</div>

    <ul v-else class="download-links__list">
      <li v-for="(item, index) in links" :key="`${item.url}-${index}`">
        <span class="tag">{{ providerTitle(item.provider) }}</span>
        <div class="meta">
          <a :href="item.url" target="_blank" rel="noopener noreferrer">{{ item.url }}</a>
          <small>
            <template v-if="item.name">{{ item.name }}</template>
            <template v-if="item.name && item.access_code"> · </template>
            <template v-if="item.access_code">提取码 {{ item.access_code }}</template>
          </small>
        </div>
        <VBtn icon="mdi-close" variant="text" size="x-small" @click="removeLink(index)" />
      </li>
    </ul>
  </div>
</template>

<style scoped>
.download-links{
  display:grid;gap:10px;padding:12px;border:1px solid var(--admin-border);border-radius:10px;
  background:rgb(var(--v-theme-background));
}
.download-links__head{
  display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;
}
.download-links__head strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-sm)}
.download-links__head small{display:block;margin-top:2px;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.45}
.download-links__bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.download-links__bar small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.download-links__bar small.is-error{color:rgb(var(--v-theme-error))}
.source-error{display:block;margin-top:4px}
.source-status-alert{font-size:var(--admin-font-xs);line-height:1.55}
.source-status-alert :deep(.v-alert__content){font-size:inherit;line-height:inherit}
.source-status-alert :deep(.v-alert__prepend){margin-inline-end:8px}
.source-status-alert :deep(.v-alert__prepend .v-icon){font-size:16px}
.download-links__empty{margin:0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.download-links__list{display:grid;gap:8px;margin:0;padding:0;list-style:none}
.download-links__list li{
  display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;
  padding:8px 10px;border:1px dashed var(--admin-border);border-radius:8px;
  background:rgb(var(--v-theme-surface));
}
.tag{
  display:inline-flex;align-items:center;justify-content:center;min-width:40px;padding:2px 8px;
  border-radius:999px;background:rgba(var(--v-theme-primary), .12);
  color:rgb(var(--v-theme-primary));font-size:var(--admin-font-xs);font-weight:600;
}
.meta{min-width:0;display:grid;gap:2px}
.meta a{
  overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-sm);
  text-decoration:none;text-overflow:ellipsis;white-space:nowrap;
}
.meta a:hover{color:rgb(var(--v-theme-primary))}
.meta small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
</style>
