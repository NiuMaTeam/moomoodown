/**
 * 资源分享海报：Canvas 合成封面、文案与二维码。
 */

function roundRect(ctx, x, y, w, h, r) {
  const radius = Math.min(r, w / 2, h / 2)
  ctx.beginPath()
  ctx.moveTo(x + radius, y)
  ctx.arcTo(x + w, y, x + w, y + h, radius)
  ctx.arcTo(x + w, y + h, x, y + h, radius)
  ctx.arcTo(x, y + h, x, y, radius)
  ctx.arcTo(x, y, x + w, y, radius)
  ctx.closePath()
}

function wrapText(ctx, text, maxWidth, maxLines = 3) {
  const chars = String(text || '')
  const lines = []
  let line = ''
  for (const char of chars) {
    const next = line + char
    if (ctx.measureText(next).width > maxWidth && line) {
      lines.push(line)
      line = char
      if (lines.length >= maxLines) break
    } else {
      line = next
    }
  }
  if (lines.length < maxLines && line) lines.push(line)
  if (lines.length === maxLines && chars.length > lines.join('').length) {
    const last = lines[maxLines - 1]
    lines[maxLines - 1] = `${last.slice(0, Math.max(1, last.length - 1))}…`
  }
  return lines
}

function loadImage(src, { crossOrigin = true } = {}) {
  return new Promise((resolve, reject) => {
    if (!src) {
      reject(new Error('empty image'))
      return
    }
    const img = new Image()
    if (crossOrigin) img.crossOrigin = 'anonymous'
    img.onload = () => resolve(img)
    img.onerror = () => reject(new Error('image load failed'))
    img.src = src
  })
}

async function loadImageSafe(src) {
  if (!src) return null
  try {
    return await loadImage(src, { crossOrigin: true })
  } catch {
    return null
  }
}

function qrUrl(link, size = 280) {
  return `https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&margin=8&data=${encodeURIComponent(link)}`
}

function drawCoverPlaceholder(ctx, x, y, w, h, title) {
  const gradient = ctx.createLinearGradient(x, y, x + w, y + h)
  gradient.addColorStop(0, '#1a5bb8')
  gradient.addColorStop(0.55, '#3b82f6')
  gradient.addColorStop(1, '#21aeb7')
  ctx.fillStyle = gradient
  ctx.fillRect(x, y, w, h)
  ctx.fillStyle = 'rgba(255,255,255,.92)'
  ctx.font = '700 42px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  ctx.fillText('MOODOWN', x + 36, y + h / 2)
  ctx.font = '500 28px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  ctx.fillStyle = 'rgba(255,255,255,.75)'
  const lines = wrapText(ctx, title || '精选数字资源', w - 72, 2)
  lines.forEach((line, index) => {
    ctx.fillText(line, x + 36, y + h / 2 + 48 + index * 36)
  })
}

function drawCover(ctx, image, x, y, w, h) {
  const scale = Math.max(w / image.width, h / image.height)
  const dw = image.width * scale
  const dh = image.height * scale
  const dx = x + (w - dw) / 2
  const dy = y + (h - dh) / 2
  ctx.drawImage(image, dx, dy, dw, dh)
}

/**
 * @param {{
 *  title: string,
 *  description?: string,
 *  image?: string,
 *  url: string,
 *  brandName?: string,
 *  brandLogo?: string,
 *  accessLabel?: string,
 *  priceLabel?: string
 * }} options
 * @returns {Promise<HTMLCanvasElement>}
 */
