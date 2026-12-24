<template>
  <el-dialog
    v-model="visible"
    title="批量导入商户"
    width="760px"
    :close-on-click-modal="false"
    destroy-on-close
    @closed="reset"
  >
    <el-alert type="info" :closable="false" show-icon title="Excel 第 1 行是表头，第 2 行起是数据">
      <template #default>
        <div class="tip">
          <p>① 表头必须包含「<b>商户名称</b>」和「<b>简码</b>」，其余列按表头名识别，列顺序随意。</p>
          <p>② 简码同时是商户登录账号，全站唯一；导入后初始密码统一为 <code>123456</code>。</p>
          <p>③ 「更新」模式下，Excel 里留空的单元格<b>不会</b>把库里已有的值清空。</p>
        </div>
      </template>
    </el-alert>

    <el-upload
      ref="uploadRef"
      class="uploader"
      drag
      :auto-upload="false"
      :limit="1"
      accept=".xls,.xlsx"
      :on-change="onChange"
      :on-exceed="onExceed"
      :on-remove="onRemove"
    >
      <el-icon class="upload-ico"><UploadFilled /></el-icon>
      <div class="upload-text">将 Excel 文件拖到此处，或<em>点击选择</em></div>
    </el-upload>

    <div class="opt-row">
      <el-button :icon="Download" :loading="downloading" @click="downloadTemplate">下载导入模板</el-button>
      <span v-if="file" class="pick-file">已选择：<b>{{ file.name }}</b></span>
      <span v-else class="pick-file pick-file--empty">尚未选择文件</span>
    </div>

    <div class="opt-row">
      <span class="opt-label">库内已有同一简码：</span>
      <el-radio-group v-model="opts.dup_action" :disabled="importing">
        <el-radio value="skip">跳过</el-radio>
        <el-radio value="update">更新</el-radio>
      </el-radio-group>
      <span class="opt-hint">
        {{ opts.dup_action === 'skip' ? '不改库里已有的商户' : '用 Excel 覆盖这 13 列（不改登录账号和密码）' }}
      </span>
    </div>

    <div class="opt-row">
      <span class="opt-label">是否为人工操作？</span>
      <el-radio-group v-model="isManual" :disabled="importing">
        <el-radio :value="true">是（Product_Source = 1）</el-radio>
        <el-radio :value="false">否</el-radio>
      </el-radio-group>
      <el-input
        v-if="isManual === false"
        v-model="customSource"
        class="source-input"
        placeholder="填写 Product_Source 的值"
        :disabled="importing"
      />
    </div>

    <div v-if="summary" class="summary">
      <el-tag type="success" effect="dark">新增 {{ summary.inserted }}</el-tag>
      <el-tag v-if="summary.updated" type="warning" effect="dark">更新 {{ summary.updated }}</el-tag>
      <el-tag type="info">跳过 {{ summary.skipped }}</el-tag>
      <el-tag type="danger">失败 {{ summary.failed }}</el-tag>
      <span class="summary-total">共 {{ summary.total }} 行</span>
    </div>

    <div v-if="log.length" class="log-wrap">
      <div class="log-head">
        <span>导入日志</span>
        <el-button link type="primary" @click="copyLog">复制日志</el-button>
      </div>
      <div class="log-box">
        <div v-for="(l, i) in log" :key="i" class="log-line" :class="'is-' + l.status">
          <span class="log-row">第{{ l.row }}行</span>
          <span class="log-name">{{ l.name || '-' }}</span>
          <span class="log-code">{{ l.code || '-' }}</span>
          <span class="log-msg">{{ l.msg }}</span>
        </div>
      </div>
    </div>

    <template #footer>
      <el-button :disabled="importing" @click="visible = false">关 闭</el-button>
      <el-button type="primary" :loading="importing" :disabled="!file" @click="confirmImport">
        {{ importing ? '导入中…' : '开始导入' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import { UploadFilled, Download } from '@element-plus/icons-vue'
import request from '@/utils/request'

const emit = defineEmits(['success', 'closed'])

const visible = ref(false)
const importing = ref(false)
const downloading = ref(false)
const file = ref(null)
const uploadRef = ref()
const log = ref([])
const summary = ref(null)
const opts = reactive({ dup_action: 'skip' })
const isManual = ref(true)
const customSource = ref('')

function open() {
  visible.value = true
}
function reset() {
  file.value = null
  log.value = []
  summary.value = null
  opts.dup_action = 'skip'
  isManual.value = true
  customSource.value = ''
  uploadRef.value?.clearFiles()
}
function onChange(uploadFile) {
  file.value = uploadFile.raw || null
  log.value = []
  summary.value = null
}
function onRemove() {
  file.value = null
}
function onExceed() {
  ElMessage.warning('一次只能导入一个文件')
}

// 先内联，阶段 6 会抽到 utils/download.js（勾选导出也要用）
function saveBlob(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

async function downloadTemplate() {
  downloading.value = true
  try {
    const blob = await request.get('/admin/seller/importTemplate', {
      responseType: 'blob',
      timeout: 60000
    })
    if (!blob || !blob.size) {
      ElMessage.error('模板生成失败')
      return
    }
    // 后端出错时会返回 JSON（此时 HTTP 仍是 200），blob.type 会是 application/json
    if (blob.type && blob.type.indexOf('application/json') !== -1) {
      const text = await blob.text()
      let msg = '模板生成失败'
      try { msg = JSON.parse(text).msg || msg } catch (e) { /* 非 JSON，保持默认文案 */ }
      ElMessage.error(msg)
      return
    }
    saveBlob(blob, '商户信息模板.xlsx')
  } catch (e) {
    /* 拦截器已提示 */
  } finally {
    downloading.value = false
  }
}

async function confirmImport() {
  if (!file.value) {
    ElMessage.warning('请先选择 Excel 文件')
    return
  }
    let source = 1
  if (isManual.value === false) {
    source = Number(customSource.value)
    if (!customSource.value || !Number.isInteger(source)) {
      ElMessage.warning('请填写有效的 Product_Source 值')
      return
    }
  }
  importing.value = true
  log.value = []
  summary.value = null
  try {
    const fd = new FormData()
    fd.append('file', file.value)
    fd.append('dup_action', opts.dup_action)
    fd.append('product_source', source)

    // 上千行时可能超过 request.js 默认的 30s
    const res = await request.post('/admin/seller/importSellers', fd, { timeout: 300000 })

    log.value = Array.isArray(res?.log) ? res.log : []
    summary.value = res?.summary || null
    const s = summary.value
    if (s) {
      ElMessage.success(`导入完成：新增 ${s.inserted}，更新 ${s.updated}，跳过 ${s.skipped}，失败 ${s.failed}`)
    }
    emit('success')
  } catch (e) {
    /* 拦截器已提示 */
  } finally {
    importing.value = false
  }
}

async function copyLog() {
  const text = log.value
    .map((l) => `第${l.row}行\t${l.name || ''}\t${l.code || ''}\t${l.msg}`)
    .join('\n')
  try {
    await navigator.clipboard.writeText(text)
    ElMessage.success('日志已复制')
  } catch (e) {
    ElMessage.error('复制失败')
  }
}

defineExpose({ open })
</script>

<style scoped>
.tip { line-height: 1.7; font-size: 12.5px; }
.tip p { margin: 2px 0; }
.tip code { background: #f5f7fa; padding: 0 4px; border-radius: 3px; }

.uploader { margin-top: 14px; }
.upload-ico { font-size: 44.5px; color: var(--el-color-primary); }
.upload-text { color: var(--el-text-color-regular); font-size: 14.5px; }
.upload-text em { color: var(--el-color-primary); font-style: normal; }
.uploader :deep(.el-upload-dragger) { padding: 24px 0; }

.opt-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 12px; }
.opt-label { font-size: 13.5px; color: var(--el-text-color-regular); min-width: 128px; }
.source-input { width: 220px; }
.opt-hint { font-size: 12.5px; color: var(--el-text-color-secondary); }
.pick-file { font-size: 13.5px; color: var(--el-text-color-regular); }
.pick-file b { color: var(--el-color-primary); }
.pick-file--empty { color: var(--el-text-color-placeholder); }

.summary { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 14px; }
.summary-total { font-size: 12.5px; color: var(--el-text-color-secondary); }

.log-wrap { margin-top: 12px; border: 1px solid var(--el-border-color-lighter); border-radius: 6px; overflow: hidden; }
.log-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 6px 10px; background: var(--el-fill-color-light);
  font-size: 13.5px; color: var(--el-text-color-regular);
}
.log-box { max-height: 240px; overflow: auto; font-size: 12.5px; font-family: Consolas, Monaco, monospace; }
.log-line { display: flex; gap: 10px; padding: 4px 10px; border-top: 1px solid var(--el-border-color-lighter); }
.log-row { flex: 0 0 66px; color: var(--el-text-color-secondary); }
.log-name { flex: 0 0 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.log-code { flex: 0 0 90px; color: var(--el-text-color-secondary); }
.log-msg { flex: 1; }
.is-inserted .log-msg { color: var(--el-color-success); }
.is-updated .log-msg { color: var(--el-color-warning); }
.is-skipped .log-msg { color: var(--el-text-color-secondary); }
.is-failed .log-msg { color: var(--el-color-danger); }
</style>