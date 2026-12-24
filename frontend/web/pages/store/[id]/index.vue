<template>
  <div />
</template>

<script setup lang="ts">
// 店铺根地址：产品中心已迁到 /store/:id/product，店铺首页是 /store/:id/about。
// 保留旧链接可达：带原查询串 301 到店铺首页，避免历史收藏/外链落到空页。
definePageMeta({ middleware: 'staff' })

const route = useRoute()
await navigateTo({ path: `/store/${route.params.id}/about`, query: route.query }, { redirectCode: 301, replace: true })
</script>