export async function renderSharePoster(options = {}) {
  const width = 750
  const height = 1220
  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height
  const ctx = canvas.getContext('2d')

  const brandName = options.brandName || 'MOODOWN'
  const title = options.title || '资源分享'
  const description = options.description || '扫码打开资源详情，查看预览与下载信息。'
  const accessLabel = options.accessLabel || ''
  const priceLabel = options.priceLabel || ''
  const url = options.url || ''

  const bg = ctx.createLinearGradient(0, 0, width, height)
  bg.addColorStop(0, '#f3f7ff')
  bg.addColorStop(0.5, '#ffffff')
  bg.addColorStop(1, '#eef8f7')
  ctx.fillStyle = bg
  ctx.fillRect(0, 0, width, height)

  const topBar = ctx.createLinearGradient(0, 0, width, 0)
  topBar.addColorStop(0, '#1a5bb8')
  topBar.addColorStop(0.55, '#3b82f6')
  topBar.addColorStop(1, '#21aeb7')
  ctx.fillStyle = topBar
  ctx.fillRect(0, 0, width, 12)

  const logo = await loadImageSafe(options.brandLogo)
  if (logo) {
    ctx.save()
    roundRect(ctx, 48, 48, 52, 52, 14)
    ctx.clip()
    ctx.drawImage(logo, 48, 48, 52, 52)
    ctx.restore()
    ctx.fillStyle = '#1f2937'
    ctx.font = '800 34px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
    ctx.fillText(brandName, 118, 72)
    ctx.fillStyle = '#6b7280'
    ctx.font = '500 20px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
    ctx.fillText('SHARE POSTER', 118, 102)
  } else {
    ctx.fillStyle = '#1f2937'
    ctx.font = '800 34px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
    ctx.fillText(brandName, 48, 78)
    ctx.fillStyle = '#6b7280'
    ctx.font = '500 20px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
    ctx.fillText('SHARE POSTER', 48, 110)
  }

  const coverX = 48
  const coverY = 140
  const coverW = width - 96
  const coverH = 470

  ctx.save()
  ctx.shadowColor = 'rgba(31, 41, 55, 0.14)'
  ctx.shadowBlur = 30
  ctx.shadowOffsetY = 16
  roundRect(ctx, coverX, coverY, coverW, coverH, 28)
  ctx.fillStyle = '#fff'
  ctx.fill()
  ctx.restore()

  ctx.save()
  roundRect(ctx, coverX, coverY, coverW, coverH, 28)
  ctx.clip()
  const cover = await loadImageSafe(options.image)
  if (cover?.width) {
    drawCover(ctx, cover, coverX, coverY, coverW, coverH)
  } else {
    drawCoverPlaceholder(ctx, coverX, coverY, coverW, coverH, title)
  }
  const shade = ctx.createLinearGradient(0, coverY + coverH - 140, 0, coverY + coverH)
  shade.addColorStop(0, 'rgba(15,23,42,0)')
  shade.addColorStop(1, 'rgba(15,23,42,.55)')
  ctx.fillStyle = shade
  ctx.fillRect(coverX, coverY + coverH - 140, coverW, 140)
  ctx.restore()

  let badgeX = 48
  const badgeY = 640
  const badges = [accessLabel, priceLabel].filter(Boolean)
  badges.forEach((label, index) => {
    ctx.font = '700 22px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
    const tw = ctx.measureText(label).width + 28
    const colors = ['#3b82f6', '#f59e0b']
    roundRect(ctx, badgeX, badgeY, tw, 40, 20)
    ctx.fillStyle = colors[index % colors.length]
    ctx.fill()
    ctx.fillStyle = '#fff'
    ctx.fillText(label, badgeX + 14, badgeY + 28)
    badgeX += tw + 12
  })

  ctx.fillStyle = '#111827'
  ctx.font = '800 42px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  const titleLines = wrapText(ctx, title, width - 96, 2)
  titleLines.forEach((line, index) => {
    ctx.fillText(line, 48, 730 + index * 54)
  })

  ctx.fillStyle = '#6b7280'
  ctx.font = '400 26px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  const descLines = wrapText(ctx, description, width - 96, 2)
  const descStart = 730 + titleLines.length * 54 + 18
  descLines.forEach((line, index) => {
    ctx.fillText(line, 48, descStart + index * 38)
  })

  const bottomY = Math.min(1000, Math.max(900, descStart + descLines.length * 38 + 36))
  roundRect(ctx, 48, bottomY, width - 96, 180, 24)
  ctx.fillStyle = '#fff'
  ctx.fill()
  ctx.strokeStyle = '#e5eaf1'
  ctx.lineWidth = 2
  roundRect(ctx, 48, bottomY, width - 96, 180, 24)
  ctx.stroke()

  const qr = await loadImageSafe(qrUrl(url, 280))
  const qrSize = 132
  const qrX = 72
  const qrY = bottomY + 24
  if (qr?.width) {
    ctx.fillStyle = '#fff'
    ctx.fillRect(qrX - 4, qrY - 4, qrSize + 8, qrSize + 8)
    ctx.drawImage(qr, qrX, qrY, qrSize, qrSize)
  } else {
    roundRect(ctx, qrX, qrY, qrSize, qrSize, 12)
    ctx.fillStyle = '#f3f4f6'
    ctx.fill()
    ctx.fillStyle = '#9ca3af'
    ctx.font = '600 20px sans-serif'
    ctx.fillText('QR', qrX + 48, qrY + 72)
  }

  ctx.fillStyle = '#111827'
  ctx.font = '800 30px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  ctx.fillText('扫码查看资源', 230, bottomY + 70)
  ctx.fillStyle = '#6b7280'
  ctx.font = '400 22px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  ctx.fillText('长按识别二维码，或复制链接分享给好友', 230, bottomY + 112)
  ctx.fillStyle = '#3b82f6'
  ctx.font = '600 20px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  const shortUrl = String(url).replace(/^https?:\/\//, '')
  const urlLine = wrapText(ctx, shortUrl, 430, 1)[0] || shortUrl
  ctx.fillText(urlLine, 230, bottomY + 148)

  ctx.fillStyle = '#9ca3af'
  ctx.font = '500 18px "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif'
  ctx.fillText(`${brandName} · 数字资源分享`, 48, height - 28)

  return canvas
}

