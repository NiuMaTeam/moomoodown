export const FILE_TYPE_LABEL = {
  image: '图片',
  document: '文档',
  archive: '压缩包',
  video: '视频',
  audio: '音频',
  other: '其他',
}

export const FILE_STATUS_META = {
  0: { title: '处理中', color: 'warning' },
  1: { title: '正常', color: 'success' },
  2: { title: '失效', color: 'default' },
  3: { title: '隔离', color: 'error' },
}

export const FILE_TYPE_ICON = {
  image: 'mdi-image-outline',
  document: 'mdi-file-document-outline',
  archive: 'mdi-folder-zip-outline',
  video: 'mdi-video-outline',
  audio: 'mdi-music-note',
  other: 'mdi-file-outline',
}

/** accept 字符串或类型数组 → input accept */
export function toAcceptAttr(accept) {
  if (!accept) return undefined
  if (Array.isArray(accept)) return accept.join(',')
  return String(accept)
}

/**
 * 是否匹配允许类型
 * @param {File|Blob} file
 * @param {string|string[]|null} accept 如 'image/*,video/*' 或 ['image','video']
 */
export function matchAccept(file, accept) {
  if (!accept) return true
  const mime = String(file?.type || '').toLowerCase()
  const name = String(file?.name || '').toLowerCase()
  const tokens = (Array.isArray(accept) ? accept : String(accept).split(','))
    .map((t) => t.trim().toLowerCase())
    .filter(Boolean)

  return tokens.some((token) => {
    if (['image', 'video', 'audio', 'document', 'archive', 'other'].includes(token)) {
      if (token === 'image') return mime.startsWith('image/')
      if (token === 'video') return mime.startsWith('video/')
      if (token === 'audio') return mime.startsWith('audio/')
      if (token === 'document') return /\.(pdf|docx?|xlsx?|pptx?|txt|md)$/i.test(name)
      if (token === 'archive') return /\.(zip|rar|7z|tar|gz)$/i.test(name)
      return true
    }
    if (token.endsWith('/*')) return mime.startsWith(token.slice(0, -1))
    if (token.startsWith('.')) return name.endsWith(token)
    return mime === token || name.endsWith(`.${token}`)
  })
}

export function isImageFile(item) {
  if (!item) return false
  if (item.file_type === 'image') return true
  if (item instanceof Blob) return String(item.type || '').startsWith('image/')
  return String(item.mime_type || '').startsWith('image/')
}

export function isVideoFile(item) {
  if (!item) return false
  if (item.file_type === 'video') return true
  if (item instanceof Blob) return String(item.type || '').startsWith('video/')
  return String(item.mime_type || '').startsWith('video/')
}

export function isAudioFile(item) {
  if (!item) return false
  if (item.file_type === 'audio') return true
  if (item instanceof Blob) return String(item.type || '').startsWith('audio/')
  return String(item.mime_type || '').startsWith('audio/')
}

export function fileTypeIcon(item) {
  const type = item?.file_type || (isImageFile(item) ? 'image' : isVideoFile(item) ? 'video' : isAudioFile(item) ? 'audio' : 'other')
  return FILE_TYPE_ICON[type] || FILE_TYPE_ICON.other
}

function extFromMime(mime) {
  const map = {
    'image/png': 'png',
    'image/jpeg': 'jpg',
    'image/gif': 'gif',
    'image/webp': 'webp',
    'image/bmp': 'bmp',
    'image/svg+xml': 'svg',
    'video/mp4': 'mp4',
    'video/webm': 'webm',
    'video/quicktime': 'mov',
    'audio/mpeg': 'mp3',
    'audio/wav': 'wav',
  }
  return map[mime] || (mime?.split('/')[1] || 'bin').replace(/[^a-z0-9]+/gi, '')
}

/** ClipboardEvent / ClipboardItem → File[]（优先图片、视频） */
export async function filesFromClipboard(source, accept = 'image/*,video/*') {
  const out = []

  if (source?.clipboardData?.items) {
    for (const item of Array.from(source.clipboardData.items)) {
      if (item.kind !== 'file') continue
      const file = item.getAsFile()
      if (file && matchAccept(file, accept)) out.push(file)
    }
  }

  if (!out.length && typeof navigator !== 'undefined' && navigator.clipboard?.read) {
    try {
      const items = await navigator.clipboard.read()
      for (const item of items) {
        const types = item.types || []
        const mediaType = types.find((t) => t.startsWith('image/') || t.startsWith('video/'))
        if (!mediaType) continue
        const blob = await item.getType(mediaType)
        if (!matchAccept(blob, accept)) continue
        const ext = extFromMime(mediaType)
        out.push(new File([blob], `clipboard-${Date.now()}-${out.length + 1}.${ext}`, { type: mediaType }))
      }
    } catch {
      // 权限拒绝或不支持时忽略
    }
  }

  return out
}

export function createObjectUrl(file) {
  if (!file) return ''
  if (typeof file === 'string') return file
  if (file.url) return file.url
  if (file instanceof Blob) return URL.createObjectURL(file)
  return ''
}
