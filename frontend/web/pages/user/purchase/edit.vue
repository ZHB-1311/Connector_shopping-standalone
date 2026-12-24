<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">编辑求购</h1>
        <p class="uc-head__sub">正在跳转到编辑页…</p>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const id = Number(route.query.id || 0)
await navigateTo(id ? `/purchase/publish?id=${id}` : '/purchase/publish', { replace: true })
</script>
