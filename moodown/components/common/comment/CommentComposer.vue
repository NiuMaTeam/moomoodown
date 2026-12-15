<script setup>
import { PhAt, PhHash, PhImage, PhLockKey, PhPaperPlaneTilt, PhSmiley, PhX } from '@phosphor-icons/vue'
import { useUserApi } from '~/composables/useUserApi'
import { useAuthState } from '~/composables/useAuthState'
import { splitCommentTokens, activeMentionIds } from '~/utils/textTokens'

const props = defineProps({
  replyingTo: { type: Object, default: null },
  compact: { type: Boolean, default: false },
  loggedIn: { type: Boolean, default: false }
})
const emit = defineEmits(['submit', 'cancel', 'login'])

const message = ref('')
const textarea = ref(null)
const highlightLayer = ref(null)
const emojis = ['😀', '😄', '🥳', '😍', '🤔', '👍', '🎉', '❤️', '🔥', '✨', '😂', '😭']

/* ---------------- @提及 ---------------- */
const { searchUsers } = useUserApi()
const mentions = ref([])            // 已选中的提及 [{ id, name }]
const mentionOpen = ref(false)
const mentionQuery = ref('')
const mentionAnchor = ref(-1)       // 当前触发 '@' 在文本中的位置
const mentionLoading = ref(false)
const mentionActive = ref(0)
const mentionList = ref([])
const suppressSearch = ref(false)
const mentionStyle = ref({ left: '0px', top: '0px', width: '300px' })
const fieldEl = ref(null)
const wrapEl = ref(null)
const mirrorEl = ref(null)
let searchTimer = null
let searchToken = 0

// 只有文本里仍然保留着「@昵称」才算有效提及，删掉文字后提示同步消失
// 自己 @ 自己不会触发通知，所以提示里也不把他算进去
const { user: authUser } = useAuthState()
const selfId = computed(() => Number(authUser.value?.id || 0))
const effectiveMentions = computed(() =>
  activeMentionIds(message.value, mentions.value).filter(id => Number(id) !== selfId.value)
)
const mentionCount = computed(() => effectiveMentions.value.length)

const highlightTokens = computed(() => splitCommentTokens(message.value, mentions.value))

const syncScroll = () => {
  const el = textarea.value
  if (el && highlightLayer.value) highlightLayer.value.scrollTop = el.scrollTop
  if (mentionOpen.value) positionPanel()
}

/**
 * 用镜像层测量光标位置，让候选面板贴着光标弹出（和输入法候选一样）。
 */
const caretPoint = () => {
  const el = textarea.value
  const wrap = wrapEl.value
  const mirror = mirrorEl.value
  if (!el || !wrap || !mirror) return null

  const caret = el.selectionStart ?? 0
  mirror.textContent = message.value.slice(0, caret)
  const marker = document.createElement('span')
  marker.textContent = '\u200b'
  mirror.appendChild(marker)

  const lineHeight = parseFloat(getComputedStyle(el).lineHeight) || 22
  return {
    left: wrap.offsetLeft + wrap.clientLeft + marker.offsetLeft - el.scrollLeft,
    top: wrap.offsetTop + wrap.clientTop + marker.offsetTop + lineHeight + 4 - el.scrollTop,
    caretTop: wrap.offsetTop + wrap.clientTop + marker.offsetTop - el.scrollTop,
    lineHeight
  }
}

const positionPanel = () => {
  const field = fieldEl.value
  const point = caretPoint()
  if (!field || !point) return

  const fieldWidth = field.clientWidth
  const width = Math.min(320, fieldWidth)
  const left = Math.max(4, Math.min(point.left, fieldWidth - width - 4))
  mentionStyle.value = { left: `${left}px`, top: `${point.top}px`, width: `${width}px` }

  // 下方空间不足时翻到光标上方
  nextTick(() => {
    const panel = field.querySelector('.mention-panel')
    const height = panel?.offsetHeight || 0
    if (!height) return
    if (point.top + height > field.clientHeight + 60 && point.caretTop - height - 6 > 0) {
      mentionStyle.value = { ...mentionStyle.value, top: `${point.caretTop - height - 6}px` }
    }
  })
}

const resetMention = () => {
  mentionOpen.value = false
  mentionQuery.value = ''
  mentionAnchor.value = -1
  mentionList.value = []
  mentionActive.value = 0
}

/**
 * 输入法（拼音等）组合输入期间 v-model 不会同步，高亮层会滞后于输入框，
 * 表现为「正在输入的字看不见」。这里统一按 DOM 实时值同步文本，再顺手识别 @。
 */
const onInput = (event) => {
  const value = event?.target?.value
  if (typeof value === 'string') message.value = value
  detectMention()
}

