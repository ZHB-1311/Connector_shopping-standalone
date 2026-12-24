<template>
  <GoodsForm :key="route.fullPath" />
</template>

<script setup>
import { useRoute } from 'vue-router'
import GoodsForm from './components/GoodsForm.vue'

const route = useRoute()
</script>
