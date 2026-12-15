<script setup>
import {
  PhCopy,
  PhDownloadSimple,
  PhImage,
  PhLink,
  PhSpinnerGap,
  PhX
} from '@phosphor-icons/vue'
import {
  accessLabelOf,
  copyPosterToClipboard,
  copyText,
  downloadPoster,
  priceLabelOf,
  renderSharePoster
} from '~/utils/sharePoster'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  item: { type: Object, default: () => ({}) },
  url: { type: String, default: '' }
})

const emit = defineEmits(['update:modelValue', 'shared'])

const { brandName, brandLogo } = useSiteState()
const { recordShare } = useResourceApi()

const open = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value)
})

const posterRef = ref(null)
const previewUrl = ref('')
const canvasRef = ref(null)
const rendering = ref(false)
const acting = ref('')
const toast = ref('')
const showToast = ref(false)

const shareUrl = computed(() => props.url || (import.meta.client ? window.location.href : ''))

const safeFilename = computed(() => {
  const title = String(props.item?.title || 'moodown-share')
    .replace(/[\\/:*?"<>|]+/g, '')
    .slice(0, 40)
  return `${title || 'moodown-share'}-海报.png`
})

const tip = (message) => {
  toast.value = message
  showToast.value = true
}

const reportShare = async (channel) => {
  const id = Number(props.item?.id || 0)
  if (!id) return
  try {
    const result = await recordShare(id, channel)
    emit('shared', {
      channel,
      counted: Boolean(result?.counted),
      share_count: Number(result?.share_count ?? 0)
    })
  } catch {
    // 分享统计失败不影响用户操作
  }
}

const revokePreview = () => {
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = ''
  }
}

const buildPoster = async () => {
  if (!import.meta.client || !shareUrl.value) return
  rendering.value = true
  try {
    const canvas = await renderSharePoster({
      title: props.item?.title || '资源分享',
      description: props.item?.description || '扫码打开资源详情，查看预览与下载信息。',
      image: props.item?.image || '',
      url: shareUrl.value,
      brandName: brandName.value,
      brandLogo: brandLogo.value,
      accessLabel: accessLabelOf(props.item),
      priceLabel: priceLabelOf(props.item)
    })
    canvasRef.value = canvas
    revokePreview()
    previewUrl.value = URL.createObjectURL(await new Promise((resolve, reject) => {
      canvas.toBlob(blob => (blob ? resolve(blob) : reject(new Error('预览生成失败'))), 'image/png')
    }))
  } catch (error) {
    tip(error?.message || '海报生成失败')
  } finally {
    rendering.value = false
  }
}

watch(open, async (value) => {
  if (value) {
    await nextTick()
    await buildPoster()
  } else {
    revokePreview()
    canvasRef.value = null
  }
})

onBeforeUnmount(revokePreview)

const onCopyLink = async () => {
  acting.value = 'link'
  try {
    await copyText(shareUrl.value)
    tip('链接已复制')
    await reportShare('link')
  } catch (error) {
    tip(error?.message || '复制链接失败')
  } finally {
    acting.value = ''
  }
}

const onCopyPoster = async () => {
  if (!canvasRef.value) {
    tip('海报尚未生成')
    return
  }
  acting.value = 'poster'
  try {
    await copyPosterToClipboard(canvasRef.value)
    tip('海报已复制，可直接粘贴到微信/QQ')
    await reportShare('poster_copy')
  } catch (error) {
    tip(error?.message || '复制海报失败')
  } finally {
    acting.value = ''
  }
}

const onDownload = async () => {
  if (!canvasRef.value) {
    tip('海报尚未生成')
    return
  }
  acting.value = 'download'
  try {
    await downloadPoster(canvasRef.value, safeFilename.value)
    tip('海报已开始下载')
    await reportShare('poster_download')
  } catch (error) {
    tip(error?.message || '下载失败')
  } finally {
    acting.value = ''
  }
}
</script>

<template>
  <VDialog v-model="open" width="440" scrim="rgba(15,23,42,.55)">
    <VCard class="share-dialog" rounded="xl" elevation="0">
      <button class="share-close" type="button" aria-label="关闭" @click="open = false">
        <PhX />
      </button>

      <header class="share-head">
        <strong>分享海报</strong>
        <span>复制链接，或把海报发给好友</span>
      </header>

      <div class="poster-stage">
        <div v-if="rendering" class="poster-loading">
          <PhSpinnerGap class="spin" />
          <span>正在生成海报…</span>
        </div>
        <img
          v-else-if="previewUrl"
          ref="posterRef"
          :src="previewUrl"
          class="poster-preview"
          alt="分享海报预览"
        >
        <div v-else class="poster-loading">
          <span>暂无法生成海报预览</span>
          <VBtn size="small" variant="tonal" color="primary" @click="buildPoster">重试</VBtn>
        </div>
      </div>

      <div class="share-actions">
        <VBtn
          color="primary"
          variant="tonal"
          :loading="acting === 'link'"
          :disabled="rendering"
          @click="onCopyLink"
        >
          <PhLink />复制链接
        </VBtn>
        <VBtn
          color="primary"
          variant="flat"
          :loading="acting === 'poster'"
          :disabled="rendering || !previewUrl"
          @click="onCopyPoster"
        >
          <PhCopy />复制海报
        </VBtn>
        <VBtn
          color="info"
          variant="tonal"
          :loading="acting === 'download'"
          :disabled="rendering || !previewUrl"
          @click="onDownload"
        >
          <PhDownloadSimple />下载海报
        </VBtn>
      </div>

      <p class="share-tip">
        <PhImage />
        手机端可先下载海报再发到微信；桌面端可直接复制海报粘贴。
      </p>
    </VCard>

    <VSnackbar v-model="showToast" color="primary" location="top" :timeout="2200">
      {{ toast }}
    </VSnackbar>
  </VDialog>
</template>

<style scoped lang="scss">
.share-dialog{position:relative;overflow:hidden;padding:20px 18px 16px;border:1px solid #dfe6ef;background:linear-gradient(180deg,#f7faff 0%,#fff 120px)}.share-close{position:absolute;z-index:2;top:12px;right:12px;display:grid;width:32px;height:32px;place-items:center;border:0;border-radius:50%;background:rgba(255,255,255,.95);color:#566171;cursor:pointer;box-shadow:0 4px 12px rgba(31,41,55,.08)}.share-close svg{width:17px;height:17px}.share-head{display:grid;gap:4px;padding-right:36px;margin-bottom:14px}.share-head strong{font-size:18px}.share-head span{color:#87919e;font-size:12px}.poster-stage{display:grid;place-items:center;min-height:420px;padding:12px;border:1px solid #e6ebf2;border-radius:18px;background:radial-gradient(circle at top,#eaf2ff 0%,#f8fafc 55%,#fff 100%)}.poster-preview{width:min(100%,280px);border-radius:14px;box-shadow:0 16px 40px rgba(30,41,59,.18)}.poster-loading{display:grid;place-items:center;gap:10px;color:#8b95a1;font-size:13px}.poster-loading svg{width:26px;height:26px;color:#3b82f6}.spin{animation:spin 1s linear infinite}.share-actions{display:grid;margin-top:14px;grid-template-columns:1fr 1fr 1fr;gap:8px}.share-actions .v-btn{height:42px!important;min-width:0!important}.share-actions .v-btn :deep(.v-btn__content){display:flex;align-items:center;gap:5px;font-size:12px}.share-tip{display:flex;margin:12px 2px 0;align-items:flex-start;gap:6px;color:#8d96a2;font-size:11px;line-height:1.5}.share-tip svg{width:15px;height:15px;flex:none;margin-top:1px;color:#6ea0ef}@keyframes spin{to{transform:rotate(360deg)}}@media(max-width:480px){.share-actions{grid-template-columns:1fr}.poster-stage{min-height:360px}.poster-preview{width:min(100%,240px)}}
:global(html.moodown-dark) .share-dialog{border-color:rgba(255,255,255,.09);background:linear-gradient(180deg,#172334 0%,rgb(var(--v-theme-surface)) 120px);color:rgb(var(--v-theme-on-surface))}
:global(html.moodown-dark) .share-close{background:rgba(255,255,255,.07);color:#b8c4d2;box-shadow:none}
:global(html.moodown-dark) .poster-stage{border-color:rgba(255,255,255,.09);background:radial-gradient(circle at top,rgba(59,130,246,.16),rgba(255,255,255,.025) 58%,transparent)}
:global(html.moodown-dark) .share-head span,:global(html.moodown-dark) .share-tip{color:rgba(var(--v-theme-on-surface),.58)}
</style>
