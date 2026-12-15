const URL_RE = /https?:\/\/[^\s<>"'，,）)\]]+/gi

const CODE_RE = /(?:提取码|访问码|密码|口令|pwd|pass(?:word)?)\s*[:：]\s*([a-zA-Z0-9]{2,8})/i

const PROVIDER_HOSTS = [
  { provider: 'quark', test: /(^|\.)pan\.quark\.cn$/i },
  { provider: 'lanzou', test: /(lanzou|lanzoux|lanzn|lanzo)/i },
  { provider: 'aliyun', test: /(^|\.)(alipan|aliyundrive)\.com$/i },
  { provider: 'baidu', test: /(^|\.)(pan|yun)\.baidu\.com$/i },
  { provider: 'onedrive', test: /(1drv\.ms|onedrive\.live\.com|sharepoint\.com)/i },
]

const PROVIDER_LABELS = {
  baidu: '百度网盘',
  quark: '夸克网盘',
  aliyun: '阿里云盘',
  lanzou: '蓝奏云',
  onedrive: 'OneDrive',
  custom: '自定义链接',
}

function providerLabel(provider) {
  return PROVIDER_LABELS[provider] || PROVIDER_LABELS.custom
}

function detectProvider(url) {
  let host = ''
  try {
    host = new URL(url).hostname
  } catch {
    return 'custom'
  }
  for (const rule of PROVIDER_HOSTS) {
    if (rule.test.test(host) || rule.test.test(url)) return rule.provider
  }
  return 'custom'
}

function cleanUrl(raw) {
  return String(raw || '')
    .trim()
    .replace(/[),.;，。；！!]+$/g, '')
}

function extractCode(chunk) {
  const match = String(chunk || '').match(CODE_RE)
  return match ? String(match[1] || '').trim() : ''
}

function extractName(before, provider) {
  const text = String(before || '')
  const quoted = text.match(/[「『"“]([^」』"”]{1,80})[」』"”]/)
  if (quoted?.[1]) return quoted[1].trim()

  const lines = text
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter(Boolean)

  for (let i = lines.length - 1; i >= 0; i -= 1) {
    const line = lines[i]
    if (/^(链接|蓝奏|阿里|百度|夸克|提取码|密码|点击|打开)/.test(line)) continue
    if (/^https?:\/\//i.test(line)) continue
    if (/^(蓝奏|阿里云盘|百度网盘|夸克网盘)[:：]?$/.test(line)) continue
    if (/\.[a-z0-9]{2,8}$/i.test(line) && line.length <= 80) return line
  }

  return providerLabel(provider)
}

function toLink(seed) {
  return {
    provider: seed.provider || 'custom',
    name: seed.name || '',
    url: seed.url || '',
    access_code: seed.access_code || '',
    decompression_password: '',
    sort: 0,
    status: 1,
    expired_at: '',
  }
}

/**
 * 从网盘分享文案中识别下载链接（支持夸克 / 蓝奏 / 阿里 / 百度等整段粘贴）
 */
export function parseShareText(text) {
  const src = String(text || '').replace(/\u00a0/g, ' ').trim()
  if (!src) return []

  const matches = [...src.matchAll(URL_RE)]
  if (!matches.length) return []

  const seen = new Set()
  const links = []

  for (let i = 0; i < matches.length; i += 1) {
    const match = matches[i]
    const url = cleanUrl(match[0])
    if (!url || seen.has(url)) continue
    seen.add(url)

    const start = match.index ?? 0
    const prev = matches[i - 1]
    const blockStart = prev ? (prev.index ?? 0) + prev[0].length : 0
    const nextStart = matches[i + 1]?.index ?? src.length
    // 只看「上一条链接之后 → 本链接之前 / 之后到下一条之前」，避免多段粘贴时名称串台
    const before = src.slice(blockStart, start)
    const after = src.slice(start + match[0].length, nextStart)
    const provider = detectProvider(url)

    links.push(toLink({
      provider,
      name: extractName(before, provider),
      url,
      access_code: extractCode(after) || extractCode(before),
    }))
  }

  return links
}

export function mergeDownloadLinks(existing, incoming) {
  const base = Array.isArray(existing) ? [...existing] : []
  const urls = new Set(base.map((item) => String(item?.url || '').trim()).filter(Boolean))
  for (const item of incoming || []) {
    const url = String(item?.url || '').trim()
    if (!url || urls.has(url)) continue
    urls.add(url)
    base.push(item)
  }
  return base
}
