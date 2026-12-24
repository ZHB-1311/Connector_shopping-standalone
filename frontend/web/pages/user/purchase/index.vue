<template><div /></template>

<script setup lang="ts">
// 旧入口 /user/purchase → /user/market/purchase
definePageMeta({ middleware: 'auth' })
await navigateTo({ path: '/user/market/purchase', query: useRoute().query }, { redirectCode: 301 })
</script>