const searchMention = async (keyword) => {
  mentionQuery.value = keyword
  if (!keyword) {
    mentionList.value = []
    mentionLoading.value = false
    return
  }
  const token = ++searchToken
  mentionLoading.value = true
  try {
    const rows = await searchUsers(keyword, { limit: 8 })
    if (token !== searchToken) return
    mentionList.value = Array.isArray(rows) ? rows : []
    mentionActive.value = 0
    positionPanel()
  } catch {
    if (token === searchToken) mentionList.value = []
  } finally {
    if (token === searchToken) mentionLoading.value = false
  }
}

const detectMention = () => {
  const el = textarea.value
  if (!el) return
  const caret = el.selectionStart ?? 0
  const before = message.value.slice(0, caret)
  // 只识别行首、空白或标点之后的 @，避免邮箱里的 @ 触发候选
  const match = before.match(/(^|[\s(（[【,，。:：;；!！?？])@([\p{L}\p{N}_.\-]{0,20})$/u)
  if (!match) {
    resetMention()
    return
  }
  mentionAnchor.value = match.index + match[1].length
  mentionOpen.value = true
  positionPanel()
  const keyword = match[2] || ''
  mentionQuery.value = keyword
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => searchMention(keyword), keyword ? 180 : 0)
}

const applyMention = (user) => {
  if (!user) return
  const el = textarea.value
  const caret = el?.selectionStart ?? message.value.length
  const anchor = mentionAnchor.value >= 0 ? mentionAnchor.value : caret
  const before = message.value.slice(0, anchor)
  const after = message.value.slice(caret)
  const token = `@${user.name} `
  message.value = before + token + after
  if (!mentions.value.some(item => item.id === user.id)) {
    mentions.value.push({ id: user.id, name: user.name })
  }
  suppressSearch.value = true
  resetMention()
  nextTick(() => {
    suppressSearch.value = false
    const pos = before.length + token.length
    el?.focus?.()
    el?.setSelectionRange?.(pos, pos)
  })
}

const onKeydown = (event) => {
  if (event.ctrlKey && event.key === 'Enter') {
    event.preventDefault()
    submit()
    return
  }
  if (!mentionOpen.value) return
  if (event.key === 'ArrowDown') {
    event.preventDefault()
    if (mentionList.value.length) {
      mentionActive.value = (mentionActive.value + 1) % mentionList.value.length
    }
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    if (mentionList.value.length) {
      mentionActive.value = (mentionActive.value - 1 + mentionList.value.length) % mentionList.value.length
    }
  } else if (event.key === 'Enter' || event.key === 'Tab') {
    if (mentionList.value.length) {
      event.preventDefault()
      applyMention(mentionList.value[mentionActive.value])
    }
  } else if (event.key === 'Escape') {
    event.preventDefault()
    resetMention()
  }
}

/* ---------------- 表情 / 话题 ---------------- */
const insertText = async (text) => {
  const el = textarea.value
  if (!el) {
    message.value += text
    return
  }
  const start = el.selectionStart ?? message.value.length
  const end = el.selectionEnd ?? start
  message.value = message.value.slice(0, start) + text + message.value.slice(end)
  await nextTick()
  const pos = start + text.length
  el.focus()
  el.setSelectionRange(pos, pos)
}

const applyEmoji = async (emoji) => {
  await insertText(emoji)
}

/* ---------------- 提交 ---------------- */
const submit = () => {
  const content = message.value.trim()
  if (!content) return
  const ids = effectiveMentions.value
  emit('submit', { content, mentions: ids, mentionUsers: mentions.value.slice() })
  message.value = ''
  mentions.value = []
  resetMention()
}

const onBlur = () => {
  // 延迟关闭，保证候选项的 mousedown 能先执行
  setTimeout(() => { mentionOpen.value = false }, 120)
}
</script>

<template>
  <div class="comment-composer" :class="{ compact }">
    <button v-if="!loggedIn" type="button" class="login-to-comment" @click="emit('login')">
      <i><PhLockKey weight="duotone" /></i>
      <span><strong>登录后参与讨论</strong><small>登录后可以留言、回复、@好友和发表情</small></span>
      <b>立即登录</b>
    </button>
    <template v-else>
      <div v-if="replyingTo" class="replying-tip">
        <span>回复 <strong>@{{ replyingTo.author }}</strong></span>
        <button type="button" aria-label="取消回复" @click="emit('cancel')"><PhX /></button>
      </div>

      <div ref="fieldEl" class="composer-field" :class="{ 'is-mentioning': mentionOpen }">
        <div ref="wrapEl" class="composer-input-wrap">
          <div ref="highlightLayer" class="composer-highlight" aria-hidden="true"><span
            v-for="(token, index) in highlightTokens"
            :key="index"
            :class="token.type === 'mention' ? 'hl-mention' : (token.type === 'topic' ? 'hl-topic' : '')"
          >{{ token.text }}</span><span v-if="!message" class="hl-placeholder">{{ replyingTo ? `回复 @${replyingTo.author}…` : '友善交流，说说你的看法… 输入 @ 可以提及好友' }}</span></div>
          <div ref="mirrorEl" class="composer-highlight composer-mirror" aria-hidden="true" />
          <textarea
            ref="textarea"
            :value="message"
            class="composer-input"
            rows="3"
            spellcheck="false"
            @input="onInput"
            @compositionupdate="onInput"
            @compositionend="onInput"
            @keydown="onKeydown"
            @click="detectMention"
            @scroll="syncScroll"
            @blur="onBlur"
          />
        </div>

        <div v-if="mentionOpen" class="mention-panel" :style="mentionStyle">
          <div v-if="mentionLoading" class="mention-state">搜索中…</div>
          <template v-else-if="mentionList.length">
            <button
              v-for="(user, index) in mentionList"
              :key="user.id"
              type="button"
              class="mention-item"
              :class="{ active: index === mentionActive }"
              @mousedown.prevent="applyMention(user)"
              @mouseenter="mentionActive = index"
            >
              <img v-if="user.avatar_url" class="mention-avatar" :src="user.avatar_url" :alt="user.name">
              <i v-else class="mention-avatar placeholder">{{ user.name.slice(0, 1) }}</i>
              <span class="mention-name">{{ user.name }}</span>
              <img v-if="user.verification_icon_url" class="mention-verified" :src="user.verification_icon_url" alt="认证">
              <em v-if="user.level_name">{{ user.level_name }}</em>
            </button>
          </template>
          <div v-else class="mention-state">{{ mentionQuery ? '没有找到相关用户' : '输入昵称或用户名搜索' }}</div>
        </div>

        <div class="comment-tools">
          <VMenu location="top start" :offset="8">
            <template #activator="{ props: menuProps }">
              <button v-bind="menuProps" type="button" title="插入表情"><PhSmiley /><span>表情</span></button>
            </template>
            <VCard class="emoji-picker" rounded="lg" elevation="8">
              <button v-for="emoji in emojis" :key="emoji" type="button" @click="applyEmoji(emoji)">{{ emoji }}</button>
            </VCard>
          </VMenu>
          <button type="button" title="提及用户，输入 @ 也可以" @click="insertText('@')"><PhAt /><span>提及</span></button>
          <button type="button" title="添加话题" @click="insertText(' #话题 ')"><PhHash /><span>话题</span></button>
          <VTooltip text="暂不支持上传图片" location="top">
            <template #activator="{ props: tipProps }">
              <button v-bind="tipProps" type="button" class="disabled-tool" disabled><PhImage /><span>图片</span></button>
            </template>
          </VTooltip>
        </div>
        <VBtn class="composer-submit" color="primary" variant="flat" size="small" :disabled="!message.trim()" @click="submit">
          <PhPaperPlaneTilt />{{ replyingTo ? '发表回复' : '发表评论' }}
        </VBtn>
      </div>
      <div class="composer-footer">
        <span>Ctrl + Enter 快速发布</span>
        <span v-if="mentionCount" class="mention-hint">已提及 {{ mentionCount }} 人，发布后会通知对方</span>
      </div>
    </template>
  </div>
</template>

<style scoped>
.comment-composer{display:grid;gap:8px}
.login-to-comment{display:grid;width:100%;min-height:88px;padding:14px;grid-template-columns:42px minmax(0,1fr) auto;align-items:center;gap:12px;border:1px dashed rgba(var(--v-theme-on-surface),.16);border-radius:11px;background:rgba(var(--v-theme-on-surface),.03);color:rgba(var(--v-theme-on-surface),.7);cursor:pointer;text-align:left}
.login-to-comment i{display:grid;width:42px;height:42px;place-items:center;border-radius:12px;background:rgba(var(--v-theme-primary),.12);color:rgb(var(--v-theme-primary));font-style:normal}
.login-to-comment i svg{width:23px;height:23px}
.login-to-comment span{display:grid;gap:4px}
.login-to-comment strong{font-size:13px}
.login-to-comment small{color:rgba(var(--v-theme-on-surface),.5);font-size:11px}
.login-to-comment b{padding:7px 11px;border-radius:8px;background:rgb(var(--v-theme-primary));color:#fff;font-size:11px}
.replying-tip,.composer-footer{display:flex;align-items:center;justify-content:space-between}
.replying-tip{padding:8px 10px;border-radius:8px;background:rgba(var(--v-theme-primary),.08);color:rgba(var(--v-theme-on-surface),.65);font-size:11px}
.replying-tip strong{color:rgb(var(--v-theme-primary))}
.replying-tip button{display:grid;padding:2px;border:0;place-items:center;background:transparent;color:rgba(var(--v-theme-on-surface),.5);cursor:pointer}
.replying-tip svg{width:15px}
.composer-field{position:relative}
.composer-input-wrap{position:relative;border:1px solid rgba(var(--v-theme-on-surface),.14);border-radius:8px;background:rgb(var(--v-theme-surface));transition:border-color .18s,box-shadow .18s}
.composer-input-wrap:focus-within{border-color:rgb(var(--v-theme-primary));box-shadow:0 0 0 2px rgba(var(--v-theme-primary),.14)}
.composer-highlight,.composer-input{margin:0;padding:12px 12px 78px;font:inherit;font-size:14px;line-height:1.6;letter-spacing:0;white-space:pre-wrap;overflow-wrap:break-word;word-break:break-word;border:0}
.composer-highlight{position:absolute;inset:0;overflow:hidden;color:rgb(var(--v-theme-on-surface));pointer-events:none}
.composer-mirror{visibility:hidden}
.composer-input{position:relative;display:block;width:100%;min-height:112px;max-height:260px;resize:vertical;background:transparent;color:transparent;caret-color:rgb(var(--v-theme-on-surface));outline:none}
.composer-input::selection{background:rgba(var(--v-theme-primary),.24)}
.hl-mention{color:#2f88ff;font-weight:650}
.hl-topic{color:#0ea5a5;font-weight:600}
.hl-placeholder{color:rgba(var(--v-theme-on-surface),.42)}
.mention-panel{position:absolute;z-index:6;max-height:240px;padding:6px;overflow:auto;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:10px;background:rgb(var(--v-theme-surface));box-shadow:0 16px 40px rgba(15,23,42,.22)}
.mention-item{display:flex;width:100%;padding:7px 8px;align-items:center;gap:8px;border:0;border-radius:8px;background:transparent;color:rgb(var(--v-theme-on-surface));cursor:pointer;text-align:left}
.mention-item.active,.mention-item:hover{background:rgba(var(--v-theme-primary),.1)}
.mention-avatar{width:26px;height:26px;flex:none;border-radius:50%;object-fit:cover;font-style:normal}
.mention-avatar.placeholder{display:grid;place-items:center;background:rgba(var(--v-theme-primary),.16);color:rgb(var(--v-theme-primary));font-size:12px;font-weight:700}
.mention-name{overflow:hidden;flex:1;text-overflow:ellipsis;white-space:nowrap;font-size:12px;font-weight:600}
.mention-verified{width:13px;height:13px;flex:none}
.mention-item em{color:rgba(var(--v-theme-on-surface),.45);font-size:10px;font-style:normal}
.mention-state{padding:12px 10px;color:rgba(var(--v-theme-on-surface),.5);font-size:11px;text-align:center}
.mention-hint{color:rgb(var(--v-theme-primary));font-weight:600}
.comment-tools{display:flex;position:absolute;bottom:12px;left:12px;align-items:center;gap:3px}
.comment-tools button{display:flex;height:28px;padding:0 7px;align-items:center;gap:4px;border:0;border-radius:6px;background:transparent;color:rgba(var(--v-theme-on-surface),.55);cursor:pointer;font-size:10px;transition:background .16s,color .16s}
.comment-tools button:hover{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary))}
.comment-tools svg{width:16px;height:16px}
.comment-tools .disabled-tool{cursor:not-allowed;opacity:.38}
.composer-submit{position:absolute;right:10px;bottom:10px}
.composer-submit :deep(.v-btn__content){gap:5px}
.composer-footer{min-height:16px;color:rgba(var(--v-theme-on-surface),.45);font-size:10px}
.emoji-picker{display:grid;width:212px;padding:10px;grid-template-columns:repeat(6,1fr);gap:4px;background:rgb(var(--v-theme-surface))}
.emoji-picker button{display:grid;width:28px;height:28px;border:0;place-items:center;border-radius:6px;background:transparent;cursor:pointer;font-size:18px}
.emoji-picker button:hover{background:rgba(var(--v-theme-primary),.12)}
.compact .composer-input{min-height:96px;padding-bottom:72px}
@media(max-width:600px){
  .login-to-comment{grid-template-columns:38px minmax(0,1fr);min-height:80px}
  .login-to-comment i{width:38px;height:38px}
  .login-to-comment b{display:none}
  .composer-highlight,.composer-input{padding-right:12px;padding-bottom:72px}
  .composer-submit{right:8px;bottom:8px;padding:0 10px}
  .comment-tools{bottom:11px;left:7px}
  .comment-tools button{padding:0 5px}
  .comment-tools button span{display:none}
  .composer-footer{display:none}
  .mention-panel{width:100%}
}
</style>
