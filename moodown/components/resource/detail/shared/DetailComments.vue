<script setup>
import { PhChatCircle } from '@phosphor-icons/vue'
import CommentComposer from '~/components/common/comment/CommentComposer.vue'
import CommentList from '~/components/common/comment/CommentList.vue'
import { useCommentApi } from '~/composables/useCommentApi'
import { mapCommentView } from '~/utils/apiMappers'

const props = defineProps({
  resourceId: { type: [Number, String], required: true },
  count: { type: Number, default: 0 },
  allowComment: { type: Boolean, default: true }
})

const comments = ref([])
const total = ref(0)
const loading = ref(false)
const submitting = ref(false)
const liking = ref(false)
const errorMessage = ref('')
const tipMessage = ref('')

const { isLoggedIn, initAuth } = useAuthState()
const { openLogin } = useAuthDialog()
const { fetchComments, createComment, toggleCommentLike } = useCommentApi()

onMounted(initAuth)

/**
 * 站内信里点「提到了你」会带 #comment-{id} 锚点，评论异步加载完成后，
 * 滚动到那条评论并短暂高亮，避免只落到页面顶部还要自己找。
 */
const scrollToComment = (hash) => {
  const target = document.querySelector(hash)
  if (!(target instanceof HTMLElement)) return false
  const rect = target.getBoundingClientRect()
  if (rect.top >= 0 && rect.bottom <= window.innerHeight) return true
  const top = Math.max(0, rect.top + window.scrollY - Math.min(160, window.innerHeight * 0.2))
  window.scrollTo({ top, behavior: 'auto' })
  return true
}

const flashCommentAnchor = () => {
  if (!import.meta.client) return
  const hash = window.location.hash || ''
  if (!hash.startsWith('#comment-')) return
  nextTick(() => {
    const target = document.querySelector(hash)
    if (!(target instanceof HTMLElement)) return
    target.classList.add('is-target')
    window.setTimeout(() => target.classList.remove('is-target'), 3600)

    // 公告/登录弹窗会临时锁滚动，多试几次并在弹窗关闭后补一次
    const attempt = () => scrollToComment(hash)
    const delays = [0, 400, 1200, 2600]
    delays.forEach((ms) => window.setTimeout(attempt, ms))
    const once = () => {
      attempt()
      window.removeEventListener('pointerdown', once, true)
    }
    window.addEventListener('pointerdown', once, true)
  })
}

if (import.meta.client) {
  onMounted(() => {
    window.addEventListener('hashchange', flashCommentAnchor)
    flashCommentAnchor()
  })
  onBeforeUnmount(() => window.removeEventListener('hashchange', flashCommentAnchor))
}

const displayCount = computed(() => Math.max(Number(props.count || 0), total.value, comments.value.length))

const loadComments = async () => {
  const id = Number(props.resourceId || 0)
  if (!id) {
    comments.value = []
    total.value = 0
    return
  }

  loading.value = true
  errorMessage.value = ''
  try {
    const data = await fetchComments(id, { page: 1, pageSize: 50 })
    comments.value = (data?.items || []).map(mapCommentView).filter(Boolean)
    total.value = Number(data?.pagination?.total || comments.value.length)
  } catch (error) {
    comments.value = []
    total.value = 0
    errorMessage.value = error?.message || '加载评论失败'
  } finally {
    loading.value = false
    flashCommentAnchor()
  }
}

watch(() => props.resourceId, () => {
  loadComments()
}, { immediate: true })

watch(isLoggedIn, () => {
  loadComments()
})

const addComment = async (payload) => {
  const content = typeof payload === 'string' ? payload : payload?.content
  const mentions = typeof payload === 'string' ? [] : (payload?.mentions || [])
  if (!props.allowComment || submitting.value) return
  if (!isLoggedIn.value) {
    openLogin()
    return
  }

  submitting.value = true
  errorMessage.value = ''
  tipMessage.value = ''
  try {
    const created = await createComment(props.resourceId, { content, mentions })
    const mapped = mapCommentView(created)
    if (mapped) {
      comments.value.unshift(mapped)
      if (!mapped.pending) total.value += 1
    }
    if (created?.pending || created?.message) {
      tipMessage.value = created.message || '评论已提交，审核通过后将对其他用户可见'
    }
  } catch (error) {
    if (error?.code === 40101 || error?.code === 40301) {
      errorMessage.value = ''
      tipMessage.value = ''
      openLogin()
      return
    }
    errorMessage.value = error?.message || '发表评论失败'
  } finally {
    submitting.value = false
  }
}

