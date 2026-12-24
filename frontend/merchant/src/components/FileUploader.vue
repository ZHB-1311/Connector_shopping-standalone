<template>
  <div class="file-uploader">
    <div v-if="modelValue" class="file-item">
      <el-image v-if="isImage" :src="modelValue" fit="cover" :preview-src-list="[modelValue]" preview-teleported
        class="thumb" />
      <a v-else :href="modelValue" target="_blank" class="file-link">{{ fileName }}</a>
      <el-icon class="del" @click="emit('update:modelValue', '')"><Close /></el-icon>
    </div>
    <el-upload v-else :show-file-list="false" :http-request="doUpload" :accept="accept">
      <div class="add"><el-icon><Plus /></el-icon><span class="tip">{{ tip }}</span></div>
    </el-upload>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Close } from '@element-plus/icons-vue'
import request from '@/utils/request'

// 通用单文件上传：v-model 绑定 URL 字符串。走 /merchant/attachment/upload，返回 { url }。
// accept 含 image 时按图片预览，否则显示为文件链接。
const props = defineProps({
  modelValue: { type: String, default: '' },
  accept: { type: String, default: 'image/*' },
  tip: { type: String, default: '上传' }
})
const emit = defineEmits(['update:modelValue'])

const isImage = computed(() => /\.(png|jpe?g|gif|webp|bmp|svg)(\?.*)?$/i.test(props.modelValue || ''))
const fileName = computed(() => {
  const u = props.modelValue || ''
  return u.substring(u.lastIndexOf('/') + 1) || u
})

async function doUpload({ file }) {
  const fd = new FormData()
  fd.append('file', file)
  try {
    const res = await request.post('/merchant/attachment/upload', fd)
    const url = res?.url
    if (url) emit('update:modelValue', url)
    ElMessage.success('上传成功')
  } catch (e) { /* 拦截器已提示 */ }
}
</script>

<style scoped>
.file-uploader { display: inline-flex; align-items: center; }
.file-item { position: relative; display: inline-flex; align-items: center; }
.thumb { width: 80px; height: 80px; border-radius: 4px; }
.file-link { color: #409eff; font-size: 13px; }
.del { position: absolute; top: -6px; right: -6px; background: #f56c6c; color: #fff;
  border-radius: 50%; padding: 2px; cursor: pointer; font-size: 12px; }
.add { min-width: 80px; height: 80px; padding: 0 12px; border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
  color: #909399; cursor: pointer; }
.add:hover { border-color: #409eff; color: #409eff; }
.tip { font-size: 12px; }
</style>
