/**
 * 评论文本分词：把 @提及 与 #话题 从纯文本里切出来，供前台高亮渲染。
 * 只在展示层使用，落库内容仍为纯文本。
 */

const TOPIC_PATTERN = /#[^\s#@]{1,20}/u

function escapeRegExp(text) {
  return String(text).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

/**
 * @param {string} text 评论正文
 * @param {Array<{id:number,name:string}>} mentions 后端返回的提及用户
 * @returns {Array<{type:'text'|'mention'|'topic',text:string,id?:number,name?:string,topic?:string}>}
 */
export function splitCommentTokens(text, mentions = []) {
  const raw = String(text || '')
  if (!raw) return []

  const names = (Array.isArray(mentions) ? mentions : [])
    .filter(item => item && item.name)
    .map(item => ({ id: Number(item.id || 0), name: String(item.name) }))
    .sort((a, b) => b.name.length - a.name.length)

  const parts = []
  if (names.length) {
    parts.push(`@(?:${names.map(item => escapeRegExp(item.name)).join('|')})`)
  }
  parts.push(TOPIC_PATTERN.source)

  const matcher = new RegExp(parts.join('|'), 'gu')
  const tokens = []
  let cursor = 0
  let match

  while ((match = matcher.exec(raw)) !== null) {
    const hit = match[0]
    if (match.index > cursor) {
      tokens.push({ type: 'text', text: raw.slice(cursor, match.index) })
    }
    if (hit.startsWith('#') && hit.length > 1) {
      tokens.push({ type: 'topic', text: hit, topic: hit.slice(1) })
    } else {
      const name = hit.slice(1)
      const owner = names.find(item => item.name === name)
      tokens.push({ type: 'mention', text: hit, name, id: owner?.id || 0 })
    }
    cursor = match.index + hit.length
  }

  if (cursor < raw.length) {
    tokens.push({ type: 'text', text: raw.slice(cursor) })
  }
  return tokens
}

/**
 * 提交前过滤：文本里已经被删掉的提及不再发通知。
 * @param {string} text
 * @param {Array<{id:number,name:string}>} mentions
 * @returns {number[]}
 */
export function activeMentionIds(text, mentions = []) {
  const raw = String(text || '')
  return (Array.isArray(mentions) ? mentions : [])
    .filter(item => item && item.id && item.name && raw.includes(`@${item.name}`))
    .map(item => Number(item.id))
    .filter((id, index, list) => id > 0 && list.indexOf(id) === index)
}
