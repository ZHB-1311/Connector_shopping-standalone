<template>
  <div class="file-list-uploader">
    <div v-for="(u, i) in list" :key="u + '#' + i" class="file-item"
      :class="{ 'is-dragging': dragIndex === i, 'is-over': overIndex === i }"
      :draggable="sortable" :title="sortable ? '可拖拽调整顺序' : ''"
      @dragstart="onDragStart(i, $event)" @dragover="onDragOver(i, $event)"
      @drop="onDrop(i, $event)" @dragend="onDragEnd">
      <el-image v-if="isImage(u)" :src="u" fit="cover" :preview-src-list="[u]" preview-teleported class="thumb" />
      <a v-else :href="u" target="_blank" class="file-link" :draggable="false">{{ fileName(u) }}</a>
      <el-icon class="del" @click="remove(i)"><Close /></el-icon>
    </div>
    <el-upload v-if="!limit || list.length < limit" :show-file-list="false" :multiple="multiple"
      :http-request="doUpload" :accept="accept">
      <div class="add"><el-icon><Plus /></el-icon><span class="tip">{{ tip }}</span></div>
    </el-upload>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Close } from '@element-plus/icons-vue'
import request from '@/utils/request'

// 通用多文件上传：v-model 绑定 URL 数组，图片显示缩略图、其它类型显示文件链接。
// 走 /merchant/attachment/upload，返回 { url }。与 FileUploader 的区别是支持多值与混合类型
// （如商品「3D图集」需要一次传多张图片/工程图）。
// sortable=true 时列表可拖拽排序（数组顺序即前台展示顺序，如商品「3D图集」）。
const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  accept: { type: String, default: 'image/*' },
  tip: { type: String, default: '上传' },
  multiple: { type: Boolean, default: true },
  limit: { type: Number, default: 0 },
  sortable: { type: Boolean, default: false }
})
const emit = defineEmits(['update:modelValue'])

const list = computed(() => props.modelValue || [])

const isImage = (u) => /\.(png|jpe?g|gif|webp|bmp|svg)(\?.*)?$/i.test(u || '')
const fileName = (u) => (u || '').substring(u.lastIndexOf('/') + 1) || u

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

// —— 拖拽排序（sortable 时启用）——
const dragIndex = ref(-1)
const overIndex = ref(-1)

function onDragStart(i, e) {
  if (!props.sortable) return
  dragIndex.value = i
  if (e?.dataTransfer) {
    e.dataTransfer.effectAllowed = 'move'
    try { e.dataTransfer.setData('text/plain', String(i)) } catch (err) { /* 个别浏览器限制 */ }
  }
}
function onDragOver(i, e) {
  if (!props.sortable || dragIndex.value < 0) return
  e.preventDefault()
  overIndex.value = i
  if (e.dataTransfer) e.dataTransfer.dropEffect = 'move'
}
function onDrop(i, e) {
  if (!props.sortable) return
  e.preventDefault()
  let from = dragIndex.value
  if (from < 0 && e?.dataTransfer) {
    const v = parseInt(e.dataTransfer.getData('text/plain'), 10)
    if (!Number.isNaN(v)) from = v
  }
  overIndex.value = -1
  dragIndex.value = -1
  if (from < 0 || from === i) return
  const next = list.value.slice()
  next.splice(i, 0, next.splice(from, 1)[0])
  emit('update:modelValue', next)
}
function onDragEnd() {
  dragIndex.value = -1
  overIndex.value = -1
}
</script>

<style scoped>
.file-list-uploader { display: flex; flex-wrap: wrap; gap: 8px; }
.file-item { position: relative; display: inline-flex; align-items: center; }
.file-item[draggable='true'] { cursor: move; }
.file-item.is-dragging { opacity: .5; }
.file-item.is-over { outline: 1px dashed #409eff; outline-offset: 2px; border-radius: 4px; }
.thumb { width: 80px; height: 80px; border-radius: 4px; }
.file-link { color: #409eff; font-size: 13px; word-break: break-all; max-width: 220px; }
.del { position: absolute; top: -6px; right: -6px; background: #f56c6c; color: #fff;
  border-radius: 50%; padding: 2px; cursor: pointer; font-size: 12px; }
.add { width: 80px; height: 80px; padding: 0 8px; border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
  color: #909399; cursor: pointer; text-align: center; }
.add:hover { border-color: #409eff; color: #409eff; }
.tip { font-size: 12px; line-height: 1.2; }
</style>
