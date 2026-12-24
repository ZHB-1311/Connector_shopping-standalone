<template>
  <div class="err-wrap">
    <div class="code">{{ error?.statusCode || 500 }}</div>
    <h1>{{ error?.statusCode === 404 ? '页面走丢了' : '服务器开小差了' }}</h1>
    <p class="muted">{{ error?.message || '请稍后重试' }}</p>
    <div class="ops">
      <NuxtLink to="/" class="btn btn-primary">返回首页</NuxtLink>
      <button class="btn" @click="clearError({ redirect: '/' })">重新加载</button>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ error: any }>()
useHead({ title: `${props.error?.statusCode || 500} - 电子元器件之家` })
</script>

<style scoped>
.err-wrap { max-width: 520px; margin: 80px auto; text-align: center; background: #fff; border-radius: var(--radius); padding: 50px 30px; }
.code { font-size: 72px; font-weight: 800; color: var(--primary); line-height: 1; }
h1 { margin: 16px 0 8px; font-size: 22px; }
.ops { margin-top: 24px; display: flex; justify-content: center; gap: 12px; }
</style>
