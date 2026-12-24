<template>
  <el-sub-menu v-if="item.isGroup && item.children && item.children.length" :index="item.title">
    <template #title>
      <el-icon v-if="icon"><component :is="icon" /></el-icon>
      <span>{{ item.title }}</span>
    </template>
    <sidebar-item v-for="c in item.children" :key="c.title + (c.path || c.title)" :item="c" />
  </el-sub-menu>
  <el-menu-item v-else :index="(item.external ? 'ext:' : '') + (item.path || '/')">
    <el-icon v-if="icon"><component :is="icon" /></el-icon>
    <span>{{ item.title }}</span>
  </el-menu-item>
</template>

<script setup>
import { computed } from 'vue'
import { resolveIcon } from '@/utils/icon'

const props = defineProps({ item: { type: Object, required: true } })
const icon = computed(() => resolveIcon(props.item.icon))
</script>
