<template>
  <div class="file-uploader">
    <div v-if="modelValue" class="file-item">
      <el-image v-if="isImage" :src="modelValue" fit="cover" :preview-src-list="[modelValue]" preview-teleported
        class="thumb" />
      <a v-else-if="showLink" :href="modelValue" target="_blank" class="file-link">{{ fileName }}</a>
      <span v-else class="file-link">{{ fileName }}</span>
      <el-icon class="del" @click="emit('update:modelValue', '')"><Close /></el-icon>
    </div>
    <el-upload v-else :show-file-list="false" :http-request="doUpload" :accept="accept" :disabled="uploading">
      <div class="add">
        <!-- 上传中显示环形进度：大文件几十 MB，没有进度会让人以为卡死 -->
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

// 通用单文件上传：v-model 绑定 URL 字符串。默认走 /admin/attachment/upload，返回 { url }。
// accept 含 image 时按图片预览，否则显示为文件链接（show-link=false 时只显示文件名）。
const props = defineProps({
  modelValue: { type: String, default: '' },
  accept: { type: String, default: 'image/*' },
  tip: { type: String, default: '上传' },
  // 上传接口：系统设置里的海报图用 uploadPoster（存 /storage/poster），证书用 uploadOtherFile（存绝对路径）
  endpoint: { type: String, default: '/admin/attachment/upload' },
  // 非图片文件是否渲染成可点链接（绝对路径文件链接无意义时关掉）
  showLink: { type: Boolean, default: true }
})
const emit = defineEmits(['update:modelValue'])

const isImage = computed(() => /\.(png|jpe?g|gif|webp|bmp|svg)(\?.*)?$/i.test(props.modelValue || ''))
const fileName = computed(() => {
  const u = props.modelValue || ''
  return u.substring(u.lastIndexOf('/') + 1) || u
})

// uploading / percent：上传中状态与进度百分比（0~100），用于替换加号显示环形进度
const uploading = ref(false)
const percent = ref(0)

// doUpload：el-upload 选完文件后真正发请求；单文件走 FormData，超时单独放宽
async function doUpload({ file }) {
  // FormData 用来装文件，字段名必须叫 file（后端用 request()->file('file') 取）
  const fd = new FormData()
  // 把文件本体塞进去
  fd.append('file', file)
  // 开始上传：进入进度态并清零
  uploading.value = true
  percent.value = 0
  // 单独放宽超时到 10 分钟：全局 30 秒对几十 MB 的 3D/PDF 文件太短，
  // 超时后浏览器会 abort，PHP 记录「文件只有部分被上传」，界面上就像没反应
  const cfg = {
    // 30 秒对几十 MB 远远不够，放到 10 分钟
    timeout: 10 * 60 * 1000,
    // axios 上传进度回调：驱动环形进度条
    onUploadProgress: (e) => {
      // total 有时拿不到，拿到才算百分比
      if (e.total) percent.value = Math.round((e.loaded / e.total) * 100)
    }
  }
  try {
    // 发请求，后端返回 { url }；失败会自动重试 2 次（2 秒、5 秒后）
    const res = await withRetry(() => request.post(props.endpoint, fd, cfg))
    // 取文件地址
    const url = res?.url
    // 没有地址说明服务端没真正落盘：明确报错，绝不显示成功
    if (!url) {
      ElMessage.error('上传失败：服务器没有返回文件地址')
      return
    }
    // 有地址才写回 v-model
    emit('update:modelValue', url)
    // 到这里才算真的成功
    ElMessage.success('上传成功')
  } catch (e) { /* 拦截器已提示 */ } finally {
    // 无论成败都退出进度态，避免失败后一直卡在「上传中」
    uploading.value = false
  }
}
</script>

<style scoped>
.file-uploader { display: inline-flex; align-items: center; }
.file-item { position: relative; display: inline-flex; align-items: center; }
.thumb { width: 80px; height: 80px; border-radius: 4px; }
.file-link { color: #409eff; font-size: 13.5px; }
.del { position: absolute; top: -6px; right: -6px; background: #f56c6c; color: #fff;
  border-radius: 50%; padding: 2px; cursor: pointer; font-size: 12.5px; }
.add { min-width: 80px; height: 80px; padding: 0 12px; border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
  color: #909399; cursor: pointer; }
.add:hover { border-color: #409eff; color: #409eff; }
.tip { font-size: 12.5px; }
/* 环形进度里的百分比字体放大，上传时一眼能看清 */
.add :deep(.el-progress__text) { font-size: 16px; font-weight: 600; }
</style>
