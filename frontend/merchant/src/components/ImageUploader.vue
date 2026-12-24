<template>
  <div class="uploader">
    <div v-for="(u, i) in list" :key="i" class="thumb" :style="boxStyle">
      <el-image :src="u" fit="cover" :preview-src-list="list" preview-teleported />
      <el-icon class="del" @click="remove(i)"><Close /></el-icon>
    </div>
    <el-upload v-if="!limit || list.length < limit" :show-file-list="false" :multiple="multiple"
      :http-request="doUpload" accept="image/*">
      <div class="add" :style="boxStyle"><el-icon><Plus /></el-icon></div>
    </el-upload>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Close } from '@element-plus/icons-vue'
import request from '@/utils/request'

// 通用多图上传：v-model 绑定 URL 数组。走 /merchant/attachment/upload，返回 { url }。
const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  multiple: { type: Boolean, default: true },
  limit: { type: Number, default: 0 },
  // size：缩略图边长（px），店铺装修等需要大预览的页面传 96/120，其余页面不传走默认 80
  size: { type: Number, default: 80 }
})

// boxStyle：把 size 换算成内联样式，避免为每个尺寸再写一套 class
const boxStyle = computed(() => ({ width: `${props.size}px`, height: `${props.size}px` }))
const emit = defineEmits(['update:modelValue'])

const list = computed(() => props.modelValue || [])

async function doUpload({ file }) {
  const fd = new FormData()
  fd.append('file', file)
  try {
    const res = await request.post('/merchant/attachment/upload', fd)
    const url = res?.url
    if (url) emit('update:modelValue', [...list.value, url])
    ElMessage.success('上传成功')
  } catch (e) { /* 拦截器已提示 */ }
}
function remove(i) {
  const next = list.value.slice()
  next.splice(i, 1)
  emit('update:modelValue', next)
}
</script>

<style scoped>
.uploader { display: flex; flex-wrap: wrap; gap: 8px; }
.thumb { position: relative; }
.thumb :deep(.el-image) { width: 100%; height: 100%; border-radius: 4px; }
.del { position: absolute; top: -6px; right: -6px; background: #f56c6c; color: #fff;
  border-radius: 50%; padding: 2px; cursor: pointer; font-size: 12px; }
.add { border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; align-items: center; justify-content: center; color: #909399; cursor: pointer; }
.add:hover { border-color: #409eff; color: #409eff; }
</style>
