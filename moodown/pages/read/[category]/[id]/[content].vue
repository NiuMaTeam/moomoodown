<script setup>
import AnimePlayer from '~/components/reader/AnimePlayer.vue'
import ComicReader from '~/components/reader/ComicReader.vue'
import NovelReader from '~/components/reader/NovelReader.vue'

definePageMeta({ layout: false })

const readers = Object.freeze({ novel: NovelReader, comic: ComicReader, video: AnimePlayer, anime: AnimePlayer })
const route = useRoute()
const categorySlug = computed(() => String(route.params.category || ''))
const resourceId = computed(() => Number(route.params.id || 0))
const chapterId = computed(() => Number(route.params.content || 0))
const { fetchChapter, fetchChapters } = useResourceApi()

const { data: chapter, error: chapterError, refresh: refreshChapter } = await useAsyncData(
  () => `chapter-${chapterId.value}`,
  () => fetchChapter(chapterId.value),
  freshAsyncDataOptions({ watch: [chapterId] })
)

if (chapterError.value || !chapter.value || Number(chapter.value.resource_id) !== resourceId.value) {
  throwPageError(chapterError.value || { code: 40401, message: '阅读内容不存在' }, '阅读内容不存在')
}

const { data: catalogPayload } = await useAsyncData(
  () => `reader-catalog-${resourceId.value}`,
  () => fetchChapters(resourceId.value),
  freshAsyncDataOptions({ watch: [resourceId] })
)

const item = computed(() => ({
  id: resourceId.value,
  title: chapter.value?.resource?.title || '',
  chapter: chapter.value,
  chapters: catalogPayload.value?.chapters || []
}))
const readerMode = computed(() => chapter.value?.resource?.reader_mode || 'novel')
const readerComponent = computed(() => readers[readerMode.value] || NovelReader)
const { isLoggedIn } = useAuthState()
const { openLogin } = useAuthDialog()
const { openVip } = useVipDialog()

watch(isLoggedIn, async (loggedIn, wasLoggedIn) => {
  if (loggedIn && !wasLoggedIn && chapter.value?.access_granted === false) {
    await refreshChapter()
  }
})

function onPurchase(type) {
  if (type === 'member') {
    openVip()
    return
  }
  // 章节单购能力后续接入
}

useSeoMeta({ title: () => `${chapter.value?.title || '阅读'} - ${item.value.title} - Moodown` })
</script>

<template>
  <component
    :is="readerComponent"
    :item="item"
    :chapter="chapter"
    :chapters="item.chapters"
    :category-slug="categorySlug"
    :content-index="Number(chapter.chapter_no || 1)"
  />
  <ReaderAccessGate
    v-if="chapter.access_granted === false"
    :logged-in="isLoggedIn"
    :content-index="Number(chapter.chapter_no || 1)"
    :title="item.title"
    :access-type="chapter.access_type"
    :price="Number(chapter.price || 0)"
    :points-price="Number(chapter.points_price || 0)"
    :message="chapter.access_message || ''"
    @login="openLogin"
    @purchase="onPurchase"
  />
  <AuthDialog />
  <VipPurchaseDialog />
  <AlipayQrDialog />
  <AppToast />
</template>
