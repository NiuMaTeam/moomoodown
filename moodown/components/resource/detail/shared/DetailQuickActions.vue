<script setup>
import { PhHeart, PhShareNetwork, PhThumbsUp } from '@phosphor-icons/vue'

const props = defineProps({
  likes: { type: [String, Number], default: 0 },
  favorites: { type: [String, Number], default: 0 },
  shares: { type: [String, Number], default: 0 },
  liked: { type: Boolean, default: false },
  favorited: { type: Boolean, default: false },
  item: { type: Object, default: () => ({}) },
  appearance: { type: String, default: 'card' }
})

const emit = defineEmits(['update:stats'])

const { toggleLike, toggleFavorite } = useResourceApi()
const { isLoggedIn } = useAuthState()
const { openLogin } = useAuthDialog()

const liked = ref(Boolean(props.liked))
const collected = ref(Boolean(props.favorited))
const likeCount = ref(Number(props.likes || 0))
const favoriteCount = ref(Number(props.favorites || 0))
const shareCount = ref(Number(props.shares || 0))
const pending = ref(false)
const shareDialog = ref(false)
const currentUrl = ref('')

watch(
  () => [props.liked, props.favorited, props.likes, props.favorites, props.shares],
  ([nextLiked, nextFavorited, nextLikes, nextFavorites, nextShares]) => {
    liked.value = Boolean(nextLiked)
    collected.value = Boolean(nextFavorited)
    likeCount.value = Number(nextLikes || 0)
    favoriteCount.value = Number(nextFavorites || 0)
    shareCount.value = Number(nextShares || 0)
  }
)

onMounted(() => {
  currentUrl.value = window.location.href
})

const resourceId = computed(() => Number(props.item?.id || 0))

const emitStats = () => {
  emit('update:stats', {
    likes: likeCount.value,
    favorites: favoriteCount.value,
    shares: shareCount.value,
    liked: liked.value,
    favorited: collected.value
  })
}

const onLike = async () => {
  if (!resourceId.value || pending.value) return
  if (!isLoggedIn.value) {
    openLogin()
    return
  }

  const prevLiked = liked.value
  const prevCount = likeCount.value
  liked.value = !prevLiked
  likeCount.value = Math.max(0, prevCount + (liked.value ? 1 : -1))
  pending.value = true

  try {
    const result = await toggleLike(resourceId.value)
    liked.value = Boolean(result?.liked)
    likeCount.value = Number(result?.like_count ?? likeCount.value)
    emitStats()
  } catch (error) {
    liked.value = prevLiked
    likeCount.value = prevCount
    if (error?.code === 40101 || error?.code === 40301) {
      openLogin()
    }
  } finally {
    pending.value = false
  }
}

const onFavorite = async () => {
  if (!resourceId.value || pending.value) return
  if (!isLoggedIn.value) {
    openLogin()
    return
  }

  const prevCollected = collected.value
  const prevCount = favoriteCount.value
  collected.value = !prevCollected
  favoriteCount.value = Math.max(0, prevCount + (collected.value ? 1 : -1))
  pending.value = true

  try {
    const result = await toggleFavorite(resourceId.value)
    collected.value = Boolean(result?.favorited)
    favoriteCount.value = Number(result?.favorite_count ?? favoriteCount.value)
    emitStats()
  } catch (error) {
    collected.value = prevCollected
    favoriteCount.value = prevCount
    if (error?.code === 40101 || error?.code === 40301) {
      openLogin()
    }
  } finally {
    pending.value = false
  }
}

const onShared = (payload = {}) => {
  if (payload.share_count != null) {
    shareCount.value = Number(payload.share_count)
  } else if (payload.counted) {
    shareCount.value += 1
  }
  emitStats()
}
</script>

<template>
  <VCard class="quick-actions" :class="{ 'is-article': appearance === 'article' }" rounded="xl" elevation="0">
    <p v-if="appearance === 'article'" class="article-action-hint">喜欢这篇文章，就支持一下吧</p>
    <VBtn :variant="liked ? 'flat' : 'tonal'" color="primary" :disabled="pending" @click="onLike">
      <PhThumbsUp :weight="liked ? 'fill' : 'duotone'" />
      <span>{{ liked ? '已点赞' : '点赞' }}<strong>{{ likeCount }}</strong></span>
    </VBtn>
    <VBtn :variant="collected ? 'flat' : 'tonal'" color="error" :disabled="pending" @click="onFavorite">
      <PhHeart :weight="collected ? 'fill' : 'duotone'" />
      <span>{{ collected ? '已收藏' : '收藏' }}<strong>{{ favoriteCount }}</strong></span>
    </VBtn>
    <VBtn variant="tonal" color="info" @click="shareDialog = true">
      <PhShareNetwork weight="duotone" />
      <span>分享<strong>{{ shareCount }}</strong></span>
    </VBtn>

    <SharePosterDialog
      v-model="shareDialog"
      :item="item"
      :url="currentUrl"
      @shared="onShared"
    />
  </VCard>
</template>

<style scoped>
.quick-actions{display:grid;padding:11px;grid-template-columns:repeat(3,1fr);gap:8px;border:1px solid #dfe5ed;background:#fff;box-shadow:0 5px 16px rgba(34,44,59,.07)!important}.quick-actions .v-btn{height:58px!important;min-width:0!important;padding:0 7px!important;border-radius:10px!important}.quick-actions .v-btn :deep(.v-btn__content){display:flex;flex-direction:column;gap:3px}.quick-actions .v-btn svg{width:21px;height:21px}.quick-actions .v-btn span{display:flex;align-items:center;gap:4px;font-size:11px}.quick-actions .v-btn strong{font-size:11px;font-weight:800}
.quick-actions.is-article{display:flex;margin-top:38px;padding:26px 10px 6px;align-items:center;justify-content:center;flex-wrap:wrap;border:0;border-top:1px solid rgba(var(--v-theme-on-surface),.08);border-radius:0!important;background:transparent!important;box-shadow:none!important;gap:22px}.quick-actions.is-article .article-action-hint{width:100%;margin:0 0 2px;color:rgba(var(--v-theme-on-surface),.42);font-size:12px;text-align:center}.quick-actions.is-article .v-btn{width:64px;height:62px!important;padding:0!important;border-radius:12px!important;background:transparent!important;box-shadow:none!important;color:rgba(var(--v-theme-on-surface),.5)!important}.quick-actions.is-article .v-btn:hover{background:rgba(var(--v-theme-primary),.06)!important;color:rgb(var(--v-theme-primary))!important}.quick-actions.is-article .v-btn svg{width:25px;height:25px}.quick-actions.is-article .v-btn span{font-size:11px;font-weight:500}.quick-actions.is-article .v-btn strong{color:inherit;font-size:11px}.quick-actions.is-article .v-btn[disabled]{opacity:.6}
</style>
