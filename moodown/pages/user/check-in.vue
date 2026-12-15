<script setup>
definePageMeta({ layout: 'user-center' })
const { openSignIn } = useSignInDialog()
onMounted(async () => {
  openSignIn()
  await navigateTo('/user', { replace: true })
})
</script>

<template><div /></template>
