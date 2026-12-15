<script setup>
import { useAppTheme } from '@/composables/useAppTheme'
import { checkStorageCompatibility } from '@/utils/storage'
useAppTheme()
onMounted(() => { if (!checkStorageCompatibility()) console.warn('当前浏览器无法使用本地存储，后台偏好设置不会被保存。') })
</script>
<template><VApp><AppRouteProgress /><AppToast /><AppWatermark /><RouterView /></VApp></template>