export function canvasToBlob(canvas, type = 'image/png', quality = 0.95) {
  return new Promise((resolve, reject) => {
    canvas.toBlob((blob) => {
      if (!blob) reject(new Error('海报生成失败'))
      else resolve(blob)
    }, type, quality)
  })
}

export async function copyPosterToClipboard(canvas) {
  const blob = await canvasToBlob(canvas)
  if (!navigator?.clipboard?.write || typeof ClipboardItem === 'undefined') {
    throw new Error('当前浏览器不支持复制图片，请改用下载海报')
  }
  await navigator.clipboard.write([
    new ClipboardItem({ [blob.type]: blob })
  ])
}

export async function downloadPoster(canvas, filename = 'moodown-share.png') {
  const blob = await canvasToBlob(canvas)
  const href = URL.createObjectURL(blob)
  const anchor = document.createElement('a')
  anchor.href = href
  anchor.download = filename
  document.body.appendChild(anchor)
  anchor.click()
  anchor.remove()
  URL.revokeObjectURL(href)
}

export async function copyText(text) {
  if (!text) throw new Error('链接为空')
  if (navigator?.clipboard?.writeText) {
    await navigator.clipboard.writeText(text)
    return
  }
  const input = document.createElement('textarea')
  input.value = text
  input.setAttribute('readonly', '')
  input.style.position = 'fixed'
  input.style.left = '-9999px'
  document.body.appendChild(input)
  input.select()
  const ok = document.execCommand('copy')
  input.remove()
  if (!ok) throw new Error('复制失败')
}

export function accessLabelOf(item = {}) {
  const map = {
    free: '免费',
    member: '会员',
    paid: '付费',
    password: '密令'
  }
  return map[String(item.access_type || '')] || ''
}

export function priceLabelOf(item = {}) {
  const price = Number(item.price || 0)
  if (String(item.access_type || '') === 'free' || price <= 0) return '免费获取'
  return `¥ ${price.toFixed(price % 1 ? 2 : 0)}`
}
