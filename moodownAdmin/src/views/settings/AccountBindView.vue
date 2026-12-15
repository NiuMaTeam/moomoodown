<script setup>
import { useNotificationStore } from '@/stores/notification'
import BaiduPanBindCard from './components/BaiduPanBindCard.vue'

const route = useRoute()
const router = useRouter()
const notice = useNotificationStore()
const baiduCardRef = ref(null)

onMounted(async () => {
  const flag = String(route.query.baidu_pan || '')
  if (flag === 'ok') {
    notice.success('百度网盘授权成功')
    await nextTick()
    baiduCardRef.value?.loadStatus?.()
    router.replace({ path: route.path, query: {} })
  } else if (flag === 'error') {
    notice.error(String(route.query.message || '百度网盘授权失败'))
    router.replace({ path: route.path, query: {} })
  }
})
</script>

<template>
  <div class="account-bind-page">
    <BaiduPanBindCard ref="baiduCardRef" />
  </div>
</template>

<style scoped>
.account-bind-page {
  padding: 12px 0;
  max-width: 640px;
}
</style>
