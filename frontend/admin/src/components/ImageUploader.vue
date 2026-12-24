<template>
  <div class="uploader">
    <div v-for="(u, i) in list" :key="i" class="thumb">
      <el-image :src="u" fit="cover" :preview-src-list="list" preview-teleported />
      <el-icon class="del" @click="remove(i)"><Close /></el-icon>
    </div>
    <el-upload v-if="!limit || list.length < limit" :show-file-list="false" :multiple="multiple"
      :http-request="doUpload" accept="image/*" :disabled="uploading">
      <div class="add">
        <!-- 上传中显示环形进度，多图同时传时显示最近一个的进度 -->
        <el-progress v-if="uploading" type="circle" :percentage="percent" :width="56" :stroke-width="5" />
        <el-icon v-else><Plus /></el-icon>
      </div>
    </el-upload>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Close } from '@element-plus/icons-vue'
import request from '@/utils/request'

// 通用多图上传：v-model 绑定 URL 数组。走 /admin/attachment/upload，返回 { url }。
const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  multiple: { type: Boolean, default: true },
  limit: { type: Number, default: 0 }
})
const emit = defineEmits(['update:modelValue'])

const list = computed(() => props.modelValue || [])

// uploading / percent：上传中状态与进度百分比（驱动加号位置上的环形进度）
const uploading = ref(false)
const percent = ref(0)

// doUpload：el-upload 选完图片后真正发请求；拿不到地址就不许报「成功」
async function doUpload({ file }) {
  // FormData 装文件，字段名必须叫 file
  const fd = new FormData()
  // 把图片本体塞进去
  fd.append('file', file)
  // 进入进度态并清零
  uploading.value = true
  percent.value = 0
  // 单独放宽超时：大图在弱上行下 30 秒传不完，abort 后 PHP 只收到半截
  const cfg = {
    // 30 秒太短，放到 10 分钟
    timeout: 10 * 60 * 1000,
    // 进度回调
    onUploadProgress: (e) => {
      // 有 total 才算百分比
      if (e.total) percent.value = Math.round((e.loaded / e.total) * 100)
    }
  }
  try {
    // 调上传接口，后端返回 { url }
    const res = await request.post('/admin/attachment/upload', fd, cfg)
    // 取文件地址
    const url = res?.url
    // 没有地址说明服务端没真正落盘：明确报错，绝不显示成功
    if (!url) {
      ElMessage.error('上传失败：服务器没有返回文件地址')
      return
    }
    // 有地址才追加到列表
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
</script>

<style scoped>
.uploader { display: flex; flex-wrap: wrap; gap: 8px; }
.thumb { position: relative; width: 80px; height: 80px; }
.thumb :deep(.el-image) { width: 80px; height: 80px; border-radius: 4px; }
.del { position: absolute; top: -6px; right: -6px; background: #f56c6c; color: #fff;
  border-radius: 50%; padding: 2px; cursor: pointer; font-size: 12.5px; }
.add { width: 80px; height: 80px; border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; align-items: center; justify-content: center; color: #909399; cursor: pointer; }
.add:hover { border-color: #409eff; color: #409eff; }
/* 环形进度里的百分比字体放大，上传时一眼能看清 */
.add :deep(.el-progress__text) { font-size: 16px; font-weight: 600; }
</style>