const addReply = async ({ target, content, mentions = [] }) => {
  if (!props.allowComment || submitting.value || !target?.id) return
  if (!isLoggedIn.value) {
    openLogin()
    return
  }

  submitting.value = true
  errorMessage.value = ''
  tipMessage.value = ''
  try {
    const created = await createComment(props.resourceId, {
      content,
      parentId: target.id,
      mentions
    })
    const mapped = mapCommentView(created)
    if (!mapped) return

    const root = comments.value.find(item => item.id === target.id)
      || comments.value.find(item => item.replies?.some(reply => reply.id === target.id))
    if (root) {
      root.replies ||= []
      root.replies.push(mapped)
    } else {
      comments.value.unshift(mapped)
    }
    if (created?.pending || created?.message) {
      tipMessage.value = created.message || '回复已提交，审核通过后将对其他用户可见'
    }
  } catch (error) {
    if (error?.code === 40101 || error?.code === 40301) {
      errorMessage.value = ''
      tipMessage.value = ''
      openLogin()
      return
    }
    errorMessage.value = error?.message || '发表回复失败'
  } finally {
    submitting.value = false
  }
}

const toggleLike = async (target) => {
  if (!isLoggedIn.value) {
    openLogin()
    return
  }
  if (!target?.id || liking.value) return

  liking.value = true
  errorMessage.value = ''
  const prevLiked = Boolean(target.liked)
  const prevLikes = Number(target.likes || 0)
  target.liked = !prevLiked
  target.likes = Math.max(0, prevLikes + (target.liked ? 1 : -1))

  try {
    const result = await toggleCommentLike(target.id)
    target.liked = Boolean(result?.liked)
    target.likes = Number(result?.like_count ?? target.likes)
  } catch (error) {
    target.liked = prevLiked
    target.likes = prevLikes
    if (error?.code === 40101 || error?.code === 40301) {
      errorMessage.value = ''
      openLogin()
      return
    }
    errorMessage.value = error?.message || '点赞失败'
  } finally {
    liking.value = false
  }
}
</script>

<template>
  <VCard class="comments" rounded="lg" elevation="0">
    <div class="section-title">
      <div><PhChatCircle weight="bold" />评论交流 <span>{{ displayCount }}</span></div>
      <small>最新发布</small>
    </div>

    <CommentComposer
      v-if="allowComment"
      :logged-in="isLoggedIn"
      @submit="addComment"
      @login="openLogin"
    />

    <p v-if="tipMessage" class="comment-tip success">{{ tipMessage }}</p>
    <p v-if="errorMessage" class="comment-tip error">{{ errorMessage }}</p>

    <VDivider class="comment-divider" />

    <div v-if="loading" class="comment-empty">评论加载中…</div>
    <div v-else-if="!comments.length" class="comment-empty">还没有评论，来抢沙发吧</div>
    <CommentList
      v-else
      :comments="comments"
      :logged-in="isLoggedIn"
      :allow-reply="allowComment"
      @reply="addReply"
      @like="toggleLike"
      @login="openLogin"
    />
  </VCard>
</template>

<style scoped>
.comments{padding:22px;border:1px solid #e5e9ef;background:#fff}.section-title,.section-title>div{display:flex;align-items:center}.section-title{margin-bottom:16px;justify-content:space-between}.section-title>div{gap:8px;font-size:17px;font-weight:750}.section-title svg{width:20px;height:20px}.section-title span,.section-title small{color:#9299a5;font-size:11px;font-weight:500}.comment-divider{margin-top:20px}.comment-tip{margin:10px 0 0;font-size:12px;line-height:1.5;color:#8a6d3b}.comment-tip.success{color:#2e7d32}.comment-tip.error{color:#c62828}.comment-empty{padding:28px 0 8px;color:#9299a5;font-size:13px;text-align:center}@media(max-width:600px){.comments{padding:15px}.section-title>div{font-size:15px}}
.comments{border-color:rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.section-title span,.section-title small,.comment-empty{color:rgba(var(--v-theme-on-surface),.52)}
.comments :deep(.comment-item.is-target){border-radius:10px;background:rgba(var(--v-theme-primary),.08);box-shadow:inset 0 0 0 1px rgba(var(--v-theme-primary),.3);transition:background .5s ease,box-shadow .5s ease}
</style>
