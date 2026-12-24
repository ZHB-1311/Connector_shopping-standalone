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
      :http-request="doUpload" :accept="accept" :disabled="uploading">
      <div class="add">
        <!-- 上传中显示环形进度：3D 文件动辄几十 MB，没有进度会被误认为卡死 -->
        <el-progress v-if="uploading" type="circle" :percentage="percent" :width="56" :stroke-width="5" />
        <el-icon v-else><Plus /></el-icon>
        <span class="tip">{{ uploading ? '上传中…' : tip }}</span>
      </div>
    </el-upload>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Close } from '@element-plus/icons-vue'
import request from '@/utils/request'
// withRetry：网络抖一下就重试，避免几十 MB 传完一半失败要重来
import { withRetry } from '@/utils/retry'

// 通用多文件上传：v-model 绑定 URL 数组，图片显示缩略图、其它类型显示文件链接。
// 走 /admin/attachment/upload，返回 { url }。与 FileUploader 的区别是支持多值与混合类型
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

// uploading / percent：上传中状态与进度百分比（多选时多个请求并发，显示最近一个的进度）
const uploading = ref(false)
const percent = ref(0)

// doUpload：el-upload 选完文件后发请求；多值上传，成功后追加到列表末尾
async function doUpload({ file }) {
  // FormData 装文件，字段名必须叫 file
  const fd = new FormData()
  // 把文件本体塞进去
  fd.append('file', file)
  // 进入进度态并清零
  uploading.value = true
  percent.value = 0
  // 单独放宽超时到 10 分钟：3D 工程图动辄几十 MB，全局 30 秒会 abort
  // （PHP 侧表现为「文件只有部分被上传」，界面上就像点了没反应）
  const cfg = {
    // 30 秒对几十 MB 远远不够，放到 10 分钟
    timeout: 10 * 60 * 1000,
    // 进度回调：驱动环形进度条
    onUploadProgress: (e) => {
      // total 拿不到时不算百分比
      if (e.total) percent.value = Math.round((e.loaded / e.total) * 100)
    }
  }
  try {
    // 调上传接口，返回 { url }；失败会自动重试 2 次（2 秒、5 秒后）
    const res = await withRetry(() => request.post('/admin/attachment/upload', fd, cfg))
    // 取文件地址
    const url = res?.url
    // 没有地址说明服务端没真正落盘：明确报错，绝不显示成功
    if (!url) {
      ElMessage.error('上传失败：服务器没有返回文件地址')
      return
    }
    // 追加到数组末尾（数组顺序就是前台展示顺序）
    emit('update:modelValue', [...list.value, url])
    // 到这里才算真的成功
    ElMessage.success('上传成功')
  } catch (e) { /* 拦截器已提示 */ } finally {
    // 无论成败都退出进度态
    uploading.value = false
  }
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
.file-link { color: #409eff; font-size: 13.5px; word-break: break-all; max-width: 220px; }
.del { position: absolute; top: -6px; right: -6px; background: #f56c6c; color: #fff;
  border-radius: 50%; padding: 2px; cursor: pointer; font-size: 12.5px; }
.add { width: 80px; height: 80px; padding: 0 8px; border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
  color: #909399; cursor: pointer; text-align: center; }
.add:hover { border-color: #409eff; color: #409eff; }
.tip { font-size: 12.5px; line-height: 1.2; }
/* 环形进度里的百分比字体放大，上传时一眼能看清 */
.add :deep(.el-progress__text) { font-size: 16px; font-weight: 600; }
</style>
